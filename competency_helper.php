<?php
defined('MOODLE_INTERNAL') || die();

class competency_helper {
    /**
     * Đồng bộ hóa năng lực từ Activity Completion sang Competency cho một user trong khóa học.
     */
    public static function sync_user_course_progress($userid, $courseid) {
        global $DB;
        
        // 1. Lấy tất cả các liên kết Competency - Module trong khóa học
        $sql = "SELECT mc.competencyid, cm.id as cmid
                FROM {competency_modulecomp} mc
                JOIN {course_modules} cm ON mc.cmid = cm.id
                WHERE cm.course = ?";
        $links = $DB->get_records_sql($sql, [$courseid]);
        
        foreach ($links as $link) {
            // 2. Kiểm tra xem Module này đã hoàn thành chưa
            $completion = $DB->get_record('course_modules_completion', [
                'coursemoduleid' => $link->cmid, 
                'userid' => $userid,
                'completionstate' => 1 // State 1 = Complete
            ]);
            
            if ($completion) {
                // 3. Nếu bài đã xong, ép trạng thái Đạt cho năng lực tương ứng
                // Bảng chi tiết (usercomp)
                if (!$DB->record_exists('competency_usercomp', ['userid' => $userid, 'competencyid' => $link->competencyid])) {
                    $uc = new stdClass();
                    $uc->userid = $userid;
                    $uc->competencyid = $link->competencyid;
                    $uc->proficiency = 1;
                    $uc->grade = 1;
                    $uc->timecreated = $uc->timemodified = time();
                    $uc->usermodified = 2;
                    $DB->insert_record('competency_usercomp', $uc);
                } else {
                    $DB->set_field('competency_usercomp', 'proficiency', 1, ['userid' => $userid, 'competencyid' => $link->competencyid]);
                }
                
                // Bảng tổng hợp (usercompcourse) - Để nhảy số thanh tiến trình
                if (!$DB->record_exists('competency_usercompcourse', ['userid' => $userid, 'courseid' => $courseid, 'competencyid' => $link->competencyid])) {
                    $ucc = new stdClass();
                    $ucc->userid = $userid;
                    $ucc->courseid = $courseid;
                    $ucc->competencyid = $link->competencyid;
                    $ucc->proficiency = 1;
                    $ucc->grade = 1;
                    $ucc->timecreated = $ucc->timemodified = time();
                    $ucc->usermodified = 2;
                    $DB->insert_record('competency_usercompcourse', $ucc);
                } else {
                    $DB->set_field('competency_usercompcourse', 'proficiency', 1, ['userid' => $userid, 'courseid' => $courseid, 'competencyid' => $link->competencyid]);
                }
            }
        }
    }
}
