<?php
namespace local_learning_analytics\analytics\target;

defined('MOODLE_INTERNAL') || die();

// Kế thừa Binary (Nhị phân) cho dễ: 0 = Cần hỗ trợ, 1 = Xuất sắc
class next_activity_recommendation extends \core_analytics\local\target\binary {

    // 1. Tên hiển thị trong trang Admin > Analytics > Models
    public function get_name() {
        return get_string('target_next_activity', 'local_learning_analytics');
    }

    // 2. Định nghĩa đối tượng phân tích (Sinh viên trong khóa học)
    public function is_valid_analyser(\core_analytics\local\analyser\base $analyser) {
        return ($analyser instanceof \core_analytics\local\analyser\student_enrolments);
    }

    // 3. Định nghĩa ý nghĩa của kết quả dự đoán (0 và 1)
    protected function get_classes() {
        return [
            0 => 'Cần hỗ trợ (Điểm thấp)',
            1 => 'Xuất sắc (Học nâng cao)'
        ];
    }

    // 4. (QUAN TRỌNG) Hàm tính toán kết quả thực tế (Dùng để dạy cho AI học)
    // AI sẽ nhìn vào đây để biết trong quá khứ ai là người giỏi, ai là người yếu
    public function calculate_sample($sampleid, \core_analytics\analysable $analysable, $starttime = 0, $endtime = 0) {
        global $DB;

        // Logic demo: Lấy điểm trung bình của user trong khóa học
        // Nếu > 8.0 thì trả về 1 (Giỏi), ngược lại trả về 0 (Yếu)
        // (Đây là chỗ phức tạp nhất, tạm thời tôi để khung sườn)
        return 0; 
    }

    // 5. Hành động đề xuất (Actions) khi AI đưa ra dự đoán
    public function get_actions($prediction, $actioncontext, $isreport = false) {
        $predictiondata = $prediction->get_prediction_data();
        $score = $predictiondata->prediction; // 0 hoặc 1
        
        // Lấy Course ID từ dữ liệu dự đoán
        $analysable = $prediction->get_analysable();
        $courseid = $analysable->get_course()->id;

        // Gọi Helper của sếp để tìm bài học thật
        $remedial_cmid = \local_learning_analytics\analytics_helper::get_remedial_activity($courseid);
        $challenge_cmid = \local_learning_analytics\analytics_helper::get_challenge_activity($courseid);

        $actions = [];

        // 1. Trường hợp Yếu (0) -> Đề xuất ôn tập
        if ($score == 0 && $remedial_cmid) {
            $url = new \moodle_url('/mod/page/view.php', ['id' => $remedial_cmid]); // Hoặc view.php chung
            $icon = new \pix_icon('i/grades', 'Ôn tập');
            
            $actions[] = new \core_analytics\prediction_action(
                'remedial', 
                $prediction,
                $url, 
                $icon, 
                '⚠️ Cần xem bài ôn tập ngay'
            );
        } 
        // 2. Trường hợp Giỏi (1) -> Đề xuất nâng cao
        else if ($score == 1 && $challenge_cmid) {
            $url = new \moodle_url('/mod/assign/view.php', ['id' => $challenge_cmid]);
            $icon = new \pix_icon('i/star', 'Thử thách');

            $actions[] = new \core_analytics\prediction_action(
                'advanced', 
                $prediction,
                $url, 
                $icon, 
                '🌟 Làm bài tập nâng cao'
            );
        }

        return $actions;
    }
}