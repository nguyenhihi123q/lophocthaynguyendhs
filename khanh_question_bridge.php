<?php
// FILE: khanh_question_bridge.php
define('CLI_SCRIPT', false);
require(__DIR__ . '/config.php');
require_once($CFG->dirroot . '/mod/quiz/lib.php');
require_once($CFG->libdir . '/questionlib.php');

// TẮT LỖI HTML ĐỂ JSON SẠCH
@ini_set('display_errors', 0);
header('Content-Type: application/json');

$secret_key = "KHANH_CPP_2026";
if (($_POST['key'] ?? '') !== $secret_key) {
    die(json_encode(['status' => 'error', 'message' => 'Sai Key bảo mật!']));
}

try {
    global $DB, $USER, $CFG;
    $adminuser = get_admin();
    \core\session\manager::set_user($adminuser);

    $action = $_POST['action'] ?? '';
    $courseid = (int)$_POST['courseid'];
    $quiz_name_target = $_POST['quiz_name'];

    // 1. TÌM BÀI QUIZ
    $sql = "SELECT cm.id, cm.instance 
            FROM {course_modules} cm
            JOIN {modules} m ON cm.module = m.id
            JOIN {quiz} q ON cm.instance = q.id
            WHERE cm.course = ? AND m.name = 'quiz' AND q.name = ?";
    $cm_record = $DB->get_record_sql($sql, [$courseid, $quiz_name_target]);

    if (!$cm_record) {
        throw new Exception("Không tìm thấy Quiz: " . $quiz_name_target);
    }
    $quiz = $DB->get_record('quiz', ['id' => $cm_record->instance], '*', MUST_EXIST);
    $context = context_module::instance($cm_record->id);

    // --- RESET QUIZ ---
    if ($action === 'reset_quiz') {
        // Xóa sạch slot
        $DB->delete_records('quiz_slots', ['quizid' => $quiz->id]);
        $DB->set_field('quiz', 'sumgrades', 0, ['id' => $quiz->id]);
        
        // QUAN TRỌNG: Xóa Cache để Moodle quên cái lỗi cũ đi
        rebuild_course_cache($courseid, true);
        
        echo json_encode(['status' => 'success', 'message' => 'Đã reset và xóa cache!']);
        exit;
    }

    // --- NẠP CÂU HỎI ---
    if ($action === 'add_questions') {
        $questions = json_decode($_POST['questions_data'], true);
        
        // Tìm hoặc Tạo Category
        $cat = $DB->get_record('question_categories', ['contextid' => $context->id], '*', IGNORE_MULTIPLE);
        if (!$cat) {
            $cat = new stdClass();
            $cat->name = $quiz->name;
            $cat->contextid = $context->id;
            $cat->parent = 0;
            $cat->stamp = make_unique_id_code();
            $cat->id = $DB->insert_record('question_categories', $cat);
        }

        $slot_number = 1;
        foreach ($questions as $idx => $q_data) {
            // A. Entry
            $entry = new stdClass();
            $entry->questioncategoryid = $cat->id;
            $entry->ownerid = $USER->id;
            $entry->id = $DB->insert_record('question_bank_entries', $entry);

            // B. Question Content
            $q = new stdClass();
            $q->category = $cat->id;
            $q->parent = 0;
            $q->name = "Câu " . ($idx + 1);
            $q->questiontext = $q_data['content'];
            $q->questiontextformat = 1;
            $q->generalfeedback = '';  
            $q->generalfeedbackformat = 1;
            $q->defaultmark = 1.0;
            $q->penalty = 0.3333333;   
            $q->length = 1;
            $q->qtype = 'multichoice'; // Loại câu hỏi
            $q->stamp = make_unique_id_code();
            $q->version = make_unique_id_code();
            $q->timecreated = time();
            $q->timemodified = time();
            $q->createdby = $USER->id;
            $q->modifiedby = $USER->id;
            
            $q->id = $DB->insert_record('question', $q);

            // C. Version
            $ver = new stdClass();
            $ver->questionbankentryid = $entry->id;
            $ver->questionid = $q->id;
            $ver->version = 1;
            $ver->status = 'ready';
            $DB->insert_record('question_versions', $ver);

            // D. Multichoice Options (SỬA LỖI TẠI ĐÂY)
            $options = new stdClass();
            $options->questionid = $q->id;
            $options->single = 1; 
            $options->shuffleanswers = 1; 
            $options->answernumbering = 'abc'; 
            $options->shownumcorrect = 1;
            $options->correctfeedback = '';
            $options->partiallycorrectfeedback = '';
            $options->incorrectfeedback = '';
            $options->correctfeedbackformat = 1;
            $options->partiallycorrectfeedbackformat = 1;
            $options->incorrectfeedbackformat = 1;
            
            // [FIX] Đã xóa dòng $options->answer gây lỗi SQL
            
            $DB->insert_record('qtype_multichoice_options', $options);

            // E. Answers
            foreach ($q_data['answers'] as $index => $ans_text) {
                $ans = new stdClass();
                $ans->question = $q->id;
                $ans->answer = $ans_text;
                $ans->answerformat = 1;
                $ans->fraction = ($index == $q_data['correct_index']) ? 1.0 : 0.0;
                $ans->feedback = ''; 
                $ans->feedbackformat = 1;
                $DB->insert_record('question_answers', $ans);
            }

            // F. Quiz Slot
            $slot = new stdClass();
            $slot->quizid = $quiz->id;
            $slot->slot = $slot_number;
            $slot->page = $slot_number;
            $slot->requireprevious = 0;
            $slot->questionid = $q->id;
            $slot->maxmark = 1.0;
            $DB->insert_record('quiz_slots', $slot);

            $slot_number++;
        }

        // Cập nhật điểm
        $sumgrades = count($questions) * 1.0;
        $DB->set_field('quiz', 'sumgrades', $sumgrades, ['id' => $quiz->id]);

        // [FIX] XÓA CACHE LẦN CUỐI ĐỂ HIỂN THỊ LUÔN
        rebuild_course_cache($courseid, true);

        echo json_encode(['status' => 'success', 'count' => count($questions)]);
        exit;
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}