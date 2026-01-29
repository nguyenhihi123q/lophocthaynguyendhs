<?php
// This file is part of Moodle - http://moodle.org/
//
// Entry Survey - Admin Report Page

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/lib.php');

// Admin authentication
admin_externalpage_setup('local_entry_survey_report');

// Get filter parameters
$page = optional_param('page', 0, PARAM_INT);
$perpage = optional_param('perpage', 25, PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);

// Page setup
$PAGE->set_url(new moodle_url('/local/entry_survey/report.php'));
$PAGE->set_title(get_string('report_title', 'local_entry_survey'));
$PAGE->set_heading(get_string('report_title', 'local_entry_survey'));
$PAGE->requires->css('/local/entry_survey/styles/report.css');

// Handle Reset Action
if ($action === 'reset' && confirm_sesskey()) {
    $DB->delete_records('local_entry_survey_responses');
    redirect(new moodle_url('/local/entry_survey/report.php'), 'Đã xóa toàn bộ dữ liệu khảo sát thành công!', null, \core\output\notification::NOTIFY_SUCCESS);
}

// Get total count
$totalcount = $DB->count_records('local_entry_survey_responses', array('completed' => 1));

// Get responses with user info
$sql = "SELECT s.*, u.username, u.firstname, u.lastname, u.email
        FROM {local_entry_survey_responses} s
        JOIN {user} u ON s.userid = u.id
        WHERE s.completed = 1
        ORDER BY s.timecreated DESC";
$responses = $DB->get_records_sql($sql, array(), $page * $perpage, $perpage);

// Handle CSV download
if ($download === 'csv') {
    $allresponses = $DB->get_records_sql($sql);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="survey_responses_' . date('Y-m-d') . '.csv"');

    $output = fopen('php://output', 'w');

    // UTF-8 BOM for Excel
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // Header row
    fputcsv($output, array(
        'ID',
        'Username',
        'Họ tên',
        'Email',
        'Cấp lớp',
        'Mục tiêu',
        'Thời gian học',
        'Nhóm môn',
        'Giải quyết vấn đề',
        'Công nghệ',
        'Loại trí nhớ',
        'Nghề nghiệp',
        'Sở thích',
        'Phong cách học',
        'Ngày hoàn thành'
    ));

    foreach ($allresponses as $r) {
        fputcsv($output, array(
            $r->id,
            $r->username,
            $r->firstname . ' ' . $r->lastname,
            $r->email,
            $r->grade_level,
            $r->learning_goal,
            $r->time_budget,
            $r->dominant_subject,
            $r->problem_solving,
            $r->tech_literacy,
            $r->memory_type,
            $r->career_interest,
            $r->hobby_cluster,
            $r->learning_style,
            date('d/m/Y H:i', $r->timecreated)
        ));
    }

    fclose($output);
    exit;
}

// Mapping arrays for display
$gradeLabels = array(
    1 => 'THCS (Lớp 6-9)',
    2 => 'Lớp 10',
    3 => 'Lớp 11',
    4 => 'Lớp 12'
);

$goalLabels = array(
    'fill_gap' => 'Lấy lại gốc',
    'high_grade' => 'Điểm cao',
    'exam_prep' => 'Luyện thi',
    'skill_dev' => 'Kỹ năng mới'
);

$timeLabels = array(
    1 => '< 2 giờ',
    2 => '3-5 giờ',
    3 => '> 5 giờ'
);

$subjectLabels = array(
    'math_physics' => 'Toán - Lý',
    'chem_bio' => 'Hóa - Sinh',
    'lit_lang' => 'Văn - Anh',
    'history_geo' => 'Sử - Địa'
);

$solvingLabels = array(
    'use_formula' => 'Công thức',
    'self_explore' => 'Tự khám phá',
    'ask_others' => 'Hỏi người khác'
);

$techLabels = array(
    1 => 'Cơ bản',
    2 => 'Trung bình',
    3 => 'Nâng cao'
);

$memoryLabels = array(
    'logic' => 'Logic - Số',
    'events' => 'Sự kiện',
    'language' => 'Ngôn ngữ'
);

$careerLabels = array(
    'tech' => 'Khối A - Kỹ thuật',
    'science' => 'Khối B - Khoa học',
    'arts' => 'Khối C - Xã hội',
    'business' => 'Khối D - Kinh tế'
);

$hobbyLabels = array(
    'gaming' => 'Game/Giải đố',
    'reading' => 'Đọc/Viết',
    'discovery' => 'Khám phá'
);

$styleLabels = array(
    'visual' => 'Video',
    'practice' => 'Thực hành',
    'reading' => 'Đọc tài liệu'
);

echo $OUTPUT->header();
?>

<div class="survey-report-container">
    <div class="report-header">
        <div class="header-info">
            <h2>📊
                <?php echo get_string('report_title', 'local_entry_survey'); ?>
            </h2>
            <p>Tổng số phản hồi: <strong>
                    <?php echo $totalcount; ?>
                </strong></p>
        </div>
        <div class="header-actions">
            <!-- Reset Button -->
            <a href="<?php echo new moodle_url('/local/entry_survey/report.php', array('action' => 'reset', 'sesskey' => sesskey())); ?>"
                class="btn btn-danger"
                onclick="return confirm('CẢNH BÁO: Hành động này sẽ xóa vĩnh viễn tất cả dữ liệu khảo sát của học sinh.\n\nBạn có chắc chắn muốn tiếp tục không?');">
                <i class="fa fa-trash"></i> Xóa tất cả
            </a>

            <a href="<?php echo new moodle_url('/local/entry_survey/report.php', array('download' => 'csv')); ?>"
                class="btn btn-success">
                <i class="fa fa-download"></i> Xuất CSV
            </a>
            <a href="<?php echo new moodle_url('/local/entry_survey/stats.php'); ?>" class="btn btn-primary">
                <i class="fa fa-bar-chart"></i> Thống kê
            </a>
        </div>
    </div>

    <?php if (empty($responses)): ?>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> Chưa có phản hồi nào được ghi nhận.
        </div>
    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-striped table-hover survey-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Học sinh</th>
                        <th>Cấp lớp</th>
                        <th>Mục tiêu</th>
                        <th>Thời gian</th>
                        <th>Nhóm môn</th>
                        <th>Giải quyết VĐ</th>
                        <th>Tech</th>
                        <th>Trí nhớ</th>
                        <th>Nghề nghiệp</th>
                        <th>Sở thích</th>
                        <th>Học tập</th>
                        <th>Ngày</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $counter = $page * $perpage;
                    foreach ($responses as $r):
                        $counter++;
                        ?>
                        <tr>
                            <td>
                                <?php echo $counter; ?>
                            </td>
                            <td>
                                <a href="<?php echo new moodle_url('/user/profile.php', array('id' => $r->userid)); ?>">
                                    <?php echo fullname($r); ?>
                                </a>
                                <br><small class="text-muted">
                                    <?php echo $r->username; ?>
                                </small>
                            </td>
                            <td><span class="badge badge-grade">
                                    <?php echo $gradeLabels[$r->grade_level] ?? $r->grade_level; ?>
                                </span></td>
                            <td><span class="badge badge-goal">
                                    <?php echo $goalLabels[$r->learning_goal] ?? $r->learning_goal; ?>
                                </span></td>
                            <td>
                                <?php echo $timeLabels[$r->time_budget] ?? $r->time_budget; ?>
                            </td>
                            <td><span class="badge badge-subject">
                                    <?php echo $subjectLabels[$r->dominant_subject] ?? $r->dominant_subject; ?>
                                </span></td>
                            <td>
                                <?php echo $solvingLabels[$r->problem_solving] ?? $r->problem_solving; ?>
                            </td>
                            <td>
                                <span class="tech-level tech-<?php echo $r->tech_literacy; ?>">
                                    <?php echo $techLabels[$r->tech_literacy] ?? $r->tech_literacy; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $memoryLabels[$r->memory_type] ?? $r->memory_type; ?>
                            </td>
                            <td><span class="badge badge-career">
                                    <?php echo $careerLabels[$r->career_interest] ?? $r->career_interest; ?>
                                </span></td>
                            <td>
                                <?php echo $hobbyLabels[$r->hobby_cluster] ?? $r->hobby_cluster; ?>
                            </td>
                            <td>
                                <?php echo $styleLabels[$r->learning_style] ?? $r->learning_style; ?>
                            </td>
                            <td><small>
                                    <?php echo date('d/m/Y', $r->timecreated); ?>
                                </small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
        // Pagination
        echo $OUTPUT->paging_bar($totalcount, $page, $perpage, $PAGE->url);
        ?>

    <?php endif; ?>
</div>

<?php
echo $OUTPUT->footer();
