<?php
// FILE: fix_loi_v2.php
define('CLI_SCRIPT', false);
require(__DIR__ . '/config.php');

// Tắt lỗi hiển thị
error_reporting(0);
ini_set('display_errors', 0);

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

global $DB;
$COURSE_ID = 3; // ID khóa học

echo $OUTPUT->header();
echo "<h2>🚑 TRÌNH DỌN DẸP V2 (QUÉT SÂU)</h2>";

// Tìm tất cả các bài có chữ "bài test" trong tên
$quizzes = $DB->get_records_sql("SELECT id, name FROM {quiz} WHERE course = ? AND name LIKE ?", [$COURSE_ID, "%bài test%"]);

$sql_clean = "";
$count = 0;

if ($quizzes) {
    echo "<ul>";
    foreach ($quizzes as $quiz) {
        // Chỉ chọn những bài cần xóa (Sếp có thể nhìn tên để biết)
        // Code này sẽ tạo lệnh xóa cho TẤT CẢ các bài Quiz tìm thấy để sếp reset lại từ đầu cho sạch
        $count++;
        echo "<li>Đã tìm thấy: <strong>{$quiz->name}</strong> (ID: {$quiz->id})</li>";
        
        $sql_clean .= "-- Xóa dữ liệu lỗi bài: {$quiz->name}\n";
        $sql_clean .= "DELETE FROM mdl_quiz_slots WHERE quizid = {$quiz->id};\n";
        // Lưu ý: Không xóa mdl_quiz (để giữ vỏ bài thi), chỉ xóa câu hỏi bên trong
        $sql_clean .= "DELETE FROM mdl_question_categories WHERE name = '{$quiz->name}' AND contextid IN (SELECT id FROM mdl_context WHERE instanceid = {$COURSE_ID});\n\n";
    }
    echo "</ul>";
    echo "<p><strong>Tổng cộng: $count bài.</strong></p>";
} else {
    echo "<p style='color:red'>Vẫn không tìm thấy bài nào! Sếp kiểm tra lại COURSE_ID xem có đúng là 3 không?</p>";
}

echo "<h3>👇 COPY ĐOẠN SQL NÀY VÀO PHPMYADMIN ĐỂ CHẠY 👇</h3>";
echo "<textarea style='width:100%; height:400px; font-family:monospace; background:#fff0f0; padding:10px; border:2px solid red;' onclick='this.select()'>";
echo $sql_clean;
echo "</textarea>";

echo $OUTPUT->footer();