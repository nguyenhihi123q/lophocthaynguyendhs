<?php
// FULL DIAGNOSTIC SCRIPT
define('AJAX_SCRIPT', true);
require_once('../../config.php');

$courseid = 3; 
$userid = $USER->id;

echo "<style>body{font-family:sans-serif; line-height:1.6} .ok{color:green} .fail{color:red; font-weight:bold} .box{border:1px solid #ccc; padding:10px; margin:10px 0; background:#f9f9f9}</style>";
echo "<h1>🕵️‍♂️ ADAPTIVE PATH DIAGNOSTIC</h1>";
echo "User: <b>{$USER->username}</b> (ID: $userid) | Course: $courseid<br>";

// --------------------------------------------------------------------
// BƯỚC 1: KIỂM TRA ĐIỂM THI (DATABASE)
// --------------------------------------------------------------------
echo "<h2>1. KIỂM TRA ĐIỂM THI (Database Moodle)</h2>";
$sql_quiz = "SELECT q.id as quiz_id, q.name, MAX(qa.sumgrades) as rawgrade, q.grade as maxgrade
             FROM {quiz} q
             JOIN {quiz_attempts} qa ON q.id = qa.quiz
             WHERE qa.userid = ? AND q.course = ? AND qa.state = 'finished'
             GROUP BY q.id, q.grade";

$quiz_records = $DB->get_records_sql($sql_quiz, [$userid, $courseid]);

if (empty($quiz_records)) {
    echo "<div class='fail'>❌ KHÔNG TÌM THẤY ĐIỂM THI NÀO!</div>";
    echo "Bạn cần làm bài kiểm tra và 'Submit all and finish'.<br>";
} else {
    echo "<div class='ok'>✅ Tìm thấy " . count($quiz_records) . " bài thi.</div>";
    foreach ($quiz_records as $rec) {
        echo " - Quiz ID: <b>{$rec->quiz_id}</b> | Name: <b>{$rec->name}</b> | Score: {$rec->rawgrade}/{$rec->maxgrade}<br>";
    }
}

// --------------------------------------------------------------------
// BƯỚC 2: LOGIC XỬ LÝ (PHP)
// --------------------------------------------------------------------
echo "<h2>2. LOGIC XỬ LÝ (PHP)</h2>";
$student_profile_data = [];
$quiz_results = [];
$found_entry_exam = false;

foreach ($quiz_records as $quiz) {
    echo "<div class='box'>";
    echo "Processing Quiz ID: {$quiz->quiz_id}...<br>";
    
    $normalized_score = floatval($quiz->rawgrade) / floatval($quiz->maxgrade);
    echo " -> Normalized Score: $normalized_score<br>";

    // LOGIC CHECK BÀI ĐẦU VÀO
    $is_entrance = false;
    
    // Check ID
    if ($quiz->quiz_id == 71 || $quiz->quiz_id == 809) {
        $is_entrance = true;
        echo " -> 🎯 MATCH BY ID (71/809)<br>";
    }
    
    // Check Name
    $name = mb_strtolower($quiz->name, 'UTF-8');
    if (mb_strpos($name, 'năng lực') !== false || mb_strpos($name, 'đầu vào') !== false) {
        $is_entrance = true;
        echo " -> 🎯 MATCH BY NAME ('$name')<br>";
    }

    if ($is_entrance) {
        echo "<span class='ok'>✅ ĐÂY LÀ BÀI KIỂM TRA ĐẦU VÀO -> Cập nhật Profile</span><br>";
        $student_profile_data['basic_syntax'] = $normalized_score;
        $student_profile_data['variables'] = $normalized_score;
        $student_profile_data['control_flow'] = $normalized_score;
        $found_entry_exam = true;
    } else {
        echo " -> Đây là bài học thường -> Thêm vào history.<br>";
        $quiz_results[] = ["lesson_id" => intval($quiz->quiz_id), "score" => $normalized_score];
    }
    echo "</div>";
}

if (empty($student_profile_data) && empty($quiz_results)) {
    echo "<div class='fail'>❌ STOP: Cả Profile và History đều rỗng -> CODE SẼ CHẶN HIỂN THỊ TẠI ĐÂY!</div>";
    die();
} else {
    echo "<div class='ok'>✅ Logic OK. Chuẩn bị gọi API.</div>";
    echo "Profile data: " . json_encode($student_profile_data) . "<br>";
}

// --------------------------------------------------------------------
// BƯỚC 3: GỌI API PYTHON THỰC TẾ
// --------------------------------------------------------------------
echo "<h2>3. GỌI API PYTHON (Real Request)</h2>";

$payload = [
    "user_id" => $userid,
    "completed_lessons" => [],     // Demo
    "quiz_results" => $quiz_results,
    "student_profile" => $student_profile_data
];

$api_url = 'http://localhost:8001/api/adaptive/path';
echo "Calling URL: $api_url...<br>";
echo "Payload: <pre>" . json_encode($payload, JSON_PRETTY_PRINT) . "</pre>";

$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<h3>📡 API RESPONSE (HTTP $http_code)</h3>";

if ($http_code == 200) {
    $json = json_decode($response, true);
    echo "<div class='box' style='background:#e8f5e9'>";
    echo "<pre>" . json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
    echo "</div>";
    
    if (!empty($json['path'])) {
        echo "<h1 class='ok'>🎉 KẾT QUẢ: THÀNH CÔNG! Lộ trình đã được trả về.</h1>";
    } else {
        echo "<h1 class='fail'>⚠️ KẾT QUẢ: RỖNG (API trả về path=[])</h1>";
    }
} else {
    echo "<div class='fail'>❌ API FAILED: $http_code</div>";
    echo "Error: $error <br>";
    echo "Raw Response: $response";
}
