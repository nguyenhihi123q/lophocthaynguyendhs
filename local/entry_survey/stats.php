<?php
// This file is part of Moodle - http://moodle.org/
//
// Entry Survey - Statistics Page

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/lib.php');

// Admin authentication
admin_externalpage_setup('local_entry_survey_report');

$PAGE->set_url(new moodle_url('/local/entry_survey/stats.php'));
$PAGE->set_title(get_string('stats_title', 'local_entry_survey'));
$PAGE->set_heading(get_string('stats_title', 'local_entry_survey'));
$PAGE->requires->css('/local/entry_survey/styles/report.css');

// Get statistics
$totalResponses = $DB->count_records('local_entry_survey_responses', array('completed' => 1));

// Grade level distribution
$gradeStats = $DB->get_records_sql("
    SELECT grade_level, COUNT(*) as count 
    FROM {local_entry_survey_responses} 
    WHERE completed = 1 
    GROUP BY grade_level
");

// Learning goal distribution
$goalStats = $DB->get_records_sql("
    SELECT learning_goal, COUNT(*) as count 
    FROM {local_entry_survey_responses} 
    WHERE completed = 1 
    GROUP BY learning_goal
");

// Subject group distribution
$subjectStats = $DB->get_records_sql("
    SELECT dominant_subject, COUNT(*) as count 
    FROM {local_entry_survey_responses} 
    WHERE completed = 1 
    GROUP BY dominant_subject
");

// Career interest distribution
$careerStats = $DB->get_records_sql("
    SELECT career_interest, COUNT(*) as count 
    FROM {local_entry_survey_responses} 
    WHERE completed = 1 
    GROUP BY career_interest
");

// Tech literacy distribution
$techStats = $DB->get_records_sql("
    SELECT tech_literacy, COUNT(*) as count 
    FROM {local_entry_survey_responses} 
    WHERE completed = 1 
    GROUP BY tech_literacy
");

// Learning style distribution
$styleStats = $DB->get_records_sql("
    SELECT learning_style, COUNT(*) as count 
    FROM {local_entry_survey_responses} 
    WHERE completed = 1 
    GROUP BY learning_style
");

// Labels
$gradeLabels = array(1 => 'THCS', 2 => 'Lớp 10', 3 => 'Lớp 11', 4 => 'Lớp 12');
$goalLabels = array('fill_gap' => 'Lấy lại gốc', 'high_grade' => 'Điểm cao', 'exam_prep' => 'Luyện thi', 'skill_dev' => 'Kỹ năng mới');
$subjectLabels = array('math_physics' => 'Toán-Lý', 'chem_bio' => 'Hóa-Sinh', 'lit_lang' => 'Văn-Anh', 'history_geo' => 'Sử-Địa');
$careerLabels = array('tech' => 'Khối A', 'science' => 'Khối B', 'arts' => 'Khối C', 'business' => 'Khối D');
$techLabels = array(1 => 'Cơ bản', 2 => 'Trung bình', 3 => 'Nâng cao');
$styleLabels = array('visual' => 'Video', 'practice' => 'Thực hành', 'reading' => 'Đọc tài liệu');

echo $OUTPUT->header();
?>

<div class="survey-report-container">
    <div class="report-header">
        <div class="header-info">
            <h2>📈
                <?php echo get_string('stats_title', 'local_entry_survey'); ?>
            </h2>
            <p>Tổng số phản hồi: <strong>
                    <?php echo $totalResponses; ?>
                </strong></p>
        </div>
        <div class="header-actions">
            <a href="<?php echo new moodle_url('/local/entry_survey/report.php'); ?>" class="btn btn-primary">
                <i class="fa fa-table"></i> Xem chi tiết
            </a>
        </div>
    </div>

    <?php if ($totalResponses == 0): ?>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> Chưa có dữ liệu thống kê.
        </div>
    <?php else: ?>

        <div class="stats-grid">
            <!-- Grade Distribution -->
            <div class="stat-card">
                <h3>🎓 Phân bố theo Cấp lớp</h3>
                <div class="stat-bars">
                    <?php foreach ($gradeStats as $stat):
                        $percent = round(($stat->count / $totalResponses) * 100);
                        ?>
                        <div class="stat-bar-item">
                            <span class="label">
                                <?php echo $gradeLabels[$stat->grade_level] ?? $stat->grade_level; ?>
                            </span>
                            <div class="bar-container">
                                <div class="bar"
                                    style="width: <?php echo $percent; ?>%; background: linear-gradient(90deg, #5B9BD5, #3D7AB3);">
                                </div>
                            </div>
                            <span class="value">
                                <?php echo $stat->count; ?> (
                                <?php echo $percent; ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Subject Distribution -->
            <div class="stat-card">
                <h3>📚 Phân bố theo Nhóm môn</h3>
                <div class="stat-bars">
                    <?php
                    $colors = array('math_physics' => '#5B9BD5', 'chem_bio' => '#45B7AF', 'lit_lang' => '#F7B733', 'history_geo' => '#9B59B6');
                    foreach ($subjectStats as $stat):
                        $percent = round(($stat->count / $totalResponses) * 100);
                        $color = $colors[$stat->dominant_subject] ?? '#666';
                        ?>
                        <div class="stat-bar-item">
                            <span class="label">
                                <?php echo $subjectLabels[$stat->dominant_subject] ?? $stat->dominant_subject; ?>
                            </span>
                            <div class="bar-container">
                                <div class="bar" style="width: <?php echo $percent; ?>%; background: <?php echo $color; ?>;">
                                </div>
                            </div>
                            <span class="value">
                                <?php echo $stat->count; ?> (
                                <?php echo $percent; ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Career Distribution -->
            <div class="stat-card">
                <h3>💼 Phân bố theo Định hướng nghề nghiệp</h3>
                <div class="stat-bars">
                    <?php
                    $careerColors = array('tech' => '#3498DB', 'science' => '#27AE60', 'arts' => '#E74C3C', 'business' => '#F39C12');
                    foreach ($careerStats as $stat):
                        $percent = round(($stat->count / $totalResponses) * 100);
                        $color = $careerColors[$stat->career_interest] ?? '#666';
                        ?>
                        <div class="stat-bar-item">
                            <span class="label">
                                <?php echo $careerLabels[$stat->career_interest] ?? $stat->career_interest; ?>
                            </span>
                            <div class="bar-container">
                                <div class="bar" style="width: <?php echo $percent; ?>%; background: <?php echo $color; ?>;">
                                </div>
                            </div>
                            <span class="value">
                                <?php echo $stat->count; ?> (
                                <?php echo $percent; ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Goal Distribution -->
            <div class="stat-card">
                <h3>🎯 Phân bố theo Mục tiêu học tập</h3>
                <div class="stat-bars">
                    <?php foreach ($goalStats as $stat):
                        $percent = round(($stat->count / $totalResponses) * 100);
                        ?>
                        <div class="stat-bar-item">
                            <span class="label">
                                <?php echo $goalLabels[$stat->learning_goal] ?? $stat->learning_goal; ?>
                            </span>
                            <div class="bar-container">
                                <div class="bar"
                                    style="width: <?php echo $percent; ?>%; background: linear-gradient(90deg, #4ECDC4, #45B7AF);">
                                </div>
                            </div>
                            <span class="value">
                                <?php echo $stat->count; ?> (
                                <?php echo $percent; ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tech Literacy -->
            <div class="stat-card">
                <h3>💻 Trình độ Công nghệ</h3>
                <div class="stat-bars">
                    <?php
                    $techColors = array(1 => '#95A5A6', 2 => '#3498DB', 3 => '#2ECC71');
                    foreach ($techStats as $stat):
                        $percent = round(($stat->count / $totalResponses) * 100);
                        $color = $techColors[$stat->tech_literacy] ?? '#666';
                        ?>
                        <div class="stat-bar-item">
                            <span class="label">
                                <?php echo $techLabels[$stat->tech_literacy] ?? $stat->tech_literacy; ?>
                            </span>
                            <div class="bar-container">
                                <div class="bar" style="width: <?php echo $percent; ?>%; background: <?php echo $color; ?>;">
                                </div>
                            </div>
                            <span class="value">
                                <?php echo $stat->count; ?> (
                                <?php echo $percent; ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Learning Style -->
            <div class="stat-card">
                <h3>📖 Phong cách Học tập</h3>
                <div class="stat-bars">
                    <?php foreach ($styleStats as $stat):
                        $percent = round(($stat->count / $totalResponses) * 100);
                        ?>
                        <div class="stat-bar-item">
                            <span class="label">
                                <?php echo $styleLabels[$stat->learning_style] ?? $stat->learning_style; ?>
                            </span>
                            <div class="bar-container">
                                <div class="bar"
                                    style="width: <?php echo $percent; ?>%; background: linear-gradient(90deg, #F7B733, #E8A400);">
                                </div>
                            </div>
                            <span class="value">
                                <?php echo $stat->count; ?> (
                                <?php echo $percent; ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>

<?php
echo $OUTPUT->footer();
