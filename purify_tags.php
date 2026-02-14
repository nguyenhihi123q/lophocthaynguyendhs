<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

// Các tag "gây nhiễu" cần loại bỏ khỏi các câu hỏi chuyên sâu
$polluted_tags = ['variables', 'data_types', 'syntax', 'cpp_basic', 'intro', 'basic_concepts'];

// 1. Lấy danh sách câu hỏi kiểm tra đầu vào (ID 27 -> 51)
$start_id = 27;
$end_id = 51;
$q_ids = range($start_id, $end_id);

list($insql, $inparams) = $DB->get_in_or_equal($q_ids);
$sql = "SELECT id, name, questiontext FROM {question} WHERE id $insql";
$questions = $DB->get_records_sql($sql, $inparams);

echo "--- STARTING TAG PURIFICATION ---\n";

foreach ($questions as $q) {
    // Xác định chủ đề chính của câu hỏi dựa trên ID hoặc Nội dung
    // Dựa trên structure đã biết:
    // 27-36: Cơ bản (Giữ nguyên hoặc lọc nhẹ)
    // 37-42: Mảng & Vòng lặp (Cần lọc variables/syntax)
    // 43-47: Con trỏ (Cần lọc variables/data_types)
    // 48-51: Struct/File (Cần lọc variables)

    $q_tags = core_tag_tag::get_item_tags('core_question', 'question', $q->id);
    $current_tag_names = array_column($q_tags, 'rawname');
    
    $tags_to_remove = [];
    
    // LOGIC LỌC THÔNG MINH
    
    // Nhóm Mảng (Arrays) - ID khoảng 37-42 (ước lượng) và 48-51
    // Kiểm tra keyword trong nội dung
    $text =  core_text::strtolower($q->questiontext . ' ' . $q->name);
    
    $is_array = (strpos($text, 'mảng') !== false || strpos($text, 'array') !== false);
    $is_pointer = (strpos($text, 'con trỏ') !== false || strpos($text, 'pointer') !== false);
    $is_loop = (strpos($text, 'vòng') !== false || strpos($text, 'loop') !== false);
    $is_struct = (strpos($text, 'struct') !== false || strpos($text, 'cấu trúc') !== false);
    
    if ($is_array || $is_pointer || $is_loop || $is_struct) {
        // Nếu là câu hỏi chuyên sâu, xóa các tag cơ bản gây nhiễu
        foreach ($polluted_tags as $bad_tag) {
            if (in_array($bad_tag, $current_tag_names)) {
                $tags_to_remove[] = $bad_tag;
            }
        }
    }
    
    // Xử lý đặc biệt cho các câu hỏi logic toán học (thường bị gán tag variables)
    if ($q->id >= 37) { // Các câu hỏi sau câu 36 đều là phần nâng cao hơn
         if (in_array('variables', $current_tag_names) && !$is_struct) {
             // Struct có thể giữ variables (member variables), còn lại xóa
             $tags_to_remove[] = 'variables';
         }
         if (in_array('syntax', $current_tag_names)) {
             $tags_to_remove[] = 'syntax'; 
         }
         if (in_array('data_types', $current_tag_names) && !$is_struct) {
             $tags_to_remove[] = 'data_types';
         }
    }

    $tags_to_remove = array_unique($tags_to_remove);

    if (!empty($tags_to_remove)) {
        echo "Q{$q->id} ({$q->name}): Removing [" . implode(', ', $tags_to_remove) . "]\n";
        foreach ($tags_to_remove as $bad_tag) {
             core_tag_tag::remove_item_tag('core_question', 'question', $q->id, $bad_tag);
        }
    }
}

echo "--- PURIFICATION COMPLETE ---\n";
?>
