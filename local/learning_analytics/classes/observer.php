<?php
namespace local_learning_analytics;

defined('MOODLE_INTERNAL') || die();

/**
 * Xử lý sự kiện sau khi sinh viên nộp bài trắc nghiệm.
 */
class observer {
    public static function quiz_submitted(\mod_quiz\event\attempt_submitted $event) {
        global $DB;

        try {
            // 1. Lấy dữ liệu cơ bản từ sự kiện
            $data = $event->get_data();
            $userid = $data['userid'];
            $courseid = $data['courseid'];
            
            // 2. Truy vấn thông tin lần làm bài và bài trắc nghiệm
            $attempt = $DB->get_record('quiz_attempts', ['id' => $data['objectid']], '*', \MUST_EXIST);
            $quiz = $DB->get_record('quiz', ['id' => $attempt->quiz], '*', \MUST_EXIST);
            
            // 3. Lấy Course Module ID (cmid) chính xác
            $cm = \get_coursemodule_from_instance('quiz', $quiz->id, $courseid, false, \MUST_EXIST);
            $current_cmid = $cm->id;

            // 4. Tính toán điểm số theo phần trăm
            if ($quiz->sumgrades > 0) {
                $score = ($attempt->sumgrades / $quiz->sumgrades) * 100;
                
                // Phân loại logic gợi ý dựa trên điểm số
                $reason = 'popular';
                $suggested_id = null;

                if ($score < 50) {
                    // Nhóm Yếu: Gợi ý bài học nền tảng/ôn tập
                    $reason = 'remedial';
                    $suggested_id = analytics_helper::get_remedial_activity($courseid);
                } else if ($score >= 85) {
                    // Nhóm Giỏi: Gợi ý thử thách nâng cao
                    $reason = 'advanced';
                    $suggested_id = analytics_helper::get_challenge_activity($courseid);
                    
                    // Fallback: Nếu không có bài nâng cao, lấy bài tiếp theo theo số đông
                    if (!$suggested_id) {
                        $suggested_id = analytics_helper::get_popular_next_cm($current_cmid);
                    }
                } else {
                    // Nhóm Khá: Gợi ý bài học tiếp theo theo tiến độ phổ biến
                    $reason = 'popular';
                    $suggested_id = analytics_helper::get_popular_next_cm($current_cmid);
                }

                // 5. Ghi nhận lộ trình vào Database
                if ($suggested_id) {
                    $rec = (object)[
                        'userid'         => $userid, 
                        'courseid'       => $courseid,
                        'current_cmid'   => $current_cmid, 
                        'suggested_cmid' => $suggested_id,
                        'reason'         => $reason, 
                        'timecreated'    => time()
                    ];
                    
                    // Làm sạch dữ liệu cũ của user trong khóa học này trước khi lưu mới
                    $DB->delete_records('local_la_recommend', [
                        'userid' => $userid, 
                        'courseid' => $courseid
                    ]);
                    
                    $DB->insert_record('local_la_recommend', $rec);
                }
            }
        } catch (\Exception $e) {
            // Đảm bảo lỗi logic AI không làm treo tiến trình nộp bài của Moodle
            \debugging('Lỗi AI Adaptive Learning: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}