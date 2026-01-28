<?php
// This file is part of Moodle - http://moodle.org/
//
// Entry Survey - Completion Page with Recommendations

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

require_login();

$PAGE->set_url(new moodle_url('/local/entry_survey/complete.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('thankyou', 'local_entry_survey'));
$PAGE->set_heading(get_string('thankyou', 'local_entry_survey'));
$PAGE->requires->css('/local/entry_survey/styles/survey.css');

// Get user's survey responses
$responses = local_entry_survey_get_responses($USER->id);

if (!$responses || $responses->completed != 1) {
    redirect(new moodle_url('/local/entry_survey/survey.php'));
}

// Get recommendations
$recommendations = local_entry_survey_get_recommendations($responses);

// Get course details
$courses = array();
foreach (array_keys($recommendations) as $shortname) {
    $course = $DB->get_record('course', array('shortname' => $shortname));
    if ($course) {
        $courses[$shortname] = $course;
    }
}

// Map shortnames to Vietnamese names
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
        <h2>📊 Hồ sơ học tập của bạn</h2>
        <div class="profile-grid">
            <div class="profile-item">
                <span class="profile-label">Cấp độ</span>
                <span class="profile-value">
                    <?php
                    $grades = array(1 => 'THCS', 2 => 'Lớp 10', 3 => 'Lớp 11', 4 => 'Lớp 12');
                    echo $grades[$responses->grade_level] ?? 'N/A';
                    ?>
                </span>
            </div>
            <div class="profile-item">
                <span class="profile-label">Thời gian học</span>
                <span class="profile-value">
                    <?php
                    $times = array(1 => '< 2 giờ/tuần', 2 => '3-5 giờ/tuần', 3 => '> 5 giờ/tuần');
                    echo $times[$responses->time_budget] ?? 'N/A';
                    ?>
                </span>
            </div>
            <div class="profile-item">
                <span class="profile-label">Phong cách học</span>
                <span class="profile-value">
                    <?php
                    $styles = array('visual' => 'Video', 'practice' => 'Thực hành', 'reading' => 'Đọc tài liệu');
                    echo $styles[$responses->learning_style] ?? 'N/A';
                    ?>
                </span>
            </div>
            <div class="profile-item">
                <span class="profile-label">Định hướng</span>
                <span class="profile-value">
                    <?php
                    $careers = array('tech' => 'Khối A', 'science' => 'Khối B', 'arts' => 'Khối C', 'business' => 'Khối D');
                    echo $careers[$responses->career_interest] ?? 'N/A';
                    ?>
                </span>
            </div>
        </div>
    </div>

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
                    <?php if ($course): ?>
                        <a href="<?php echo new moodle_url('/course/view.php', array('id' => $course->id)); ?>"
                            class="btn-enroll">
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

    <div class="action-buttons">
        <a href="<?php echo new moodle_url('/my/courses.php'); ?>" class="btn btn-primary">
            <i class="fa fa-book"></i> Xem tất cả khóa học
        </a>
        <a href="<?php echo new moodle_url('/my/'); ?>" class="btn btn-secondary">
            <i class="fa fa-home"></i> Về trang chủ
        </a>
    </div>
</div>

<style>
    .completion-header {
        text-align: center;
        padding: 2.5rem 2rem;
        background: linear-gradient(135deg, #45B7AF 0%, #3AA099 100%);
        border-radius: 1.5rem;
        margin-bottom: 2rem;
        color: #fff;
    }

    .completion-header .success-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
    }

    .completion-header h1 {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 0.75rem;
    }

    .completion-header p {
        font-size: 1rem;
        opacity: 0.95;
    }

    .profile-summary {
        background: #fff;
        border-radius: 1rem;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 4px 20px rgba(91, 155, 213, 0.1);
    }

    .profile-summary h2 {
        font-size: 1.25rem;
        font-weight: 700;
        color: #2D3748;
        margin-bottom: 1.25rem;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
    }

    .profile-item {
        text-align: center;
        padding: 1rem;
        background: #F5F8FC;
        border-radius: 0.75rem;
    }

    .profile-item .profile-label {
        display: block;
        font-size: 0.8rem;
        color: #718096;
        margin-bottom: 0.5rem;
    }

    .profile-item .profile-value {
        display: block;
        font-size: 1rem;
        font-weight: 600;
        color: #5B9BD5;
    }

    .recommendations-section {
        margin-bottom: 2rem;
    }

    .recommendations-section h2 {
        font-size: 1.25rem;
        font-weight: 700;
        color: #2D3748;
        margin-bottom: 0.5rem;
    }

    .recommendations-section .section-desc {
        font-size: 0.95rem;
        color: #718096;
        margin-bottom: 1.5rem;
    }

    .course-recommendations {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .recommendation-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.25rem 1.5rem;
        background: #fff;
        border-radius: 1rem;
        box-shadow: 0 4px 20px rgba(91, 155, 213, 0.1);
        border-left: 4px solid var(--card-color);
        transition: all 0.3s ease;
    }

    .recommendation-card:hover {
        transform: translateX(4px);
        box-shadow: 0 8px 30px rgba(91, 155, 213, 0.15);
    }

    .recommendation-card .rank-badge {
        width: 32px;
        height: 32px;
        background: var(--card-color);
        color: #fff;
        font-weight: 700;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .recommendation-card .course-icon {
        font-size: 2rem;
        flex-shrink: 0;
    }

    .recommendation-card .course-info {
        flex: 1;
    }

    .recommendation-card .course-info h3 {
        font-size: 1.1rem;
        font-weight: 600;
        color: #2D3748;
        margin: 0 0 0.5rem;
    }

    .recommendation-card .match-bar {
        height: 8px;
        background: #E8EEF5;
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: 0.25rem;
    }

    .recommendation-card .match-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--card-color), #4ECDC4);
        border-radius: 4px;
    }

    .recommendation-card .match-text {
        font-size: 0.85rem;
        color: #718096;
    }

    .recommendation-card .btn-enroll {
        padding: 0.5rem 1rem;
        background: var(--card-color);
        color: #fff;
        font-size: 0.9rem;
        font-weight: 500;
        border-radius: 0.5rem;
        text-decoration: none;
        transition: all 0.3s ease;
        flex-shrink: 0;
    }

    .recommendation-card .btn-enroll:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }

    .action-buttons {
        display: flex;
        justify-content: center;
        gap: 1rem;
        padding-top: 1rem;
    }

    .action-buttons .btn {
        padding: 0.75rem 1.5rem;
        font-size: 1rem;
        font-weight: 600;
        border-radius: 0.75rem;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .action-buttons .btn-primary {
        background: linear-gradient(135deg, #5B9BD5 0%, #3D7AB3 100%);
        color: #fff;
    }

    .action-buttons .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(91, 155, 213, 0.4);
    }

    .action-buttons .btn-secondary {
        background: #F5F8FC;
        color: #718096;
        border: 1px solid #E8EEF5;
    }

    .action-buttons .btn-secondary:hover {
        background: #DDE7F4;
        color: #5B9BD5;
    }

    @media (max-width: 768px) {
        .profile-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .recommendation-card {
            flex-wrap: wrap;
        }

        .recommendation-card .btn-enroll {
            width: 100%;
            text-align: center;
            margin-top: 0.5rem;
        }

        .action-buttons {
            flex-direction: column;
        }

        .action-buttons .btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<?php
echo $OUTPUT->footer();
