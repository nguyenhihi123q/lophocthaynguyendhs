<?php
// This file is part of Moodle - http://moodle.org/
//
// Entry Survey - Completion Page with Recommendations

// Nạp các cấu hình và thư viện cần thiết của Moodle
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/classes/ml_client.php');

// Bắt buộc người dùng phải đăng nhập mới được xem trang này
require_login();

// Thiết lập các thông số cho trang Moodle (Layout, Tiêu đề, CSS)
$PAGE->set_url(new moodle_url('/local/entry_survey/complete.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('thankyou', 'local_entry_survey'));
$PAGE->set_heading(get_string('thankyou', 'local_entry_survey'));
$PAGE->requires->css('/local/entry_survey/styles/survey.css');

// Lấy dữ liệu câu trả lời khảo sát của học sinh hiện tại từ Database
$responses = local_entry_survey_get_responses($USER->id);

// Nếu chưa làm khảo sát hoặc chưa hoàn thành thì đá về trang survey.php
if (!$responses || $responses->completed != 1) {
    redirect(new moodle_url('/local/entry_survey/survey.php'));
}

// Use ML API only (no fallback)
// Khởi tạo các biến chứa kết quả từ AI
$ml_response = null;
$ml_profile = null;
$ml_error = false;
$recommendations = array();

// GỌI API PYTHON: Gửi khảo sát sang Python để lấy kết quả đề xuất
$ml_full_response = local_entry_survey_get_ml_full_response($responses);

if ($ml_full_response !== false && isset($ml_full_response['success']) && $ml_full_response['success']) {
    // Trường hợp THÀNH CÔNG: Lấy danh sách khóa học và hồ sơ tâm lý
    $ml_client = new local_entry_survey_ml_client();
    $recommendations = $ml_client->convert_to_scores($ml_full_response);
    $ml_profile = isset($ml_full_response['profile']) ? $ml_full_response['profile'] : null;
} else {
    // Trường hợp LỖI: API Python không phản hồi hoặc gặp sự cố
    $ml_error = true;
}

// Truy vấn thông tin chi tiết của các khóa học từ bảng mdl_course của Moodle
$courses = array();
foreach (array_keys($recommendations) as $shortname) {
    $course = $DB->get_record('course', array('shortname' => $shortname));
    if ($course) {
        $courses[$shortname] = $course;
    }
}

// Danh sách Metadata: Ánh xạ mã khóa học sang Tên tiếng Việt, Icon và Màu sắc tương ứng
$courseNames = array(
    'TINHOC' => array('name' => 'Tin Học', 'icon' => '💻', 'color' => '#5B9BD5'),
    'SINHHOC' => array('name' => 'Sinh Học', 'icon' => '🧬', 'color' => '#45B7AF'),
    'TOANHOC' => array('name' => 'Toán Học', 'icon' => '📐', 'color' => '#3D7AB3'),
    'VATLY' => array('name' => 'Vật Lý', 'icon' => '⚛️', 'color' => '#9B59B6'),
    'HOAHOC' => array('name' => 'Hóa Học', 'icon' => '🧪', 'color' => '#E74C3C'),
    'NGUVAN' => array('name' => 'Ngữ Văn', 'icon' => '📝', 'color' => '#F7B733'),
    'LICHSU' => array('name' => 'Lịch Sử', 'icon' => '📜', 'color' => '#8B4513'),
    'DIALY' => array('name' => 'Địa Lý', 'icon' => '🌍', 'color' => '#27AE60'),
    'TIENGANH' => array('name' => 'Tiếng Anh', 'icon' => '🇬🇧', 'color' => '#E91E63'),
    'PYTHON' => array('name' => 'Lập trình Python cơ bản', 'icon' => '🐍', 'color' => '#306998'),
    'CPP' => array('name' => 'Nắm vững C++ qua 108 bài học', 'icon' => '⚙️', 'color' => '#00599C'),
);

echo $OUTPUT->header();
?>

<div class="entry-survey-container">
    <div class="completion-header">
        <div class="success-icon">🎉</div>
        <h1>Cảm ơn bạn đã hoàn thành khảo sát!</h1>
        <p>Dựa trên câu trả lời của bạn, hệ thống đã phân tích và đề xuất các môn học phù hợp nhất.</p>
    </div>

    <div class="profile-summary">
        <?php if ($ml_error): ?>
            <!-- ML API Error Display -->
            <div class="error-message" style="text-align: center; padding: 40px 20px;">
                <div style="font-size: 4rem; margin-bottom: 20px;">⚠️</div>
                <h2 style="color: #E74C3C; margin-bottom: 15px;">Hệ thống AI đang bảo trì</h2>
                <p style="color: #64748B; margin-bottom: 25px;">
                    Không thể kết nối đến hệ thống AI đề xuất khóa học. Vui lòng thử lại sau ít phút.
                </p>
                <a href="<?php echo $PAGE->url; ?>" class="btn-enroll" style="display: inline-block;">
                    🔄 Thử lại
                </a>
            </div>
        <?php else: ?>
            <h2>🤖 Hồ sơ AI Phân tích</h2>

            <div class="profile-grid">
                <?php if ($ml_profile): ?>
                    <!-- AI Profile Display -->
                    <div class="profile-item">
                        <span class="profile-label">Kiểu học tập</span>
                        <span class="profile-value" style="color: #E91E63;">
                            <?php
                            $types = [
                                'analytical' => '🧠 Tư duy Logic',
                                'creative' => '🎨 Sáng tạo',
                                'practical' => '🔧 Thực hành',
                                'theoretical' => '📚 Lý thuyết'
                            ];
                            echo $types[$ml_profile['learning_type']] ?? $ml_profile['learning_type'];
                            ?>
                        </span>
                    </div>
                    <div class="profile-item">
                        <span class="profile-label">Thế mạnh</span>
                        <span class="profile-value" style="color: #27AE60;">
                            <?php echo $ml_profile['strength_area']; ?>
                        </span>
                    </div>
                    <div class="profile-item">
                        <span class="profile-label">Định hướng</span>
                        <span class="profile-value" style="color: #8E44AD;">
                            <?php echo $ml_profile['recommended_path']; ?>
                        </span>
                    </div>
                    <div class="profile-item">
                        <span class="profile-label">Mức độ tương thích Tech</span>
                        <span class="profile-value">
                            <?php
                            $tech = ['low' => '⭐ Cơ bản', 'medium' => '⭐⭐ Khá', 'high' => '⭐⭐⭐ Cao'];
                            echo $tech[$ml_profile['tech_affinity']] ?? 'Trung bình';
                            ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>


    <?php if (!$ml_error): ?>
        <div class="recommendations-section">
            <h2>🎯 Các môn học được đề xuất cho bạn</h2>
            <p class="section-desc">Xếp hạng từ cao đến thấp dựa trên độ phù hợp với profile của bạn</p>

            <div class="course-recommendations">
                <?php
                $rank = 1;
                foreach ($recommendations as $shortname => $score) {
                    if ($score <= 0 || $rank > 5)
                        continue; // Only show top 5 with positive scores
            
                    $info = $courseNames[$shortname] ?? array('name' => $shortname, 'icon' => '📚', 'color' => '#5B9BD5');
                    $course = $courses[$shortname] ?? null;
                    $matchPercent = min(100, round(($score / 140) * 100)); // Normalize to percentage
            
                    // Determine course URL
                    $courseUrl = null;
                    if ($course) {
                        $courseUrl = new moodle_url('/course/view.php', array('id' => $course->id));
                    } else {
                        // Fallback to search if course doesn't exist yet (e.g. Python/CPP)
                        $courseUrl = new moodle_url('/course/search.php', array('q' => $info['name']));
                    }
                    ?>
                    <div class="recommendation-card" style="--card-color: <?php echo $info['color']; ?>">
                        <div class="rank-badge">
                            <?php echo $rank; ?>
                        </div>
                        <div class="course-icon">
                            <?php echo $info['icon']; ?>
                        </div>
                        <div class="course-info">
                            <h3>
                                <?php echo $info['name']; ?>
                            </h3>
                            <div class="match-bar">
                                <div class="match-fill" style="width: <?php echo $matchPercent; ?>%"></div>
                            </div>
                            <span class="match-text">
                                <?php echo $matchPercent; ?>% phù hợp
                            </span>
                        </div>
                        <?php if ($courseUrl): ?>
                            <a href="<?php echo $courseUrl; ?>" class="btn-enroll" target="_blank">
                                Xem khóa học
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php
                    $rank++;
                }
                ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="action-buttons">
        <a href="<?php echo new moodle_url('/my/courses.php'); ?>" class="btn btn-primary">
            <i class="fa fa-book"></i> Xem tất cả khóa học
        </a>
        <a href="<?php echo new moodle_url('/my/'); ?>" class="btn btn-secondary">
            <i class="fa fa-home"></i> Về trang chủ
        </a>
    </div>
</div>

<?php
echo $OUTPUT->footer();

