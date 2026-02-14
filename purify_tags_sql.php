<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/config.php');

// Các tag cần xóa khỏi câu hỏi nâng cao (Chỉ giữ lại cho đúng phần cơ bản)
$polluted_tags = ['variables', 'data_types', 'syntax', 'cpp_basic', 'intro', 'basic_concepts', 
                  'arithmetic', 'logic', 'expressions', 'math', 'operators', 'bitwise'];

// ID câu hỏi cần làm sạch (từ 34 trở đi là bắt đầu vào phần vòng lặp/mảng/con trỏ)
$start_id = 34;
$end_id = 51; // Đến hết con trỏ/file

echo "--- STARTING SQL TAG CLEANSING ---\n";

// 1. Lấy ID của các tag bị ô nhiễm
list($insql_tags, $inparams_tags) = $DB->get_in_or_equal($polluted_tags);
$sql_tags = "SELECT id, rawname FROM {tag} WHERE rawname $insql_tags";
$tags = $DB->get_records_sql($sql_tags, $inparams_tags);
$tag_ids = array_keys($tags);

if (empty($tag_ids)) {
    die("No polluted tags found in DB.\n");
}

// 2. Lấy ID câu hỏi mục tiêu
$q_ids = range($start_id, $end_id);
list($insql_q, $inparams_q) = $DB->get_in_or_equal($q_ids);

// 3. Xóa records trong tag_instance
// itemid = question id
// component = 'core_question'
// itemtype = 'question'
// tagid IN (...)

$params = array_merge(['core_question', 'question'], $tag_ids, $q_ids);

// Tạo câu lệnh DELETE
// Note: $inparams_tags và $inparams_q được sinh ra bởi get_in_or_equal nên đã có placeholder ?
// Ta cần ghép khéo léo.
// get_in_or_equal trả về "IN (?,?,?)"

$tag_placeholders = implode(',', array_fill(0, count($tag_ids), '?'));
$q_placeholders = implode(',', array_fill(0, count($q_ids), '?'));

$sql_delete = "
    DELETE FROM {tag_instance}
    WHERE component = ?
      AND itemtype = ?
      AND tagid IN ($tag_placeholders)
      AND itemid IN ($q_placeholders)
";

echo "Executing cleanup for Questions ID $start_id-$end_id removing tags: " . implode(', ', $polluted_tags) . "\n";

try {
    $DB->execute($sql_delete, $params);
    echo "SUCCESS: Cleanup completed. Overlapping tags removed.\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
