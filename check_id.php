<?php
require_once('config.php');
require_login();

$courseid = 3; // Sửa ID khóa học ở đây
$modinfo = get_fast_modinfo($courseid);

echo "<pre>";
echo "COPY DANH SÁCH NÀY GỬI CHO AI:\n\n";
foreach ($modinfo->cms as $cm) {
    if ($cm->uservisible) { // Chỉ lấy các bài đang hiện
        echo "ID: " . $cm->id . " - Name: " . $cm->name . " (Type: " . $cm->modname . ")\n";
    }
}
echo "</pre>";