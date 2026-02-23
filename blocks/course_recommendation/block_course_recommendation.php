<?php
/**
 * Block: Đề xuất Khóa học
 * Dựa trên Competency Framework của Moodle để đề xuất khóa học tiếp theo
 * phù hợp với năng lực đã đạt được của học sinh sau khi hoàn thành C++.
 *
 * @package   block_course_recommendation
 * @author    Trợ Thủ AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

class block_course_recommendation extends block_base {

    public function init() {
        $this->title = get_string('pluginname', 'block_course_recommendation');
    }

    public function applicable_formats() {
        return [
            'site-index'   => true,
            'my'           => true,
            'course-view'  => true,
        ];
    }

    public function instance_allow_multiple() {
        return false;
    }

    public function has_config() {
        return false;
    }

    public function get_content() {
        global $USER, $DB, $CFG, $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content         = new stdClass();
        $this->content->text   = '';
        $this->content->footer = '';

        // Chỉ hiển thị khi đã đăng nhập
        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }

        // Lấy dữ liệu năng lực và tính điểm gợi ý
        $recommendations = $this->get_recommendations($USER->id);

        // Render HTML
        $this->content->text = $this->render_block($recommendations, $USER);

        return $this->content;
    }

    // ================================================================
    // CORE LOGIC: Tính điểm cá nhân hóa dựa trên Competency Framework
    // ================================================================
    private function get_recommendations($userid) {
        global $DB;

        // Trọng số từng domain cho mỗi khóa học đề xuất
        // Tổng mỗi hàng = 1.0
        // Scale: CPP_INTRO, CPP_BASICS, CPP_CONTROL, CPP_LOOPS, CPP_ARRAYS,
        //        CPP_FUNCTIONS, CPP_POINTERS, CPP_STRINGS, CPP_STRUCTS, CPP_FILES
        $course_weights = [
            'DEMO_OOP_CPP' => [
                'name'        => 'Lập trình Hướng Đối Tượng C++ (OOP)',
                'icon'        => '🔵',
                'color'       => '#1565c0',
                'description' => 'OOP nâng cao: Class, Inheritance, Polymorphism, Encapsulation',
                'reason_good' => 'Bạn đã thành thạo Hàm & Struct — nền tảng lý tưởng để học OOP',
                'reason_weak' => 'Phần Hàm hoặc Struct của bạn cần củng cố thêm',
                'weights' => [
                    'CPP_INTRO'     => 0.05,
                    'CPP_BASICS'    => 0.05,
                    'CPP_CONTROL'   => 0.05,
                    'CPP_LOOPS'     => 0.05,
                    'CPP_ARRAYS'    => 0.10,
                    'CPP_FUNCTIONS' => 0.30,  // Quan trọng nhất
                    'CPP_POINTERS'  => 0.05,
                    'CPP_STRINGS'   => 0.05,
                    'CPP_STRUCTS'   => 0.25,  // Quan trọng thứ 2
                    'CPP_FILES'     => 0.05,
                ],
            ],
            'DEMO_DSA_CPP' => [
                'name'        => 'Cấu trúc Dữ liệu & Giải thuật',
                'icon'        => '🟢',
                'color'       => '#2e7d32',
                'description' => 'Stack, Queue, Linked List, Tree, Graph, Sort, Search',
                'reason_good' => 'Bạn đã giỏi Mảng & Con trỏ — kiến thức nền tảng của CSDL',
                'reason_weak' => 'Nên củng cố kỹ năng Mảng và Con trỏ trước khi học',
                'weights' => [
                    'CPP_INTRO'     => 0.05,
                    'CPP_BASICS'    => 0.05,
                    'CPP_CONTROL'   => 0.05,
                    'CPP_LOOPS'     => 0.15,
                    'CPP_ARRAYS'    => 0.25,  // Quan trọng nhất
                    'CPP_FUNCTIONS' => 0.15,
                    'CPP_POINTERS'  => 0.25,  // Quan trọng thứ 2
                    'CPP_STRINGS'   => 0.05,
                    'CPP_STRUCTS'   => 0.00,
                    'CPP_FILES'     => 0.00,
                ],
            ],
            'DEMO_PYTHON_BASIC' => [
                'name'        => 'Lập trình Python Cơ bản',
                'icon'        => '🟡',
                'color'       => '#f57f17',
                'description' => 'Python cho beginner: biến, hàm, list, dict, OOP, file',
                'reason_good' => 'Nền tảng lập trình C++ vững chắc giúp bạn học Python rất nhanh',
                'reason_weak' => 'Hãy củng cố tư duy lập trình cơ bản trước',
                'weights' => [
                    'CPP_INTRO'     => 0.20,  // Tư duy lập trình
                    'CPP_BASICS'    => 0.20,  // Biến, kiểu dữ liệu
                    'CPP_CONTROL'   => 0.20,  // Điều kiện
                    'CPP_LOOPS'     => 0.20,  // Vòng lặp
                    'CPP_ARRAYS'    => 0.10,
                    'CPP_FUNCTIONS' => 0.10,
                    'CPP_POINTERS'  => 0.00,
                    'CPP_STRINGS'   => 0.00,
                    'CPP_STRUCTS'   => 0.00,
                    'CPP_FILES'     => 0.00,
                ],
            ],
            'DEMO_JAVA_BASIC' => [
                'name'        => 'Lập trình Java Cơ bản',
                'icon'        => '🟠',
                'color'       => '#e65100',
                'description' => 'Java: cú pháp, OOP thuần, Collections, Exception, I/O',
                'reason_good' => 'Tư duy OOP từ C++ giúp bạn chuyển sang Java rất tự nhiên',
                'reason_weak' => 'Hãy củng cố thêm Hàm và Struct trước khi học Java',
                'weights' => [
                    'CPP_INTRO'     => 0.10,
                    'CPP_BASICS'    => 0.10,
                    'CPP_CONTROL'   => 0.10,
                    'CPP_LOOPS'     => 0.10,
                    'CPP_ARRAYS'    => 0.10,
                    'CPP_FUNCTIONS' => 0.20,
                    'CPP_POINTERS'  => 0.00,
                    'CPP_STRINGS'   => 0.10,
                    'CPP_STRUCTS'   => 0.20,
                    'CPP_FILES'     => 0.00,
                ],
            ],
            'DEMO_WEB_HTMLCSSJS' => [
                'name'        => 'Phát triển Web (HTML, CSS & JavaScript)',
                'icon'        => '🔴',
                'color'       => '#c62828',
                'description' => 'HTML5, CSS3, JavaScript ES6+, DOM, API calls',
                'reason_good' => 'Tư duy lập trình từ C++ giúp bạn học JavaScript rất nhanh',
                'reason_weak' => 'Hãy củng cố nền tảng lập trình cơ bản trước',
                'weights' => [
                    'CPP_INTRO'     => 0.15,
                    'CPP_BASICS'    => 0.15,
                    'CPP_CONTROL'   => 0.25,
                    'CPP_LOOPS'     => 0.25,
                    'CPP_ARRAYS'    => 0.10,
                    'CPP_FUNCTIONS' => 0.10,
                    'CPP_POINTERS'  => 0.00,
                    'CPP_STRINGS'   => 0.00,
                    'CPP_STRUCTS'   => 0.00,
                    'CPP_FILES'     => 0.00,
                ],
            ],
            'DEMO_LINUX_SHELL' => [
                'name'        => 'Lập trình Linux & Shell Script',
                'icon'        => '🟣',
                'color'       => '#4a148c',
                'description' => 'Linux cơ bản, Bash scripting, quản lý file, process',
                'reason_good' => 'Kỹ năng xử lý File & Con trỏ của bạn rất phù hợp với lập trình hệ thống',
                'reason_weak' => 'Nên củng cố kỹ năng thao tác File và Con trỏ trước',
                'weights' => [
                    'CPP_INTRO'     => 0.00,
                    'CPP_BASICS'    => 0.05,
                    'CPP_CONTROL'   => 0.10,
                    'CPP_LOOPS'     => 0.15,
                    'CPP_ARRAYS'    => 0.10,
                    'CPP_FUNCTIONS' => 0.10,
                    'CPP_POINTERS'  => 0.25,
                    'CPP_STRINGS'   => 0.00,
                    'CPP_STRUCTS'   => 0.00,
                    'CPP_FILES'     => 0.25,
                ],
            ],
        ];

        // Đọc điểm năng lực của user từ DB Moodle
        $domain_idnumbers = array_keys(['CPP_INTRO'=>1,'CPP_BASICS'=>1,'CPP_CONTROL'=>1,
                                        'CPP_LOOPS'=>1,'CPP_ARRAYS'=>1,'CPP_FUNCTIONS'=>1,
                                        'CPP_POINTERS'=>1,'CPP_STRINGS'=>1,'CPP_STRUCTS'=>1,
                                        'CPP_FILES'=>1]);

        $user_grades = []; // idnumber => grade (1-5)

        list($insql, $params) = $DB->get_in_or_equal([
            'CPP_INTRO','CPP_BASICS','CPP_CONTROL','CPP_LOOPS','CPP_ARRAYS',
            'CPP_FUNCTIONS','CPP_POINTERS','CPP_STRINGS','CPP_STRUCTS','CPP_FILES'
        ]);

        $sql = "SELECT c.idnumber, uc.grade
                FROM {competency} c
                JOIN {competency_usercomp} uc ON uc.competencyid = c.id
                WHERE uc.userid = ?
                AND c.idnumber $insql";

        array_unshift($params, $userid);
        $rows = $DB->get_records_sql($sql, $params);

        foreach ($rows as $row) {
            $user_grades[$row->idnumber] = (int)$row->grade;
        }

        // Kiểm tra có dữ liệu không
        if (empty($user_grades)) {
            return ['no_data' => true];
        }

        // Tính điểm phù hợp cho từng khóa học
        $scored_courses = [];

        foreach ($course_weights as $shortname => $course_info) {
            $score = 0.0;

            foreach ($course_info['weights'] as $domain => $weight) {
                $grade  = isset($user_grades[$domain]) ? $user_grades[$domain] : 0;
                $score += ($grade / 5.0) * $weight; // Chuẩn hóa 0-1
            }

            // Lấy thông tin khóa học từ DB
            $course = $DB->get_record('course', ['shortname' => $shortname],
                                      'id, fullname, shortname, summary, visible');

            // Xác định domain nào là "yếu nhất" (trong danh sách quan trọng của khóa)
            $weak_domains = [];
            foreach ($course_info['weights'] as $domain => $weight) {
                if ($weight >= 0.15) { // Chỉ xét domain có trọng số cao
                    $grade = isset($user_grades[$domain]) ? $user_grades[$domain] : 0;
                    if ($grade < 4) {
                        $weak_domains[] = $this->get_domain_name($domain);
                    }
                }
            }

            $scored_courses[] = [
                'shortname'   => $shortname,
                'score'       => round($score * 100),  // Chuyển sang %
                'name'        => $course_info['name'],
                'icon'        => $course_info['icon'],
                'color'       => $course_info['color'],
                'description' => $course_info['description'],
                'reason'      => empty($weak_domains) ? $course_info['reason_good']
                                                       : $course_info['reason_weak']
                                 . ' (' . implode(', ', array_slice($weak_domains, 0, 2)) . ')',
                'has_weak'    => !empty($weak_domains),
                'course_id'   => $course ? $course->id : null,
                'course_url'  => $course ? (new moodle_url('/course/view.php', ['id' => $course->id]))->out() : '#',
                'exists'      => !empty($course),
            ];
        }

        // Sắp xếp theo điểm giảm dần
        usort($scored_courses, function($a, $b) {
            return $b['score'] - $a['score'];
        });

        // Lấy top 3
        $top3 = array_slice($scored_courses, 0, 3);

        // Điểm tổng thể
        $avg_score = count($user_grades) > 0
            ? round(array_sum($user_grades) / (count($user_grades) * 5) * 100)
            : 0;

        return [
            'no_data'   => false,
            'top3'      => $top3,
            'all'       => $scored_courses,
            'avg_score' => $avg_score,
            'grades'    => $user_grades,
        ];
    }

    private function get_domain_name($idnumber) {
        $names = [
            'CPP_INTRO'     => 'Cú pháp cơ bản',
            'CPP_BASICS'    => 'Biến & Kiểu dữ liệu',
            'CPP_CONTROL'   => 'Cấu trúc điều kiện',
            'CPP_LOOPS'     => 'Vòng lặp',
            'CPP_ARRAYS'    => 'Mảng',
            'CPP_FUNCTIONS' => 'Hàm',
            'CPP_POINTERS'  => 'Con trỏ',
            'CPP_STRINGS'   => 'Chuỗi',
            'CPP_STRUCTS'   => 'Struct',
            'CPP_FILES'     => 'Thao tác File',
        ];
        return isset($names[$idnumber]) ? $names[$idnumber] : $idnumber;
    }

    // ================================================================
    // RENDER HTML
    // ================================================================
    private function render_block($data, $user) {
        if (isset($data['no_data']) && $data['no_data']) {
            return $this->render_no_data();
        }

        $html  = $this->get_styles();
        $html .= '<div class="cr-block">';

        // Header với điểm tổng thể
        $avg   = $data['avg_score'];
        $color = $avg >= 80 ? '#2e7d32' : ($avg >= 60 ? '#1565c0' : '#e65100');
        $html .= '
        <div class="cr-header">
            <div class="cr-header-left">
                <span class="cr-icon-main">🎓</span>
                <div>
                    <div class="cr-title">Đề xuất khóa học</div>
                    <div class="cr-subtitle">Dành riêng cho ' . htmlspecialchars($user->firstname) . '</div>
                </div>
            </div>
            <div class="cr-score-badge" style="background:' . $color . '">
                <div class="cr-score-num">' . $avg . '%</div>
                <div class="cr-score-label">NL C++</div>
            </div>
        </div>';

        // Thanh năng lực mini
        $html .= $this->render_mini_radar($data['grades']);

        // Top 3 khuyến nghị
        $medals = ['🥇', '🥈', '🥉'];
        $html  .= '<div class="cr-recs">';
        foreach ($data['top3'] as $idx => $rec) {
            $medal     = $medals[$idx] ?? '🎖️';
            $score_bar = $this->render_score_bar($rec['score'], $rec['color']);
            $warn      = $rec['has_weak']
                ? '<div class="cr-warning">⚠️ ' . htmlspecialchars($rec['reason']) . '</div>'
                : '<div class="cr-good">✨ ' . htmlspecialchars($rec['reason']) . '</div>';

            $btn_url = $rec['exists'] ? $rec['course_url'] : '#';

            $html .= '
            <div class="cr-card" style="border-left:4px solid ' . $rec['color'] . '">
                <div class="cr-card-top">
                    <span class="cr-medal">' . $medal . '</span>
                    <div class="cr-card-info">
                        <div class="cr-course-name">' . htmlspecialchars($rec['name']) . '</div>
                        <div class="cr-course-desc">' . htmlspecialchars($rec['description']) . '</div>
                    </div>
                    <div class="cr-fit-score" style="color:' . $rec['color'] . '">' . $rec['score'] . '%</div>
                </div>
                ' . $score_bar . '
                ' . $warn . '
                <div class="cr-card-footer">
                    <a href="' . $btn_url . '" class="cr-btn" style="background:' . $rec['color'] . '"
                       ' . ($rec['exists'] ? '' : 'onclick="return false;" style="opacity:0.5;cursor:default"') . '>
                        Xem khóa học →
                    </a>
                </div>
            </div>';
        }
        $html .= '</div>';

        // Toggle xem tất cả
        $html .= '<div class="cr-toggle-area">';
        $html .= '<details class="cr-all-courses">
            <summary class="cr-toggle-btn">📋 Xem tất cả ' . count($data['all']) . ' gợi ý</summary>
            <div class="cr-all-list">';
        foreach ($data['all'] as $i => $rec) {
            $rank_color = $i < 3 ? $rec['color'] : '#888';
            $html .= '<div class="cr-all-item">
                <span style="color:' . $rank_color . ';font-weight:bold;width:24px;display:inline-block">' . ($i+1) . '.</span>
                <span class="cr-all-icon">' . $rec['icon'] . '</span>
                <span class="cr-all-name">' . htmlspecialchars($rec['name']) . '</span>
                <span class="cr-all-score" style="color:' . $rec['color'] . '">' . $rec['score'] . '%</span>
            </div>';
        }
        $html .= '</div></details>';
        $html .= '</div>';

        $html .= '</div>'; // .cr-block

        return $html;
    }

    private function render_mini_radar($grades) {
        if (empty($grades)) {
            return '';
        }

        $scale_colors = [1=>'#c62828', 2=>'#e65100', 3=>'#f57f17', 4=>'#1565c0', 5=>'#2e7d32'];
        $domains_short = [
            'CPP_INTRO'     => 'Giới thiệu',
            'CPP_BASICS'    => 'Biến&KDL',
            'CPP_CONTROL'   => 'Điều kiện',
            'CPP_LOOPS'     => 'Vòng lặp',
            'CPP_ARRAYS'    => 'Mảng',
            'CPP_FUNCTIONS' => 'Hàm',
            'CPP_POINTERS'  => 'Con trỏ',
            'CPP_STRINGS'   => 'Chuỗi',
            'CPP_STRUCTS'   => 'Struct',
            'CPP_FILES'     => 'File',
        ];

        $html = '<div class="cr-radar"><div class="cr-radar-title">📊 Năng lực các chủ đề C++</div><div class="cr-bars">';
        foreach ($domains_short as $id => $short) {
            $grade = isset($grades[$id]) ? $grades[$id] : 0;
            $pct   = $grade * 20;  // 5*20=100%
            $color = isset($scale_colors[$grade]) ? $scale_colors[$grade] : '#ccc';
            $html .= '
            <div class="cr-bar-row">
                <div class="cr-bar-label">' . $short . '</div>
                <div class="cr-bar-track">
                    <div class="cr-bar-fill" style="width:' . $pct . '%;background:' . $color . '"></div>
                </div>
                <div class="cr-bar-val" style="color:' . $color . '">' . $grade . '/5</div>
            </div>';
        }
        $html .= '</div></div>';
        return $html;
    }

    private function render_score_bar($score, $color) {
        return '
        <div class="cr-fit-bar-wrap">
            <div class="cr-fit-label">Mức độ phù hợp</div>
            <div class="cr-fit-track">
                <div class="cr-fit-fill" style="width:' . $score . '%;background:' . $color . '">
                    <span>' . $score . '%</span>
                </div>
            </div>
        </div>';
    }

    private function render_no_data() {
        return '
        <div style="padding:15px;text-align:center;color:#555;font-family:Arial,sans-serif">
            <div style="font-size:32px;margin-bottom:8px">📚</div>
            <div style="font-weight:bold;margin-bottom:6px">Đề xuất Khóa học</div>
            <div style="font-size:12px;color:#888">
                Hoàn thành khóa C++ để nhận đề xuất khóa học phù hợp với năng lực của bạn.
            </div>
        </div>';
    }

    // ================================================================
    // CSS
    // ================================================================
    private function get_styles() {
        return '
        <style>
        .cr-block {
            font-family: "Segoe UI", Arial, sans-serif;
            font-size: 13px;
            color: #333;
        }

        /* Header */
        .cr-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            background: linear-gradient(135deg, #1a237e, #283593);
            color: white;
            border-radius: 8px 8px 0 0;
            margin-bottom: 12px;
        }
        .cr-header-left { display: flex; align-items: center; gap: 10px; }
        .cr-icon-main   { font-size: 28px; }
        .cr-title       { font-size: 15px; font-weight: bold; }
        .cr-subtitle    { font-size: 11px; opacity: 0.8; margin-top: 2px; }
        .cr-score-badge {
            text-align: center;
            padding: 6px 10px;
            border-radius: 8px;
            min-width: 50px;
        }
        .cr-score-num   { font-size: 18px; font-weight: bold; }
        .cr-score-label { font-size: 10px; opacity: 0.9; }

        /* Mini Radar / Bar chart */
        .cr-radar       { padding: 10px 14px; background: #f8f9fa; border-radius: 6px; margin-bottom: 12px; }
        .cr-radar-title { font-weight: bold; font-size: 12px; color: #555; margin-bottom: 6px; }
        .cr-bars        { display: flex; flex-direction: column; gap: 4px; }
        .cr-bar-row     { display: flex; align-items: center; gap: 6px; }
        .cr-bar-label   { width: 68px; font-size: 10px; color: #666; text-align: right; flex-shrink: 0; }
        .cr-bar-track   { flex: 1; height: 10px; background: #e0e0e0; border-radius: 5px; overflow: hidden; }
        .cr-bar-fill    { height: 100%; border-radius: 5px; transition: width 0.6s ease; }
        .cr-bar-val     { width: 28px; font-size: 10px; font-weight: bold; text-align: right; }

        /* Recommendation Cards */
        .cr-recs  { display: flex; flex-direction: column; gap: 10px; margin-bottom: 10px; }
        .cr-card  {
            background: white;
            border-radius: 8px;
            padding: 12px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .cr-card:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
        .cr-card-top    { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 8px; }
        .cr-medal       { font-size: 20px; flex-shrink: 0; line-height: 1; }
        .cr-card-info   { flex: 1; }
        .cr-course-name { font-weight: bold; font-size: 13px; line-height: 1.3; margin-bottom: 2px; }
        .cr-course-desc { font-size: 11px; color: #666; }
        .cr-fit-score   { font-size: 20px; font-weight: bold; flex-shrink: 0; }

        /* Score bar */
        .cr-fit-bar-wrap { margin: 6px 0; }
        .cr-fit-label    { font-size: 10px; color: #888; margin-bottom: 2px; }
        .cr-fit-track    { height: 14px; background: #eee; border-radius: 7px; overflow: hidden; }
        .cr-fit-fill     {
            height: 100%; border-radius: 7px;
            display: flex; align-items: center; padding-left: 6px;
            color: white; font-size: 10px; font-weight: bold;
            transition: width 0.8s ease;
            min-width: 30px;
        }

        /* Status messages */
        .cr-warning { font-size: 11px; color: #e65100; background: #fff3e0; padding: 5px 8px; border-radius: 4px; margin: 6px 0; }
        .cr-good    { font-size: 11px; color: #2e7d32; background: #e8f5e9; padding: 5px 8px; border-radius: 4px; margin: 6px 0; }

        /* Button */
        .cr-card-footer { text-align: right; margin-top: 6px; }
        .cr-btn {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 4px;
            color: white;
            text-decoration: none;
            font-size: 11px;
            font-weight: bold;
            transition: opacity 0.15s;
        }
        .cr-btn:hover { opacity: 0.85; color: white; text-decoration: none; }

        /* All courses toggle */
        .cr-toggle-area    { margin-top: 6px; }
        .cr-all-courses    { border: none; }
        .cr-toggle-btn {
            cursor: pointer;
            font-size: 11px;
            color: #1565c0;
            padding: 4px 0;
            list-style: none;
            display: flex; align-items: center; gap: 4px;
        }
        .cr-toggle-btn::-webkit-details-marker { display: none; }
        .cr-all-list    { padding: 8px 0; }
        .cr-all-item    { display: flex; align-items: center; gap: 6px; padding: 4px 6px;
                          border-radius: 4px; transition: background 0.1s; }
        .cr-all-item:hover { background: #f5f5f5; }
        .cr-all-icon    { font-size: 14px; }
        .cr-all-name    { flex: 1; font-size: 11px; }
        .cr-all-score   { font-size: 11px; font-weight: bold; }
        </style>';
    }
}
