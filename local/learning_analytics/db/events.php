<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    // ⚠️ TẠM ĐÓNG cái này lại để tránh lỗi vì chưa viết code xử lý
    /*
    [
        'eventname' => '\core\event\course_module_completion_updated',
        'callback'  => 'local_learning_analytics\observer::activity_completed',
    ],
    */

    // ✅ CHỈ MỞ cái này vì đã có code xử lý (Observer & Helper)
    [
        'eventname' => '\mod_quiz\event\attempt_graded',
        // Lưu ý: Tôi đã bỏ dấu \ ở đầu dòng callback cho chuẩn Moodle
        'callback'  => 'local_learning_analytics\observer::quiz_submitted',
    ],
];