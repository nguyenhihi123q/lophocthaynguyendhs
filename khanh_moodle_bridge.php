<?php
define('CLI_SCRIPT', false);
require(__DIR__ . '/config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');

// 1. TĂNG SỨC MẠNH CHO SERVER (Để không bị chết giữa đường)
@ini_set('display_errors', 0); // Tắt lỗi rác
@set_time_limit(0);            // Chạy vô tận, không timeout
@ini_set('memory_limit', '1024M'); // Cấp 1GB Ram cho script này xử lý

header('Content-Type: application/json');

// Check Key
if (!isset($_POST['key']) || $_POST['key'] !== "KHANH_CPP_2026") {
    die(json_encode(['status' => 'error', 'message' => 'Sai Key!']));
}

$courseid      = (int)$_POST['courseid'];
$template_cmid = (int)$_POST['template_cmid'];
$after_cmid    = (int)$_POST['after_cmid'];
$new_name      = $_POST['new_name'];

try {
    global $DB;
    $adminuser = get_admin();
    \core\session\manager::set_user($adminuser);

    // 2. CHUẨN BỊ
    $cm_template = get_coursemodule_from_id('quiz', $template_cmid, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $courseid), '*', MUST_EXIST);
    
    // Tìm section đích
    $after_mod = $DB->get_record('course_modules', ['id' => $after_cmid], '*', MUST_EXIST);
    $target_section = $DB->get_record('course_sections', ['id' => $after_mod->section], '*', MUST_EXIST);

    // 3. NHÂN BẢN (DUPLICATE)
    // Sếp lưu ý: Hàm này chạy rất nặng
    $newcm = mod_duplicate_activity($course, $cm_template, $target_section);

    // 4. "TRUY TÌM" ID MỚI (Bắt buộc phải tìm lại cho chắc ăn)
    // Nếu $newcm bị thiếu thông tin, ta sẽ tìm bài Quiz mới nhất vừa được tạo ra trong khóa học
    if (!$newcm || empty($newcm->id)) {
         $quiz_module_id = $DB->get_field('modules', 'id', ['name' => 'quiz']);
         // Lấy bài Quiz có ID lớn nhất trong khóa này (chính là bài vừa tạo)
         $newcm = $DB->get_record_sql("SELECT * FROM {course_modules} 
                                       WHERE course = ? AND module = ? 
                                       ORDER BY id DESC LIMIT 1", [$courseid, $quiz_module_id]);
    }

    if (!$newcm) {
        throw new Exception("Không tìm thấy bài vừa nhân bản!");
    }

    // 5. CƯỠNG CHẾ ĐỔI TÊN & DI CHUYỂN (SQL UPDATE)
    // Update tên vào bảng quiz
    $DB->execute("UPDATE {quiz} SET name = ? WHERE id = ?", [$new_name, $newcm->instance]);
    
    // Update section vào bảng course_modules
    $DB->execute("UPDATE {course_modules} SET section = ? WHERE id = ?", [$target_section->id, $newcm->id]);

    // 6. XỬ LÝ VỊ TRÍ (SEQUENCE)
    // Lấy danh sách bài hiện tại trong section đích
    $current_seq = $DB->get_field('course_sections', 'sequence', ['id' => $target_section->id]);
    $seq_array = explode(',', $current_seq);
    
    // Xóa ID mới (để xếp lại cho đúng)
    $seq_array = array_diff($seq_array, [$newcm->id]);
    
    // Chèn vào sau $after_cmid
    $pos = array_search($after_cmid, $seq_array);
    if ($pos !== false) {
        array_splice($seq_array, $pos + 1, 0, $newcm->id);
    } else {
        $seq_array[] = $newcm->id;
    }
    
    // Lưu lại vị trí mới
    $final_seq = implode(',', $seq_array);
    $DB->set_field('course_sections', 'sequence', $final_seq, ['id' => $target_section->id]);

    // 7. XÓA CACHE (Để hiển thị tên mới lên web)
    rebuild_course_cache($courseid, true);

    echo json_encode(['status' => 'success', 'new_cmid' => $newcm->id]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}