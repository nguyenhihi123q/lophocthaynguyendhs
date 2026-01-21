<?php
// FILE: reset_toan_bo.php
define('CLI_SCRIPT', false);
require(__DIR__ . '/config.php');

// Cấu hình
@ini_set('display_errors', 0);
@ini_set('max_execution_time', 300);
require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url(new moodle_url('/reset_toan_bo.php'));
$PAGE->set_context($context);
$PAGE->set_title('Reset Toàn Bộ 108 Bài');
$PAGE->set_heading('CÔNG CỤ DỌN DẸP CÂU HỎI LỖI');

echo $OUTPUT->header();

global $DB;

echo "<h3>🔥 ĐANG TIẾN HÀNH XÓA CÂU HỎI LỖI TRONG COURSE 3...</h3>";

// 1. Lấy tất cả bài Quiz trong khóa học
$quizzes = $DB->get_records_sql("
    SELECT cm.id as cmid, q.id as quizid, q.name
    FROM {course_modules} cm
    JOIN {modules} m ON cm.module = m.id
    JOIN {quiz} q ON cm.instance = q.id
    WHERE cm.course = 3 AND m.name = 'quiz'
");

$count = 0;
echo "<ul>";
foreach ($quizzes as $quiz) {
    // 2. Xóa liên kết câu hỏi (Quiz Slots)
    // Việc này sẽ làm bài thi trở nên TRỐNG RỖNG (hết lỗi)
    $DB->delete_records('quiz_slots', ['quizid' => $quiz->quizid]);
    
    // 3. Reset điểm về 0
    $DB->set_field('quiz', 'sumgrades', 0, ['id' => $quiz->quizid]);
    
    echo "<li>Đã làm sạch: <strong>{$quiz->name}</strong></li>";
    $count++;
}
echo "</ul>";

// 4. Xóa Cache để Moodle cập nhật lại giao diện
rebuild_course_cache(3, true);

echo "<div class='alert alert-success'>
        <h1>✅ ĐÃ XONG!</h1>
        <p>Đã dọn dẹp $count bài thi.</p>
        <p>Bây giờ các bài thi đã trống và không còn báo lỗi.</p>
        <p>👉 Sếp hãy quay lại chạy file <strong>taocauhoi108.php</strong> để nạp lại dữ liệu chuẩn.</p>
      </div>";

echo $OUTPUT->footer();