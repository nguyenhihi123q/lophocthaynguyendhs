<?php
// FILE: tool_don_rac.php
define('CLI_SCRIPT', false);
require(__DIR__ . '/config.php');
require_once($CFG->dirroot . '/course/lib.php'); // Thư viện để xóa module

// Tắt lỗi giao diện
error_reporting(0);
ini_set('display_errors', 0);
// Tăng thời gian chạy vì xóa nhiều bài tốn thời gian
@set_time_limit(0); 

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

// ============================================================================
// 👇 CẤU HÌNH: NHỮNG TỪ KHÓA CẦN XÓA 👇
// (Cứ bài nào tên chứa những từ này sẽ bị xóa)
// ============================================================================

$COURSE_ID = 3;

// Danh sách từ khóa "Rác" cần dọn
$TU_KHOA_RAC = [
    'Quiz Template', 
    '(chép)', 
    'Bài tập thực hành', 
    'Bài tập Test Hàm Tự Viết',
    // 'Quiz: Bài 7', // <--- Nếu sếp muốn xóa cả bài 7, 8, 9 thì bỏ comment dòng này
    // 'Quiz: Bài 8',
    // 'Quiz: Bài 9'
];

// ============================================================================
// 🤖 MÁY DỌN RÁC
// ============================================================================

$PAGE->set_url(new moodle_url('/tool_don_rac.php'));
$PAGE->set_context($context);
$PAGE->set_title('Tool Dọn Rác');
$PAGE->set_heading('DỌN DẸP CÁC BÀI QUIZ THỪA');
$PAGE->set_pagelayout('base');

echo $OUTPUT->header();
global $DB;

echo "<div style='padding:20px; font-family:sans-serif'>";
echo "<h2>🧹 ĐANG QUÉT RÁC TRONG COURSE $COURSE_ID...</h2>";

try {
    // 1. Lấy tất cả Quiz trong Course 3
    // Chúng ta cần lấy ID của Course Module (cmid) để xóa
    $sql = "SELECT cm.id as cmid, m.name as modname, q.id as instance, q.name
            FROM {course_modules} cm
            JOIN {modules} m ON cm.module = m.id
            JOIN {quiz} q ON cm.instance = q.id
            WHERE cm.course = ? AND m.name = 'quiz'";
    
    $modules = $DB->get_records_sql($sql, [$COURSE_ID]);

    if (!$modules) {
        echo "<p>✅ Không tìm thấy bài Quiz nào.</p>";
    } else {
        $count_deleted = 0;
        echo "<table class='table table-bordered' style='margin-top:20px'>";
        echo "<thead class='thead-dark'><tr><th>ID</th><th>Tên Bài</th><th>Hành động</th></tr></thead>";
        echo "<tbody>";

        foreach ($modules as $cm) {
            $should_delete = false;
            
            // Kiểm tra xem tên bài có chứa từ khóa rác không
            foreach ($TU_KHOA_RAC as $keyword) {
                if (mb_strpos($cm->name, $keyword) !== false) {
                    $should_delete = true;
                    break;
                }
            }

            if ($should_delete) {
                // THỰC HIỆN XÓA (Gọi hàm chuẩn của Moodle)
                course_delete_module($cm->cmid);
                
                echo "<tr style='background-color: #f8d7da;'>";
                echo "<td>{$cm->instance}</td>";
                echo "<td>{$cm->name}</td>";
                echo "<td style='color:red; font-weight:bold'>🗑️ ĐÃ XÓA</td>";
                echo "</tr>";
                $count_deleted++;
            } else {
                // Bài sạch, giữ lại
                echo "<tr>";
                echo "<td>{$cm->instance}</td>";
                echo "<td>{$cm->name}</td>";
                echo "<td style='color:green'>✅ Giữ lại</td>";
                echo "</tr>";
            }
        }
        echo "</tbody></table>";

        // Xóa Cache để cập nhật giao diện khóa học
        rebuild_course_cache($COURSE_ID, true);

        echo "<div class='alert alert-success' style='margin-top:20px'>";
        echo "<h3>🎉 TỔNG KẾT: Đã xóa thành công $count_deleted bài rác!</h3>";
        echo "<p>Sếp hãy vào lại khóa học để kiểm tra độ sạch sẽ.</p>";
        echo "</div>";
    }

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h3>❌ LỖI:</h3>";
    echo "<p>".$e->getMessage()."</p>";
    echo "</div>";
}

echo "</div>";
echo $OUTPUT->footer();