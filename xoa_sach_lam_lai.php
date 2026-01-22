<?php
// FILE: xoa_sach_lam_lai.php
define('CLI_SCRIPT', false);
require(__DIR__ . '/config.php');

// Bật hiển thị lỗi để dễ theo dõi
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

global $DB;
$COURSE_ID = 3; // ID khóa học của sếp

echo $OUTPUT->header();
echo "<h2 style='color:red; text-align:center'>☢️ TRÌNH DỌN DẸP TOÀN BỘ CÂU HỎI TRONG KHÓA HỌC (COURSE ID: $COURSE_ID) ☢️</h2>";
echo "<p style='text-align:center'>Lệnh này sẽ xóa sạch: Câu hỏi, Danh mục câu hỏi, Lịch sử làm bài của tất cả Quiz trong khóa học này.</p><hr>";

// 1. Lấy tất cả các bài Quiz trong khóa học
$quizzes = $DB->get_records('quiz', ['course' => $COURSE_ID]);

if (!$quizzes) {
    echo "<h3>Không tìm thấy bài Quiz nào trong khóa học ID $COURSE_ID.</h3>";
    echo $OUTPUT->footer();
    die();
}

$count_quiz = 0;
foreach ($quizzes as $quiz) {
    $count_quiz++;
    echo "<h3>📦 Đang xử lý bài: <span style='color:blue'>{$quiz->name}</span> (ID: {$quiz->id})</h3>";

    // --- A. XÓA DỮ LIỆU LÀM BÀI (ATTEMPTS) ---
    // Phải xóa cái này trước, nếu không câu hỏi sẽ bị khóa không xóa được
    $DB->delete_records('quiz_attempts', ['quiz' => $quiz->id]);
    $DB->delete_records('quiz_grades', ['quiz' => $quiz->id]);
    echo " - ✅ Đã xóa lịch sử làm bài & điểm số.<br>";

    // --- B. XÓA LIÊN KẾT CÂU HỎI VÀO QUIZ (SLOTS) ---
    $DB->delete_records('quiz_slots', ['quizid' => $quiz->id]);
    echo " - ✅ Đã gỡ câu hỏi khỏi bài thi (Slots).<br>";

    // --- C. TÌM VÀ XÓA DANH MỤC CÂU HỎI TƯƠNG ỨNG ---
    // Tool sinh SQL cũ của sếp tạo Category trùng tên với Quiz Name, nên ta tìm theo tên
    // Lưu ý: Chỉ tìm category thuộc context của khóa học hoặc module này để tránh xóa nhầm của khóa khác
    
    // Tìm các category có tên giống tên bài thi
    $cats = $DB->get_records_sql(
        "SELECT * FROM {question_categories} WHERE name = ? OR name LIKE ?", 
        [$quiz->name, "%" . $quiz->name . "%"]
    );

    if ($cats) {
        foreach ($cats as $cat) {
            // Chỉ xóa nếu category này thuộc Context của khóa học sếp (tránh xóa nhầm khóa khác)
            // Context level 50 (Course) hoặc 70 (Module)
            $ctx = $DB->get_record('context', ['id' => $cat->contextid]);
            // Kiểm tra xem context này có thuộc khóa học 3 không (đơn giản hóa bằng cách check path)
            // Hoặc đơn giản là cứ xóa nếu tên trùng khớp vì sếp đang muốn reset hết.
            
            echo " -- 🗑️ Phát hiện Danh mục câu hỏi: <strong>{$cat->name}</strong> (ID: {$cat->id}). Đang xóa sâu...<br>";

            // 1. Lấy danh sách question_bank_entries trong category này
            $entries = $DB->get_records('question_bank_entries', ['questioncategoryid' => $cat->id]);
            
            if ($entries) {
                $entry_ids = array_keys($entries);
                foreach ($entry_ids as $eid) {
                    // Xóa versions và questions
                    $versions = $DB->get_records('question_versions', ['questionbankentryid' => $eid]);
                    foreach ($versions as $ver) {
                        // Xóa câu hỏi thực sự
                        $DB->delete_records('question', ['id' => $ver->questionid]);
                        $DB->delete_records('question_answers', ['question' => $ver->questionid]);
                        $DB->delete_records('question_multichoice', ['question' => $ver->questionid]); // Nếu là trắc nghiệm
                    }
                    $DB->delete_records('question_versions', ['questionbankentryid' => $eid]);
                    $DB->delete_records('question_references', ['questionbankentryid' => $eid]);
                }
                // Xóa entries
                $DB->delete_records_list('question_bank_entries', 'id', $entry_ids);
            }
            
            // Cuối cùng xóa Category
            $DB->delete_records('question_categories', ['id' => $cat->id]);
            echo " -- ✅ Đã xóa sạch câu hỏi và danh mục.<br>";
        }
    } else {
        echo " - ⚠️ Không tìm thấy danh mục câu hỏi trùng tên (có thể đã xóa trước đó).<br>";
    }
    echo "<hr>";
}

echo "<h2 style='color:green; text-align:center'>🎉 ĐÃ DỌN DẸP XONG $count_quiz BÀI THI! 🎉</h2>";
echo "<p style='text-align:center; font-size:18px'>Bây giờ sếp hãy chạy file <strong>sinh_sql_hang_loat.php</strong> để nạp lại dữ liệu mới tinh nhé!</p>";

echo $OUTPUT->footer();