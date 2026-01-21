<?php
namespace local_learning_analytics\analytics\target;

class next_activity_recommendation extends \core_analytics\local\target\discrete {
    // Xác định đối tượng phân tích là học sinh trong khóa học
    public function is_valid_analyser(\core_analytics\local\analyser\base $analyser) {
        return ($analyser instanceof \core_analytics\local\analyser\student_enrolments);
    }

    // Thuật toán đề xuất Actions dựa trên kết quả dự báo
    public function get_actions($prediction, $actioncontext) {
        $sampleid = $prediction->get_prediction_data()->sampleid;
        $score = $prediction->get_prediction_data()->prediction; // Kết quả từ thuật toán

        if ($score == 0) { // Trường hợp: Điểm thấp/Cần bổ trợ
            return [new \core_analytics\prediction_action('remedial', $url, $icon, 'Xem bài ôn tập C++')];
        } else { // Trường hợp: Học nhanh/Xuất sắc
            return [new \core_analytics\prediction_action('advanced', $url, $icon, 'Thử thách C++ nâng cao')];
        }
    }
}