<?php
defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . "/externallib.php");
require_once($CFG->dirroot . "/mod/quiz/lib.php");
require_once($CFG->dirroot . "/course/lib.php");

class local_giasutruong_external extends external_api {

    public static function create_quiz_parameters() {
        return new external_function_parameters(array(
            'courseid' => new external_value(PARAM_INT, 'ID của khóa học C++'),
            'sectionid' => new external_value(PARAM_INT, 'ID chương cần tạo Quiz'),
            'quizname' => new external_value(PARAM_TEXT, 'Tên bài kiểm tra')
        ));
    }

    public static function create_quiz($courseid, $sectionid, $quizname) {
        global $DB;

        $params = self::validate_parameters(self::create_quiz_parameters(), 
            array('courseid'=>$courseid, 'sectionid'=>$sectionid, 'quizname'=>$quizname));

        /*
        // 1. Tạo bản ghi Quiz mới trong Database
        $quiz = new stdClass();
        $quiz->course = $params['courseid'];
        $quiz->name = $params['quizname'];
        $quiz->intro = "Bài kiểm tra tự động cho " . $params['quizname'];
        $quiz->introformat = FORMAT_HTML;
        $quiz->timecreated = time();
        $quiz->preferredbehaviour = 'deferredfeedback';
        $quiz->attempts = 0;
        $quiz->grademethod = QUIZ_GRADEHIGHEST;
        $quiz->sumgrades = 10;
        $quiz->grade = 10;

        $quizid = $DB->insert_record('quiz', $quiz);

        // 2. Tạo Module để Quiz hiển thị trên giao diện (Course Module)
        $moduleinfo = new stdClass();
        $moduleinfo->course = $params['courseid'];
        $moduleinfo->module = $DB->get_field('modules', 'id', array('name' => 'quiz'));
        $moduleinfo->instance = $quizid;
        $moduleinfo->section = $params['sectionid'];
        $moduleinfo->visible = 1;

        $cm = add_course_module($moduleinfo);
        
        // 3. Đưa module vào danh sách hiển thị của Chương (Section)
        $section = $DB->get_record('course_sections', array('id' => $params['sectionid']));
        $mod_list = $section->sequence ? $section->sequence . "," . $cm : $cm;
        $DB->set_field('course_sections', 'sequence', $mod_list, array('id' => $params['sectionid']));

        // 4. Xóa cache và làm mới giao diện khóa học
        rebuild_course_cache($params['courseid'], true);
        */

        return array(
            'status' => 'success',
            'message' => 'Đã giả lập gọi API thành công, nhưng logic tạo Quiz đã bị VÔ HIỆU HÓA (comment out)'
        );
    }

    public static function create_quiz_returns() {
        return new external_single_structure(array(
            'status' => new external_value(PARAM_TEXT, 'Trạng thái'),
            'message' => new external_value(PARAM_TEXT, 'Thông báo')
        ));
    }
}