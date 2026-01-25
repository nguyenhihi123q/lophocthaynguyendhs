<?php
namespace local_learning_analytics;

defined('MOODLE_INTERNAL') || die();

class observer {
    public static function quiz_submitted(\mod_quiz\event\attempt_graded $event) {
        global $DB;

        try {
            $data = $event->get_data();
            $userid = $data['userid'];
            $courseid = $data['courseid'];
            $attemptid = $data['objectid'];

            // 1. Lấy thông tin bài thi để có ID kết nối (uniqueid)
            $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid], '*', \MUST_EXIST);
            
            // 👇 [QUAN TRỌNG] Dùng uniqueid để lấy dữ liệu câu hỏi (Sửa lỗi Missing question)
            $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
            
            // Lấy CMID để lưu DB
            $cm = \get_coursemodule_from_instance('quiz', $attempt->quiz, $courseid, false, \IGNORE_MISSING);
            $current_cmid = $cm ? $cm->id : 0;

            // 2. Phân tích điểm (Smart Regex - Chấp mọi loại trộn câu hỏi)
            $slots = $quba->get_slots();

            $score_basic = 0;   // Nhóm 01-07
            $score_branch = 0;  // Nhóm 08-13
            $score_loop = 0;    // Nhóm 14-19
            $score_array = 0;   // Nhóm 20-25

            foreach ($slots as $slot) {
                // Lấy thông tin câu hỏi
                $qa = $quba->get_question_attempt($slot);
                $question = $qa->get_question();
                $q_name = $question->name; // Tên câu hỏi (VD: 01_CoBan...)
                
                // Lấy điểm (Chuyển NULL thành 0)
                $fraction = $qa->get_fraction();
                $val = ($fraction === null) ? 0 : $fraction;

                // Phân loại dựa vào số đầu tên câu hỏi
                if (preg_match('/^(\d+)_/', $q_name, $matches)) {
                    $q_num = intval($matches[1]);

                    if ($q_num >= 1 && $q_num <= 7) {
                        $score_basic += $val;
                    } elseif ($q_num >= 8 && $q_num <= 13) {
                        $score_branch += $val;
                    } elseif ($q_num >= 14 && $q_num <= 19) {
                        $score_loop += $val;
                    } elseif ($q_num >= 20 && $q_num <= 25) {
                        $score_array += $val;
                    }
                } else {
                    // Fallback theo thứ tự slot nếu tên không chuẩn
                    if ($slot >= 1 && $slot <= 7) $score_basic += $val;
                    elseif ($slot >= 8 && $slot <= 13) $score_branch += $val;
                    elseif ($slot >= 14 && $slot <= 19) $score_loop += $val;
                    elseif ($slot >= 20 && $slot <= 25) $score_array += $val;
                }
            }

            // 3. Logic Gợi ý (ID Cứng từ danh sách)
            $suggested_id = null;
            $reason = '';
            $debug_info = '';

            // Kiểm tra lần lượt
            if ($score_basic < 3.5) { 
                $reason = 'remedial';
                $debug_info = "Yếu Cơ bản ($score_basic/7)";
                $suggested_id = 15; // Bài 8
            } 
            elseif ($score_branch < 3) { 
                $reason = 'remedial';
                $debug_info = "Yếu Rẽ nhánh ($score_branch/6)";
                $suggested_id = 25; // Bài 18
            }
            elseif ($score_loop < 3) { 
                $reason = 'remedial';
                $debug_info = "Yếu Vòng lặp ($score_loop/6)";
                $suggested_id = 36; // Bài 29
            }
            elseif ($score_array < 3) { 
                $reason = 'remedial';
                $debug_info = "Yếu Mảng ($score_array/6)";
                $suggested_id = 48; // Bài 41
            }
            else { 
                $reason = 'advanced';
                $debug_info = "Xuất sắc! (Full kiến thức)";
                $suggested_id = 99; // Bài 91
            }

            // 4. Lưu vào Database
            $DB->delete_records('local_la_recommend', ['userid' => $userid, 'courseid' => $courseid]);

            if ($suggested_id) {
                $rec = (object)[
                    'userid'         => $userid, 
                    'courseid'       => $courseid,
                    'current_cmid'   => $current_cmid, 
                    'suggested_cmid' => $suggested_id,
                    'reason'         => $reason . ' - ' . $debug_info, 
                    'timecreated'    => time()
                ];
                $DB->insert_record('local_la_recommend', $rec);
            }

        } catch (\Exception $e) {
            \debugging('Lỗi AI Adaptive Learning: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}