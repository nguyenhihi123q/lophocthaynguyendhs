<?php
// Tệp này thuộc về hệ thống Moodle - http://moodle.org/
//
// API Connector cho Machine Learning - Kết nối Khảo sát đầu vào với Recommender API (API Gợi ý)

defined('MOODLE_INTERNAL') || die();

/**
 * Cấu hình cho ML Recommender API
 */
class local_entry_survey_ml_config
{
    /** @var string URL gốc của API */
    public static $api_url = 'http://localhost:8001';

    /** @var int Thời gian chờ kết nối (giây) */
    public static $timeout = 10;

    /** @var bool Kích hoạt tính năng gợi ý bằng Machine Learning */
    public static $enabled = true;
}

/**
 * ML API Client dùng để lấy danh sách đề xuất khóa học
 */
class local_entry_survey_ml_client
{

    /** @var string URL gốc của API */
    private $api_url;

    /** @var int Thời gian chờ */
    private $timeout;

    /**
     * Hàm khởi tạo (Constructor)
     */
    public function __construct()
    {
        $this->api_url = local_entry_survey_ml_config::$api_url;
        $this->timeout = local_entry_survey_ml_config::$timeout;
    }

    /**
     * Kiểm tra xem ML API có đang hoạt động (sẵn sàng) không
     * 
     * @return bool Trả về True nếu API khỏe (healthy)
     */
    public function is_available()
    {
        try {
            $response = $this->make_request('GET', '/api/health');
            return isset($response['status']) && $response['status'] === 'healthy';
        } catch (Exception $e) {
            debugging('Kiểm tra sức khỏe ML API thất bại: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Lấy danh sách khóa học đề xuất từ ML API
     * 
     * @param object $responses Đối tượng chứa các câu trả lời khảo sát
     * @return array|false Mảng chứa các đề xuất hoặc false nếu thất bại
     */
    public function get_recommendations($responses)
    {
        if (!local_entry_survey_ml_config::$enabled) {
            return false;
        }

        // Chuẩn bị cục dữ liệu (payload) để gửi đi
        $payload = array(
            'grade_level' => (int) $responses->grade_level,
            'learning_goal' => $responses->learning_goal,
            'time_budget' => (int) $responses->time_budget,
            'dominant_subject' => $responses->dominant_subject,
            'problem_solving' => $responses->problem_solving,
            'tech_literacy' => (int) $responses->tech_literacy,
            'memory_type' => $responses->memory_type,
            'career_interest' => $responses->career_interest,
            'hobby_cluster' => $responses->hobby_cluster,
            'learning_style' => $responses->learning_style,
            'user_id' => (int) $responses->userid
        );

        try {
            $response = $this->make_request('POST', '/api/recommend', $payload);

            if (isset($response['success']) && $response['success'] === true) {
                return $response;
            }

            debugging('ML API trả về lỗi: ' . json_encode($response), DEBUG_DEVELOPER);
            return false;

        } catch (Exception $e) {
            debugging('Gửi request đến ML API thất bại: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Thực hiện gửi HTTP request đến ML API
     * 
     * @param string $method Phương thức HTTP (GET, POST)
     * @param string $endpoint Đường dẫn API (endpoint)
     * @param array $data Dữ liệu request dành cho phương thức POST
     * @return array Dữ liệu phản hồi từ API
     */
    private function make_request($method, $endpoint, $data = null)
    {
        $url = $this->api_url . $endpoint;

        $options = array(
            'http' => array(
                'method' => $method,
                'timeout' => $this->timeout,
                'header' => array(
                    'Content-Type: application/json',
                    'Accept: application/json'
                ),
                'ignore_errors' => true
            )
        );

        if ($method === 'POST' && $data !== null) {
            $options['http']['content'] = json_encode($data);
        }

        $context = stream_context_create($options);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            throw new Exception('Không thể kết nối đến ML API tại ' . $url);
        }

        $decoded = json_decode($response, true);

        if ($decoded === null) {
            throw new Exception('Phản hồi JSON không hợp lệ từ ML API');
        }

        return $decoded;
    }

    /**
     * Chuyển đổi phản hồi từ ML API sang định dạng tương thích với hàm lấy gợi ý hiện có
     * 
     * @param array $ml_response Dữ liệu phản hồi từ ML API
     * @return array Điểm số theo định dạng mã code hiện tại yêu cầu
     */
    public function convert_to_scores($ml_response)
    {
        $scores = array();

        if (isset($ml_response['recommendations'])) {
            foreach ($ml_response['recommendations'] as $rec) {
                $scores[$rec['course_code']] = $rec['score'];
            }
        }

        // Sắp xếp điểm số theo thứ tự giảm dần
        arsort($scores);

        return $scores;
    }
}


/**
 * Lấy toàn bộ phản hồi từ ML bao gồm cả hồ sơ học tập (profile)
 * 
 * @param object $responses Đối tượng chứa câu trả lời khảo sát
 * @return array|false Toàn bộ phản hồi từ ML hoặc false
 */
function local_entry_survey_get_ml_full_response($responses)
{
    $client = new local_entry_survey_ml_client();

    if (!$client->is_available()) {
        return false;
    }

    return $client->get_recommendations($responses);
}
