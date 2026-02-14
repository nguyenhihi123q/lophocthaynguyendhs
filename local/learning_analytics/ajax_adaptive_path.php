<?php
/**
 * AJAX Handler: Adaptive Learning Path Recommendation
 * FIXED: Placement Test Logic - Passing Placement Test should NOT clear its own weak tags!
 */

define('AJAX_SCRIPT', true);
ini_set('display_errors', '0');
error_reporting(0);

// Disable Debug Log for Production
function debug_log($msg) {
    try {
        $logFile = __DIR__ . '/../../debug_ajax.txt'; 
        $time = date('Y-m-d H:i:s');
        file_put_contents($logFile, "[$time] $msg\n", FILE_APPEND);
    } catch (Exception $e) {}
}

function send_json_response($data, $http_code = 200) {
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    http_response_code($http_code);
    echo json_encode($data);
    exit;
}

ob_start();

try {
    require_once('../../config.php');
    require_once($CFG->libdir . '/filelib.php');
    require_login();
    $userid = $USER->id;
    $courseid = required_param('courseid', PARAM_INT);
    
    // 1. GET ATTEMPTS
    $sql_attempts = "
        SELECT qa.id, qa.quiz, qa.uniqueid, qa.timemodified, q.name
        FROM {quiz_attempts} qa
        JOIN {quiz} q ON qa.quiz = q.id
        WHERE qa.userid = :userid AND q.course = :courseid 
        AND qa.state = 'finished'
        ORDER BY qa.timemodified ASC 
    "; 
    $attempts = $DB->get_records_sql($sql_attempts, ['userid' => $userid, 'courseid' => $courseid]);

    $latest_attempts = []; 
    foreach ($attempts as $at) {
        $latest_attempts[$at->quiz] = $at; 
    }

    $incorrect_tags = [];
    $tags_to_remove = []; 

    debug_log("User $userid: Found " . count($latest_attempts) . " attempts.");

    $has_taken_placement = false; // Initialize flag

    foreach ($latest_attempts as $quiz_instance_id => $attempt) {
        $quiz_name_lower = \core_text::strtolower($attempt->name);
        
        // Update flag
        if (strpos($quiz_name_lower, 'năng lực') !== false || strpos($quiz_name_lower, 'đầu vào') !== false) {
             $has_taken_placement = true;
             debug_log("Detected Placement Test: {$attempt->name} (Quiz $quiz_instance_id)");
        }
        
        $is_placement = (strpos($quiz_name_lower, 'năng lực') !== false || strpos($quiz_name_lower, 'đầu vào') !== false);

        // Grade check
        $sql_grade = "SELECT sumgrades FROM {quiz_attempts} WHERE id = :id";
        $grade_rec = $DB->get_record_sql($sql_grade, ['id' => $attempt->id]);
        $quiz_obj = $DB->get_record('quiz', ['id' => $quiz_instance_id]);
        
        $is_passed = false;
        if ($grade_rec && $quiz_obj && $quiz_obj->grade > 0) {
            $pct = $grade_rec->sumgrades / $quiz_obj->grade;
            if ($pct >= 0.5) {
                $is_passed = true;
            }
        }
        
        // IF PASSED AND NOT PLACEMENT TEST: Get Tags to REMOVE (Mastered)
        // CRITICAL FIX: Do not treat passing placement test as mastering all its topics
        if ($is_passed && !$is_placement) {
            $sql_qs = "SELECT DISTINCT qa.questionid FROM {question_attempts} qa WHERE qa.questionusageid = :usageid";
            $qs = $DB->get_records_sql($sql_qs, ['usageid' => $attempt->uniqueid]);
            
            if (!empty($qs)) {
                $q_ids = array_keys($qs);
                list($insql, $inparams) = $DB->get_in_or_equal($q_ids);
                $sql_tags = "SELECT DISTINCT t.name FROM {tag} t JOIN {tag_instance} ti ON t.id = ti.tagid WHERE ti.itemid $insql AND ti.component = 'core_question' AND ti.itemtype = 'question'";
                $tags = $DB->get_records_sql($sql_tags, $inparams);
                foreach ($tags as $t) {
                    $tags_to_remove[] = $t->name;
                }
            }
        } 
        
        // IF FAILED OR PLACEMENT: Add to Incorrect Tags
        if (!$is_passed || $is_placement) {
             
             // Extract tags from WRONG answers
             $sql_not_perfect = "
                 SELECT qa.questionid
                FROM {question_attempts} qa
                JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id
                WHERE qa.questionusageid = :usageid
                AND qas.sequencenumber = (
                    SELECT MAX(sequencenumber) 
                    FROM {question_attempt_steps} 
                    WHERE questionattemptid = qa.id
                )
                AND (qas.fraction IS NULL OR qas.fraction < 1.0)
            ";
            $wrong_qs = $DB->get_records_sql($sql_not_perfect, ['usageid' => $attempt->uniqueid]);
            
            if (!empty($wrong_qs)) {
                $q_ids = array_keys($wrong_qs);
                list($insql, $inparams) = $DB->get_in_or_equal($q_ids);
                $sql_tags = "SELECT DISTINCT t.name FROM {tag} t JOIN {tag_instance} ti ON t.id = ti.tagid WHERE ti.itemid $insql AND ti.component = 'core_question' AND ti.itemtype = 'question'";
                $tags = $DB->get_records_sql($sql_tags, $inparams);
                foreach ($tags as $t) {
                    $incorrect_tags[] = $t->name;
                }
            }
        }
    }
    
    // 4. CLEANUP TAGS
    $final_incorrect_tags = array_diff(array_unique($incorrect_tags), array_unique($tags_to_remove));

    // Manual completion
    $completed_lesson_ids = [];
    $sql_manual = "SELECT cm.id FROM {course_modules_completion} cmc JOIN {course_modules} cm ON cmc.coursemoduleid = cm.id WHERE cmc.userid = ? AND cm.course = ? AND cmc.completionstate >= 1";
    $manual_cm = $DB->get_records_sql($sql_manual, [$userid, $courseid]);
    foreach ($manual_cm as $rec) {
        $completed_lesson_ids[] = intval($rec->id);
    }

    // Call Python
    $payload = [
        "user_id" => (int)$userid,
        "completed_lessons" => array_values(array_unique($completed_lesson_ids)),
        "incorrect_tags" => array_values($final_incorrect_tags), 
        "quiz_results" => []
    ];
    
    debug_log("Sending to Python: " . count($payload['incorrect_tags']) . " incorrect tags.");
    debug_log("Payload Tags: " . implode(', ', $payload['incorrect_tags']));
    
    $api_url = 'http://localhost:8001/api/adaptive/path';
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    debug_log("Python Response Code: $http_code");
    debug_log("Python Response Body: " . substr($response, 0, 500) . "..."); // Submit first 500 chars

    if ($http_code === 200 && $response) {
        $data = json_decode($response, true);
        
        // FAILSAFE: If no recommendations in EITHER path
        $sys_empty = empty($data['system_path']);
        $com_empty = empty($data['community_path']);
        
        if ($sys_empty && $com_empty) {
             $has_taken_placement = false;
        }
        $data['placement_status'] = $has_taken_placement ? 'completed' : 'pending';

        // Enhance Path Data with Moodle Context
        $cm_info = get_fast_modinfo($courseid);
        
        // Helper function to process items
        $process_items = function(&$list) use ($cm_info, $completed_lesson_ids) {
            if (!is_array($list)) return;
            foreach ($list as &$item) {
                try {
                    $cm = $cm_info->get_cm($item['lesson_id']);
                    $item['title'] = $cm->name; 
                    $item['url'] = $cm->url->out(false);
                    
                    // Re-verify completion status from Moodle side (just in case)
                    if (in_array($item['lesson_id'], $completed_lesson_ids)) {
                        $item['is_completed'] = true;
                    }
                } catch (Exception $ex) {
                    if (empty($item['url'])) $item['url'] = '#';
                }
            }
        };

        if (isset($data['system_path'])) $process_items($data['system_path']);
        if (isset($data['community_path'])) $process_items($data['community_path']);
        
        send_json_response($data);
    } else {
        send_json_response(['success' => false, 'message' => 'Lỗi kết nối AI'], 500);
    }

} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server Error'], 500);
}
?>
