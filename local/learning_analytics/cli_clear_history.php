<?php
define('CLI_SCRIPT', true);

// Adjust path to config.php based on location: local/learning_analytics/
require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');

// Ensure we have DB access
global $DB;

echo "--------------------------------------------------\n";
echo "CLEARING STUDENT LEARNING HISTORY\n";
echo "--------------------------------------------------\n";

try {
    // 1. Clear Course Module Completion (Lịch sử hoàn thành bài học)
    // Table: mdl_course_modules_completion
    $count_completion = $DB->count_records('course_modules_completion');
    $DB->delete_records('course_modules_completion');
    echo "✓ Deleted $count_completion records from 'course_modules_completion' (History of completed lessons)\n";

    // 2. Clear Quiz Attempts (Lịch sử làm bài trắc nghiệm - chi tiết)
    // Table: mdl_quiz_attempts
    $count_attempts = $DB->count_records('quiz_attempts');
    $DB->delete_records('quiz_attempts');
    echo "✓ Deleted $count_attempts records from 'quiz_attempts' (Quiz attempts)\n";

    // 3. Clear Quiz Grades (Lịch sử điểm số tổng hợp)
    // Table: mdl_quiz_grades
    $count_grades = $DB->count_records('quiz_grades');
    $DB->delete_records('quiz_grades');
    echo "✓ Deleted $count_grades records from 'quiz_grades' (Quiz final grades)\n";

    // 4. (Optional) Clear System Entry Survey if needed for clean start
    // Table: mdl_local_entry_survey_responses
    if ($DB->get_manager()->table_exists('local_entry_survey_responses')) {
        $count_survey = $DB->count_records('local_entry_survey_responses');
        $DB->delete_records('local_entry_survey_responses');
        echo "✓ Deleted $count_survey records from 'local_entry_survey_responses' (Survey responses)\n";
    }

    echo "--------------------------------------------------\n";
    echo "SUCCESS: All learning history has been cleared.\n";
    echo "--------------------------------------------------\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
