<?php
// Tệp này thuộc về hệ thống Moodle - http://moodle.org/
//
// Các hàm thư viện dùng chung cho plugin Khảo sát đầu vào (Entry Survey)

defined('MOODLE_INTERNAL') || die();

/**
 * Kiểm tra xem người dùng có cần phải hoàn thành bài khảo sát hay không
 * 
 * @param int $userid ID của người dùng cần kiểm tra
 * @return bool Trả về True nếu yêu cầu phải làm khảo sát
 */
function local_entry_survey_required($userid)
{
    global $DB;

    // Kiểm tra xem người dùng đã có bản ghi hoàn thành khảo sát trong DB chưa
    $record = $DB->get_record('local_entry_survey_responses', array('userid' => $userid));

    if ($record && $record->completed == 1) {
        return false;
    }

    return true;
}

/**
 * Lấy URL của trang khảo sát
 * 
 * @return moodle_url URL của trang khảo sát
 */
function local_entry_survey_get_url()
{
    return new moodle_url('/local/entry_survey/survey.php');
}

/**
 * Lưu các câu trả lời khảo sát của người dùng
 * 
 * @param int $userid ID của người dùng
 * @param object $data Dữ liệu từ form khảo sát
 * @return bool Trạng thái thành công hay thất bại
 */
function local_entry_survey_save_responses($userid, $data)
{
    global $DB;

    $record = new stdClass();
    $record->userid = $userid;
    $record->grade_level = $data->grade_level;
    $record->learning_goal = $data->learning_goal;
    $record->time_budget = $data->time_budget;
    $record->dominant_subject = $data->dominant_subject;
    $record->problem_solving = $data->problem_solving;
    $record->tech_literacy = $data->tech_literacy;
    $record->memory_type = $data->memory_type;
    $record->career_interest = $data->career_interest;
    $record->hobby_cluster = $data->hobby_cluster;
    $record->learning_style = $data->learning_style;
    $record->completed = 1;
    $record->timecreated = time();
    $record->timemodified = time();

    // Kiểm tra xem bản ghi của người dùng này đã tồn tại chưa
    $existing = $DB->get_record('local_entry_survey_responses', array('userid' => $userid));

    if ($existing) {
        $record->id = $existing->id;
        $record->timemodified = time();
        return $DB->update_record('local_entry_survey_responses', $record);
    } else {
        return $DB->insert_record('local_entry_survey_responses', $record);
    }
}

/**
 * Lấy dữ liệu trả lời khảo sát của người dùng
 * 
 * @param int $userid ID của người dùng
 * @return object|false Dữ liệu trả lời khảo sát hoặc false nếu không tìm thấy
 */
function local_entry_survey_get_responses($userid)
{
    global $DB;
    return $DB->get_record('local_entry_survey_responses', array('userid' => $userid));
}

/**
 * Can thiệp (Hook) vào quá trình xuất dữ liệu trang để chuyển hướng những người dùng cần làm khảo sát
 * Hàm này được gọi thông qua hook local_entry_survey_before_footer
 */
function local_entry_survey_before_footer()
{
    global $PAGE, $SESSION, $USER;

    // Bỏ qua nếu chưa đăng nhập hoặc là tài khoản khách (guest)
    if (!isloggedin() || isguestuser()) {
        return;
    }

    // Bỏ qua nếu đang ở trang khảo sát rồi (tránh chuyển hướng lặp vô hạn)
    if (strpos($PAGE->url->get_path(), '/local/entry_survey/') !== false) {
        return;
    }

    // Bỏ qua nếu là quản trị viên (admin)
    if (is_siteadmin()) {
        return;
    }

    // Kiểm tra xem cờ chuyển hướng có được thiết lập trong session KHÔNG HOẶC người dùng có cần làm khảo sát KHÔNG
    if (!empty($SESSION->entry_survey_redirect) || local_entry_survey_required($USER->id)) {
        // Xóa cờ trong session
        unset($SESSION->entry_survey_redirect);

        // Chuyển hướng đến trang khảo sát
        redirect(new moodle_url('/local/entry_survey/survey.php'));
    }
}

/**
 * Can thiệp (Hook) vào thanh điều hướng - một phương pháp hook thay thế
 * 
 * @param global_navigation $navigation
 */
function local_entry_survey_extend_navigation(global_navigation $navigation)
{
    global $PAGE, $SESSION, $USER;

    // Chèn mã CSS cho trang chủ (chạy sớm, trước khi thẻ <head> được in ra)
    if ($PAGE->pagetype === 'site-index') {
        $PAGE->requires->css('/local/entry_survey/styles/frontpage.css');
    }

    // Bỏ qua phần còn lại nếu chưa đăng nhập hoặc là tài khoản khách
    if (!isloggedin() || isguestuser()) {
        return;
    }

    // Bỏ qua nếu đang ở trang khảo sát rồi
    if (strpos($PAGE->url->get_path(), '/local/entry_survey/') !== false) {
        return;
    }

    // Bỏ qua nếu là quản trị viên
    if (is_siteadmin()) {
        return;
    }

    // Kiểm tra xem người dùng có cần phải hoàn thành khảo sát không
    if (local_entry_survey_required($USER->id)) {
        redirect(new moodle_url('/local/entry_survey/survey.php'));
    }
}
