<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/config.php');

$start_id = 27;
$end_id = 51;
$output_file = __DIR__ . '/quiz_questions_tags_809.txt';

$q_ids = range($start_id, $end_id);
list($insql, $inparams) = $DB->get_in_or_equal($q_ids);

$sql = "
    SELECT q.id, q.name, q.questiontext
    FROM {question} q
    WHERE q.id $insql
    ORDER BY q.id
";

$questions = $DB->get_records_sql($sql, $inparams);
$content = "DANH SÁCH TAGS CÂU HỎI KIỂM TRA ĐẦU VÀO (Cập nhật: " . date('Y-m-d H:i:s') . ")\n";
$content .= "==================================================\n\n";

foreach ($questions as $q) {
    $tags = core_tag_tag::get_item_tags('core_question', 'question', $q->id);
    $tag_names = [];
    foreach ($tags as $t) {
        $tag_names[] = $t->rawname;
    }
    
    $tag_str = empty($tag_names) ? "(No tags)" : implode(', ', $tag_names);
    $clean_name = strip_tags($q->name);
    
    $content .= "ID: {$q->id} | {$clean_name}\n";
    $content .= "Tags: [{$tag_str}]\n";
    $content .= "--------------------------------------------------\n";
}

file_put_contents($output_file, $content);
echo "Exported tags to $output_file\n";
?>
