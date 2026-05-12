<?php
// Tệp này thuộc về hệ thống Moodle - http://moodle.org/
//
// Khảo sát đầu vào - Trang Khảo sát chính
// ==========================================
// PHẦN 1: KHỞI TẠO VÀ CẤU HÌNH TRANG
// Lấy các thư viện cần thiết của Moodle và thư viện nội bộ (lib.php)
// Thiết lập URL, Context và Tiêu đề cho trang
// ==========================================

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/formslib.php');
require_once(__DIR__ . '/lib.php');

require_login();

$PAGE->set_url(new moodle_url('/local/entry_survey/survey.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('surveypagetitle', 'local_entry_survey'));
$PAGE->set_heading(get_string('surveypagetitle', 'local_entry_survey'));

// Add custom CSS
$PAGE->requires->css('/local/entry_survey/styles/survey.css');

// ==========================================
// PHẦN 2: KIỂM TRA TRẠNG THÁI HOÀN THÀNH
// Nếu người dùng đã làm khảo sát rồi, lập tức chuyển hướng sang trang kết quả (complete.php)
// Ngăn người dùng làm lại khảo sát nhiều lần
// ==========================================
$responses = local_entry_survey_get_responses($USER->id);
if ($responses && $responses->completed == 1) {
    redirect(new moodle_url('/local/entry_survey/complete.php'));
}

// ==========================================
// PHẦN 3: XỬ LÝ DỮ LIỆU KHI SUBMIT FORM
// Bắt luồng POST khi người dùng ấn nút "Hoàn thành khảo sát"
// Trích xuất 10 trường dữ liệu và lưu vào Database thông qua hàm local_entry_survey_save_responses
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    $data = new stdClass();
    $data->grade_level = required_param('grade_level', PARAM_INT);
    $data->learning_goal = required_param('learning_goal', PARAM_ALPHANUMEXT);
    $data->time_budget = required_param('time_budget', PARAM_INT);
    $data->dominant_subject = required_param('dominant_subject', PARAM_ALPHANUMEXT);
    $data->problem_solving = required_param('problem_solving', PARAM_ALPHANUMEXT);
    $data->tech_literacy = required_param('tech_literacy', PARAM_INT);
    $data->memory_type = required_param('memory_type', PARAM_ALPHANUMEXT);
    $data->career_interest = required_param('career_interest', PARAM_ALPHANUMEXT);
    $data->hobby_cluster = required_param('hobby_cluster', PARAM_ALPHANUMEXT);
    $data->learning_style = required_param('learning_style', PARAM_ALPHANUMEXT);

    if (local_entry_survey_save_responses($USER->id, $data)) {
        redirect(
            new moodle_url('/local/entry_survey/complete.php'),
            get_string('thankyou', 'local_entry_survey'),
            2
        );
    }
}

echo $OUTPUT->header();
?>

<div class="entry-survey-container">
    <div class="survey-header">
        <div class="survey-icon">📋</div>
        <h1>
            <?php echo get_string('surveypagetitle', 'local_entry_survey'); ?>
        </h1>
        <p class="survey-intro">
            <?php echo get_string('surveyintro', 'local_entry_survey'); ?>
        </p>
        <!-- <p class="survey-time"><i class="fa fa-clock-o"></i>
            <?php echo get_string('surveytime', 'local_entry_survey'); ?>
        </p> -->
    </div>

    <div class="survey-progress">
        <div class="progress-bar">
            <div class="progress-fill" id="progressFill" style="width: 0%"></div>
        </div>
        <span class="progress-text"><span id="currentPart">1</span>/3
            <?php echo get_string('progress', 'local_entry_survey'); ?>
        </span>
    </div>

    <!-- ==========================================
         PHẦN 4: GIAO DIỆN FORM KHẢO SÁT (HTML)
         Bao gồm 3 phần (Part 1, 2, 3) với 10 câu hỏi tương ứng với 10 trường dữ liệu.
         ========================================== -->
    <form method="post" action="" id="surveyForm">
        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">

        <!-- PHẦN 1: Thông tin cơ bản & Mục tiêu (Câu 1, 2, 3) -->
        <div class="survey-part active" id="part1">
            <div class="part-header">
                <span class="part-number">1</span>
                <div class="part-info">
                    <h2>
                        <?php echo get_string('part1_title', 'local_entry_survey'); ?>
                    </h2>
                    <p>
                        <?php echo get_string('part1_desc', 'local_entry_survey'); ?>
                    </p>
                </div>
            </div>

            <!-- Question 1 -->
            <div class="question-card" data-question="1">
                <h3>
                    <?php echo get_string('q1_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-grid">
                    <label class="option-card">
                        <input type="radio" name="grade_level" value="1" required>
                        <span class="option-content">
                            <span class="option-icon">🏫</span>
                            <span class="option-text">
                                <?php echo get_string('q1_opt_a', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="grade_level" value="2">
                        <span class="option-content">
                            <span class="option-icon">📚</span>
                            <span class="option-text">
                                <?php echo get_string('q1_opt_b', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="grade_level" value="3">
                        <span class="option-content">
                            <span class="option-icon">📖</span>
                            <span class="option-text">
                                <?php echo get_string('q1_opt_c', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="grade_level" value="4">
                        <span class="option-content">
                            <span class="option-icon">🎓</span>
                            <span class="option-text">
                                <?php echo get_string('q1_opt_d', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Question 2 -->
            <div class="question-card" data-question="2">
                <h3>
                    <?php echo get_string('q2_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-list">
                    <label class="option-pill">
                        <input type="radio" name="learning_goal" value="fill_gap" required>
                        <span class="pill-content">
                            <span class="pill-icon">🔧</span>
                            <?php echo get_string('q2_opt_a', 'local_entry_survey'); ?>
                        </span>
                    </label>
                    <label class="option-pill">
                        <input type="radio" name="learning_goal" value="high_grade">
                        <span class="pill-content">
                            <span class="pill-icon">🏆</span>
                            <?php echo get_string('q2_opt_b', 'local_entry_survey'); ?>
                        </span>
                    </label>
                    <label class="option-pill">
                        <input type="radio" name="learning_goal" value="exam_prep">
                        <span class="pill-content">
                            <span class="pill-icon">🎯</span>
                            <?php echo get_string('q2_opt_c', 'local_entry_survey'); ?>
                        </span>
                    </label>
                    <label class="option-pill">
                        <input type="radio" name="learning_goal" value="skill_dev">
                        <span class="pill-content">
                            <span class="pill-icon">💡</span>
                            <?php echo get_string('q2_opt_d', 'local_entry_survey'); ?>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Question 3 -->
            <div class="question-card" data-question="3">
                <h3>
                    <?php echo get_string('q3_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-grid cols-3">
                    <label class="option-card time-card">
                        <input type="radio" name="time_budget" value="1" required>
                        <span class="option-content">
                            <span class="time-value">&lt; 2h</span>
                            <span class="time-label">
                                <?php echo get_string('q3_opt_a', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card time-card">
                        <input type="radio" name="time_budget" value="2">
                        <span class="option-content">
                            <span class="time-value">3-5h</span>
                            <span class="time-label">
                                <?php echo get_string('q3_opt_b', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card time-card">
                        <input type="radio" name="time_budget" value="3">
                        <span class="option-content">
                            <span class="time-value">&gt; 5h</span>
                            <span class="time-label">
                                <?php echo get_string('q3_opt_c', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="part-actions">
                <button type="button" class="btn btn-primary btn-next" onclick="nextPart(2)">
                    <?php echo get_string('next', 'local_entry_survey'); ?> <i class="fa fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <!-- PHẦN 2: Đánh giá Năng lực & Phương pháp học (Câu 4, 5, 6, 7) -->
        <div class="survey-part" id="part2">
            <div class="part-header">
                <span class="part-number">2</span>
                <div class="part-info">
                    <h2>
                        <?php echo get_string('part2_title', 'local_entry_survey'); ?>
                    </h2>
                    <p>
                        <?php echo get_string('part2_desc', 'local_entry_survey'); ?>
                    </p>
                </div>
            </div>

            <!-- Question 4 -->
            <div class="question-card" data-question="4">
                <h3>
                    <?php echo get_string('q4_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-grid">
                    <label class="option-card subject-card">
                        <input type="radio" name="dominant_subject" value="math_physics" required>
                        <span class="option-content">
                            <span class="subject-icon"
                                style="background: linear-gradient(135deg, #5B9BD5, #3D7AB3);">📐</span>
                            <span class="option-text">
                                <?php echo get_string('q4_opt_a', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card subject-card">
                        <input type="radio" name="dominant_subject" value="chem_bio">
                        <span class="option-content">
                            <span class="subject-icon"
                                style="background: linear-gradient(135deg, #45B7AF, #3AA099);">🧪</span>
                            <span class="option-text">
                                <?php echo get_string('q4_opt_b', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card subject-card">
                        <input type="radio" name="dominant_subject" value="lit_lang">
                        <span class="option-content">
                            <span class="subject-icon"
                                style="background: linear-gradient(135deg, #F7B733, #E8A400);">📝</span>
                            <span class="option-text">
                                <?php echo get_string('q4_opt_c', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card subject-card">
                        <input type="radio" name="dominant_subject" value="history_geo">
                        <span class="option-content">
                            <span class="subject-icon"
                                style="background: linear-gradient(135deg, #9B59B6, #8E44AD);">🌍</span>
                            <span class="option-text">
                                <?php echo get_string('q4_opt_d', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Question 5 -->
            <div class="question-card" data-question="5">
                <h3>
                    <?php echo get_string('q5_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-list">
                    <label class="option-pill">
                        <input type="radio" name="problem_solving" value="use_formula" required>
                        <span class="pill-content">
                            <span class="pill-icon">📋</span>
                            <?php echo get_string('q5_opt_a', 'local_entry_survey'); ?>
                        </span>
                    </label>
                    <label class="option-pill highlight">
                        <input type="radio" name="problem_solving" value="self_explore">
                        <span class="pill-content">
                            <span class="pill-icon">🔍</span>
                            <?php echo get_string('q5_opt_b', 'local_entry_survey'); ?>
                        </span>
                    </label>
                    <label class="option-pill">
                        <input type="radio" name="problem_solving" value="ask_others">
                        <span class="pill-content">
                            <span class="pill-icon">👥</span>
                            <?php echo get_string('q5_opt_c', 'local_entry_survey'); ?>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Question 6 -->
            <div class="question-card" data-question="6">
                <h3>
                    <?php echo get_string('q6_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-list">
                    <label class="option-pill">
                        <input type="radio" name="tech_literacy" value="1" required>
                        <span class="pill-content">
                            <span class="pill-icon">🌐</span>
                            <?php echo get_string('q6_opt_a', 'local_entry_survey'); ?>
                        </span>
                    </label>
                    <label class="option-pill">
                        <input type="radio" name="tech_literacy" value="2">
                        <span class="pill-content">
                            <span class="pill-icon">💼</span>
                            <?php echo get_string('q6_opt_b', 'local_entry_survey'); ?>
                        </span>
                    </label>
                    <label class="option-pill highlight">
                        <input type="radio" name="tech_literacy" value="3">
                        <span class="pill-content">
                            <span class="pill-icon">💻</span>
                            <?php echo get_string('q6_opt_c', 'local_entry_survey'); ?>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Question 7 -->
            <div class="question-card" data-question="7">
                <h3>
                    <?php echo get_string('q7_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-grid cols-3">
                    <label class="option-card">
                        <input type="radio" name="memory_type" value="logic" required>
                        <span class="option-content">
                            <span class="option-icon">🔢</span>
                            <span class="option-text">
                                <?php echo get_string('q7_opt_a', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="memory_type" value="events">
                        <span class="option-content">
                            <span class="option-icon">📅</span>
                            <span class="option-text">
                                <?php echo get_string('q7_opt_b', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="memory_type" value="language">
                        <span class="option-content">
                            <span class="option-icon">🗣️</span>
                            <span class="option-text">
                                <?php echo get_string('q7_opt_c', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="part-actions">
                <button type="button" class="btn btn-secondary btn-prev" onclick="prevPart(1)">
                    <i class="fa fa-arrow-left"></i>
                    <?php echo get_string('previous', 'local_entry_survey'); ?>
                </button>
                <button type="button" class="btn btn-primary btn-next" onclick="nextPart(3)">
                    <?php echo get_string('next', 'local_entry_survey'); ?> <i class="fa fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <!-- PHẦN 3: Sở thích & Định hướng nghề nghiệp (Câu 8, 9, 10) -->
        <div class="survey-part" id="part3">
            <div class="part-header">
                <span class="part-number">3</span>
                <div class="part-info">
                    <h2>
                        <?php echo get_string('part3_title', 'local_entry_survey'); ?>
                    </h2>
                    <p>
                        <?php echo get_string('part3_desc', 'local_entry_survey'); ?>
                    </p>
                </div>
            </div>

            <!-- Question 8 -->
            <div class="question-card" data-question="8">
                <h3>
                    <?php echo get_string('q8_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-grid">
                    <label class="option-card career-card">
                        <input type="radio" name="career_interest" value="tech" required>
                        <span class="option-content">
                            <span class="career-icon">👨‍💻</span>
                            <span class="option-text">
                                <?php echo get_string('q8_opt_a', 'local_entry_survey'); ?>
                            </span>
                            <span class="career-tag">Khối A</span>
                        </span>
                    </label>
                    <label class="option-card career-card">
                        <input type="radio" name="career_interest" value="science">
                        <span class="option-content">
                            <span class="career-icon">👨‍🔬</span>
                            <span class="option-text">
                                <?php echo get_string('q8_opt_b', 'local_entry_survey'); ?>
                            </span>
                            <span class="career-tag">Khối B</span>
                        </span>
                    </label>
                    <label class="option-card career-card">
                        <input type="radio" name="career_interest" value="arts">
                        <span class="option-content">
                            <span class="career-icon">✍️</span>
                            <span class="option-text">
                                <?php echo get_string('q8_opt_c', 'local_entry_survey'); ?>
                            </span>
                            <span class="career-tag">Khối C</span>
                        </span>
                    </label>
                    <label class="option-card career-card">
                        <input type="radio" name="career_interest" value="business">
                        <span class="option-content">
                            <span class="career-icon">💼</span>
                            <span class="option-text">
                                <?php echo get_string('q8_opt_d', 'local_entry_survey'); ?>
                            </span>
                            <span class="career-tag">Khối D</span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Question 9 -->
            <div class="question-card" data-question="9">
                <h3>
                    <?php echo get_string('q9_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-grid cols-3">
                    <label class="option-card">
                        <input type="radio" name="hobby_cluster" value="gaming" required>
                        <span class="option-content">
                            <span class="option-icon">🎮</span>
                            <span class="option-text">
                                <?php echo get_string('q9_opt_a', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="hobby_cluster" value="reading">
                        <span class="option-content">
                            <span class="option-icon">📚</span>
                            <span class="option-text">
                                <?php echo get_string('q9_opt_b', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="hobby_cluster" value="discovery">
                        <span class="option-content">
                            <span class="option-icon">🔭</span>
                            <span class="option-text">
                                <?php echo get_string('q9_opt_c', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Question 10 -->
            <div class="question-card" data-question="10">
                <h3>
                    <?php echo get_string('q10_title', 'local_entry_survey'); ?>
                </h3>
                <div class="options-grid cols-3">
                    <label class="option-card">
                        <input type="radio" name="learning_style" value="visual" required>
                        <span class="option-content">
                            <span class="option-icon">🎬</span>
                            <span class="option-text">
                                <?php echo get_string('q10_opt_a', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="learning_style" value="practice">
                        <span class="option-content">
                            <span class="option-icon">✏️</span>
                            <span class="option-text">
                                <?php echo get_string('q10_opt_b', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="learning_style" value="reading">
                        <span class="option-content">
                            <span class="option-icon">📖</span>
                            <span class="option-text">
                                <?php echo get_string('q10_opt_c', 'local_entry_survey'); ?>
                            </span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="part-actions">
                <button type="button" class="btn btn-secondary btn-prev" onclick="prevPart(2)">
                    <i class="fa fa-arrow-left"></i>
                    <?php echo get_string('previous', 'local_entry_survey'); ?>
                </button>
                <button type="submit" class="btn btn-success btn-submit" id="submitBtn">
                    <?php echo get_string('submit', 'local_entry_survey'); ?> <i class="fa fa-check"></i>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- ==========================================
     PHẦN 5: JAVASCRIPT XỬ LÝ GIAO DIỆN
     Quản lý việc chuyển trang (Next/Prev), Validate bắt buộc chọn, và hiệu ứng UI
     ========================================== -->
<script>
    // Định nghĩa các trường dữ liệu bắt buộc cho từng phần để Validate
    var partFields = {
        1: ['grade_level', 'learning_goal', 'time_budget'],
        2: ['dominant_subject', 'problem_solving', 'tech_literacy', 'memory_type'],
        3: ['career_interest', 'hobby_cluster', 'learning_style']
    };

    function validatePart(partNum) {
        var fields = partFields[partNum];
        for (var i = 0; i < fields.length; i++) {
            var fieldName = fields[i];
            var radios = document.querySelectorAll('input[name="' + fieldName + '"]');
            var isChecked = false;
            radios.forEach(function (radio) {
                if (radio.checked) {
                    isChecked = true;
                }
            });
            if (!isChecked) {
                return false;
            }
        }
        return true;
    }

    function nextPart(partNum) {
        // Validate current part
        var currentPart = partNum - 1;

        if (!validatePart(currentPart)) {
            alert('<?php echo get_string('required', 'local_entry_survey'); ?>');
            return;
        }

        // Hide current, show next
        document.querySelectorAll('.survey-part').forEach(function (el) {
            el.classList.remove('active');
        });
        document.getElementById('part' + partNum).classList.add('active');

        // Update progress
        document.getElementById('currentPart').textContent = partNum;
        document.getElementById('progressFill').style.width = ((partNum / 3) * 100) + '%';

        // Scroll to top
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function prevPart(partNum) {
        document.querySelectorAll('.survey-part').forEach(function (el) {
            el.classList.remove('active');
        });
        document.getElementById('part' + partNum).classList.add('active');

        document.getElementById('currentPart').textContent = partNum;
        document.getElementById('progressFill').style.width = ((partNum / 3) * 100) + '%';

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Add visual feedback when selecting options
    document.querySelectorAll('.option-card, .option-pill').forEach(function (el) {
        el.addEventListener('click', function () {
            var parent = this.closest('.options-grid, .options-list');
            if (parent) {
                parent.querySelectorAll('.option-card, .option-pill').forEach(function (opt) {
                    opt.classList.remove('selected');
                });
            }
            this.classList.add('selected');
        });
    });
</script>

<?php
echo $OUTPUT->footer();
