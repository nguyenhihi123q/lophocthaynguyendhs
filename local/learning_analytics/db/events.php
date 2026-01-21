<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    // Khi học sinh hoàn thành một bài học (xem xong video, đọc xong tài liệu)
    [
        'eventname' => '\core\event\course_module_completion_updated',
        'callback'  => '\local_learning_analytics\observer::activity_completed',
    ],
    // Khi học sinh nộp bài kiểm tra (Quiz) - Trọng tâm của thuật toán cá nhân hóa
    [
        'eventname' => '\mod_quiz\event\attempt_submitted',
        'callback'  => '\local_learning_analytics\observer::quiz_submitted',
    ],
];