<?php
/**
 * AJAX Handler: Adaptive Learning Path Recommendation
 * Gọi Python API để lấy lộ trình học tập cá nhân hóa
 */

// TẮT error display để tránh corrupt JSON
ini_set('display_errors', '0');
error_reporting(0);

// Start output buffering để bắt mọi output không mong muốn
ob_start();

define('AJAX_SCRIPT', true);

// Error handler - luôn trả về JSON
function send_json_response($data, $http_code = 200) {
    // Clean output buffer để loại bỏ mọi output trước đó
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set headers
    header('Content-Type: application/json');
    http_response_code($http_code);
    
    // Output JSON và exit
    echo json_encode($data);
    exit;
}

// Wrap toàn bộ trong try-catch
try {
    // FIX: Đường dẫn đúng là ../../ (2 cấp) không phải ../../../ (3 cấp)
    // File này ở: local/learning_analytics/
    // Config ở: root
    require_once('../../config.php');
    require_once($CFG->libdir . '/filelib.php');

    // Yêu cầu login
    require_login();

    $userid = $USER->id;
    $courseid = required_param('courseid', PARAM_INT);
} catch (Exception $e) {
    send_json_response([
        'success' => false,
        'error' => 'Authentication failed',
        'message' => 'Vui lòng đăng nhập lại'
    ], 401);
}

// 1. Lấy danh sách bài đã hoàn thành (Completion tracking)
$completed_lessons = [];

// Query course_modules_completion để lấy danh sách đã hoàn thành
$sql_completed = "SELECT cm.id as cmid
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cmc.coursemoduleid = cm.id
                  WHERE cmc.userid = ? 
                  AND cm.course = ?
                  AND cmc.completionstate >= 1";

$completed_records = $DB->get_records_sql($sql_completed, [$userid, $courseid]);
foreach ($completed_records as $rec) {
    $completed_lessons[] = intval($rec->cmid);
}

// 2. Lấy kết quả Quiz (Điểm số từng bài)
$quiz_results = [];

// 2. Lấy kết quả Quiz (Lấy trực tiếp từ bảng attempts để có dữ liệu ngay lập tức)
$quiz_results = [];

// Query lấy điểm cao nhất trong các lần làm bài của user cho mỗi quiz
$sql_quiz = "SELECT q.id as quiz_id, MAX(qa.sumgrades) as rawgrade, q.grade as maxgrade
             FROM {quiz} q
             JOIN {quiz_attempts} qa ON q.id = qa.quiz
             WHERE qa.userid = ? 
             AND q.course = ? 
             AND qa.state = 'finished'
             GROUP BY q.id, q.grade";

$quiz_records = $DB->get_records_sql($sql_quiz, [$userid, $courseid]);

foreach ($quiz_records as $quiz) {
    if ($quiz->rawgrade !== null && $quiz->maxgrade > 0) {
        $normalized_score = floatval($quiz->rawgrade) / floatval($quiz->maxgrade);
        
        // CHECK QUAN TRỌNG: Đây có phải bài Kiểm tra đầu vào không?
        // (Dựa vào ID 71 hoặc 809 hoặc tên)
        $is_entrance_exam = false;
        
        // Check theo ID cứng (đã biết qua debug)
        if ($quiz->quiz_id == 71 || $quiz->quiz_id == 809) {
            $is_entrance_exam = true;
        }
        else {
             // Check theo tên nếu cần
             // $name = mb_strtolower($quiz->name, 'UTF-8');
        }

        if ($is_entrance_exam) {
            // NẾU LÀ BÀI ĐẦU VÀO:
            // Không coi là một "Bài học" đã hoàn thành
            // Mà dùng điểm này để cập nhật Profile kỹ năng ban đầu
            $student_profile_data['basic_syntax'] = $normalized_score;
            $student_profile_data['variables'] = $normalized_score;
            $student_profile_data['control_flow'] = $normalized_score;
            // Gán các skill cơ bản bằng điểm bài test đầu vào
        } else {
            // Quiz thường -> Map sang Lesson ID
            $lesson_id = intval($quiz->quiz_id);
            $quiz_results[] = [
                "lesson_id" => $lesson_id,
                "score" => $normalized_score
            ];
        }
    }
}

// Đã xử lý ở trên


// ---------------------------------------------------------
// 1. LẤY DỮ LIỆU KHẢO SÁT HỆ THỐNG (System Entry Survey)
// ---------------------------------------------------------
$system_survey = $DB->get_record('local_entry_survey_responses', ['userid' => $userid]);

// KHÔNG reset biến $student_profile_data ở đây nữa!
// Nó đã chứa dữ liệu từ bài thi kiểm tra năng lực (nếu có)

if ($system_survey) {
    // Map dữ liệu survey sang profile vector (0.0 - 1.0)
    // Merge vào profile hiện tại (ưu tiên điểm thi thực tế nếu trùng key)
    
    // Ví dụ giả định mapping
    $survey_profile = [
        'grade_level' => floatval($system_survey->grade_level ?? 0.5),
        // ... thêm mapping
    ];
    
    // Merge: Nếu chưa có điểm skill từ bài thi thì lấy từ survey (nếu map được)
    // Hiện tại chỉ merge đơn giản
    $student_profile_data = array_merge($student_profile_data, $survey_profile);
}

// ---------------------------------------------------------
// 2. TÌM BÀI "KIỂM TRA NĂNG LỰC ĐẦU VÀO" TRONG KHÓA HỌC
// ---------------------------------------------------------
$modinfo = get_fast_modinfo($courseid); // Dùng courseid thay vì course
$entrance_quiz_url = '';
$found_entrance_quiz = false;

// CHECK CỤ THỂ CHO KHÓA C++ (Course ID = 3) theo yêu cầu User
// Link: http://localhost/lophocthaynguyendhs/mod/quiz/view.php?id=809
if ($courseid == 3) {
    $entrance_quiz_url = new moodle_url('/mod/quiz/view.php', ['id' => 809]);
    $entrance_quiz_url = $entrance_quiz_url->out();
    $found_entrance_quiz = true;
} 
else {
    // Với các khóa khác: Tìm module Quiz có tên chứa "Kiểm Tra Năng Lực"
    foreach ($modinfo->get_cms() as $cm) {
        if ($cm->modname === 'quiz' && $cm->uservisible) {
            $name = mb_strtolower($cm->name, 'UTF-8');
            if (mb_strpos($name, 'năng lực', 0, 'UTF-8') !== false || 
                mb_strpos($name, 'đầu vào', 0, 'UTF-8') !== false) {
                $entrance_quiz_url = $cm->url->out();
                $found_entrance_quiz = true;
                break; 
            }
        }
    }
}

// Fallback: Lấy bài quiz đầu tiên tìm thấy (Bất kỳ)
if (!$found_entrance_quiz) {
    foreach ($modinfo->get_cms() as $cm) {
        if ($cm->modname === 'quiz' && $cm->uservisible) {
            $entrance_quiz_url = $cm->url->out();
            break;
        }
    }
}

// Fallback 2: Nếu không thấy quiz nào -> Link về trang khóa học
if (empty($entrance_quiz_url)) {
    $entrance_quiz_url = new moodle_url('/course/view.php', ['id' => $courseid]);
    $entrance_quiz_url = $entrance_quiz_url->out();
}

// ---------------------------------------------------------
// 3. CHECK KẾT QUẢ QUIZ KHÓA HỌC (Logic chặn)
// ---------------------------------------------------------
// Early return: Nếu Profile data rỗng -> Tức là chưa làm bài Kiểm tra đầu vào (vì code trên fill profile từ bài này)
// VÀ cũng chưa làm bài quiz nào khác
if (empty($student_profile_data) && empty($quiz_results)) {
    send_json_response([
        'success' => true, 
        'path' => [],
        'student_profile' => $student_profile_data,
        'message' => 'Bạn cần hoàn thành "Kiểm Tra Năng Lực Đầu Vào" của khóa học để nhận lộ trình gợi ý.',
        'action_url' => $entrance_quiz_url
    ]);
}

// ---------------------------------------------------------
// 4. CHUẨN BỊ PAYLOAD GỬI PYTHON (Kết hợp 2 nguồn dữ liệu)
// ---------------------------------------------------------
$payload = [
    "user_id" => $userid,
    "completed_lessons" => $completed_lessons,
    "quiz_results" => $quiz_results,
    "student_profile" => $student_profile_data // FIX: Đổi key thành student_profile cho khớp Python
];

// 4. Gọi Python API
$api_url = 'http://localhost:8001/api/adaptive/path';

$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen(json_encode($payload))
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Timeout 30s
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); // Connection timeout 5s

// Debug logging
error_log("Adaptive Path Request - User: $userid, Course: $courseid");
error_log("Payload: " . json_encode($payload));

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
$request_time = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
curl_close($ch);

error_log("API Response - HTTP Code: $http_code, Time: {$request_time}s");

// 5. Xử lý Response
if ($http_code === 200 && $response) {
    $data = json_decode($response, true);

    if ($data && isset($data['path'])) {
        // Set time limit để tránh timeout
        set_time_limit(15);
        
        // Lấy modinfo một lần để tránh query lặp lại
        $modinfo = null;
        try {
            $modinfo = get_fast_modinfo($courseid);
        } catch (Exception $e) {
            error_log("get_fast_modinfo failed: " . $e->getMessage());
        }
        
        // Enrich dữ liệu: Thêm URL và metadata từ Moodle
        foreach ($data['path'] as &$item) {
            $lesson_id = $item['lesson_id'];

            // Lấy thông tin module từ Moodle
            try {
                if ($modinfo) {
                    $cm_info = $modinfo->get_cm($lesson_id);

                    $item['url'] = $cm_info->url ? $cm_info->url->out(false) : '#';
                    $item['module_type'] = $cm_info->modname;
                    $item['available'] = $cm_info->uservisible;
                } else {
                    $item['url'] = '#';
                    $item['available'] = false;
                }
            } catch (Exception $e) {
                error_log("Failed to enrich lesson $lesson_id: " . $e->getMessage());
                $item['url'] = '#';
                $item['available'] = false;
            }
        }

        // Trả về JSON enriched
        send_json_response($data);
    } else {
        // API trả về nhưng không có path
        send_json_response([
            'success' => false,
            'message' => 'API response invalid',
            'raw' => $response
        ], 500);
    }
} else {
    // Lỗi kết nối hoặc API error
    send_json_response([
        'success' => false,
        'message' => 'Failed to connect to Adaptive API',
        'http_code' => $http_code,
        'error' => $curl_error
    ], 500);
}
