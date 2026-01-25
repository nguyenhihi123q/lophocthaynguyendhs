<?php
namespace local_learning_analytics;

defined('MOODLE_INTERNAL') || die();

class analytics_helper {

    /**
     * 1. Tìm bài học tiếp theo (Dành cho nhóm Khá)
     * Ưu tiên bài học ngay sau bài hiện tại, loại bỏ các mục không phải học tập.
     */
    public static function get_popular_next_cm($current_cmid) {
        global $DB;
        
        try {
            $current_cm = $DB->get_record('course_modules', ['id' => $current_cmid], 'course, section', \MUST_EXIST);

            $sql = "SELECT cm.id 
                    FROM {course_modules} cm
                    JOIN {modules} m ON cm.module = m.id
                    WHERE cm.course = ? 
                    AND cm.id > ? 
                    AND m.name NOT IN ('forum', 'quiz', 'label') 
                    ORDER BY cm.section ASC, cm.id ASC LIMIT 1";
            
            $res = $DB->get_record_sql($sql, [$current_cm->course, $current_cmid]);
            return $res ? $res->id : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 2. Tìm bài ôn tập (Dành cho nhóm Yếu)
     * Lấy tài liệu hoặc trang nội dung đầu tiên để củng cố kiến thức.
     */
    public static function get_remedial_activity($courseid) {
        global $DB;
        // Chỉ lấy các module chứa nội dung kiến thức thực sự
        $sql = "SELECT cm.id 
                FROM {course_modules} cm
                JOIN {modules} m ON cm.module = m.id
                WHERE cm.course = ? 
                AND m.name IN ('resource', 'url', 'page', 'book', 'lesson') 
                ORDER BY cm.section ASC, cm.id ASC LIMIT 1";
        
        $res = $DB->get_record_sql($sql, [$courseid]);
        return $res ? $res->id : null;
    }

    /**
     * 3. Tìm thử thách (Dành cho nhóm Giỏi)
     * Tìm bài tập có tên chứa từ khóa nâng cao hoặc thử thách.
     */
    public static function get_challenge_activity($courseid) {
        global $DB;
        // Bổ sung từ khóa tiếng Việt để khớp với dữ liệu thực tế của bạn
        $sql = "SELECT cm.id 
                FROM {course_modules} cm
                JOIN {modules} m ON cm.module = m.id
                JOIN {assign} a ON cm.instance = a.id
                WHERE cm.course = ? 
                AND m.name = 'assign'
                AND (a.name LIKE '%advanced%' 
                     OR a.name LIKE '%nâng cao%' 
                     OR a.name LIKE '%thử thách%') 
                LIMIT 1";
        
        try {
            $res = $DB->get_record_sql($sql, [$courseid]);
            return $res ? $res->id : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    // ... (Giữ nguyên code cũ)

    /**
     * Tìm ID bài học dựa trên từ khóa trong tên (Ví dụ: "Bài 7")
     */
    public static function find_cmid_by_name($courseid, $keyword) {
        $modinfo = \get_fast_modinfo($courseid);
        foreach ($modinfo->cms as $cm) {
            // 👇 SỬA Ở ĐÂY: Thêm dấu \ trước core_text
            if (strpos(\core_text::strtolower($cm->name), \core_text::strtolower($keyword)) !== false) {
                return $cm->id;
            }
        }
        return null; 
    }
}