<?php
/**
 * Script thiết lập hệ thống Đề xuất Khóa học
 * Truy cập: http://localhost/lophocthaynguyendhs/setup_course_recommendation.php
 */

require_once(__DIR__ . '/config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/course/lib.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

$action = optional_param('action', 'check', PARAM_ALPHANUMEXT);

echo '<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Thiết lập Đề xuất Khóa học</title>
<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.container { max-width: 960px; margin: 0 auto; }
h1 { color: #1a237e; border-bottom: 3px solid #1a237e; padding-bottom: 10px; }
h2 { color: #283593; margin-top: 25px; }
h3 { color: #444; margin-top: 20px; }
.card { background: white; border-radius: 8px; padding: 20px; margin: 15px 0;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
.success { color: #2e7d32; background: #e8f5e9; padding: 8px 12px;
           border-radius: 4px; margin: 5px 0; }
.error   { color: #c62828; background: #ffebee; padding: 8px 12px;
           border-radius: 4px; margin: 5px 0; }
.info    { color: #01579b; background: #e1f5fe; padding: 8px 12px;
           border-radius: 4px; margin: 5px 0; }
.warning { color: #e65100; background: #fff3e0; padding: 8px 12px;
           border-radius: 4px; margin: 5px 0; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { border: 1px solid #ddd; padding: 8px 12px; text-align: left; }
th { background: #1a237e; color: white; }
tr:nth-child(even) { background: #f5f5f5; }
.btn { display: inline-block; padding: 10px 20px; margin: 5px; border-radius: 6px;
       text-decoration: none; color: white; font-weight: bold; font-size: 14px; }
.btn-primary { background: #1565c0; }
.btn-success { background: #2e7d32; }
.btn-warning { background: #e65100; }
.btn:hover   { opacity: 0.85; }
</style>
</head>
<body>
<div class="container">
<h1>🎓 Thiết lập Hệ thống Đề xuất Khóa học</h1>';

// ── NAVIGATION ────────────────────────────────────────────────
echo '<div class="card">
<h2>📋 Các bước thực hiện</h2>
<a href="?action=check"          class="btn btn-primary">🔍 1. Kiểm tra DB</a>
<a href="?action=create_courses" class="btn btn-success">🏫 2. Tạo 6 Khóa học</a>
<a href="?action=seed_sv12"      class="btn btn-warning">👤 3. Nạp dữ liệu SV12</a>
<a href="?action=check_sv12"     class="btn btn-primary">📊 4. Xem năng lực SV12</a>
</div>';

// ── ACTION 1: CHECK ────────────────────────────────────────────
if ($action === 'check') {
    echo '<div class="card"><h2>🔍 Kiểm tra Dữ liệu DB</h2>';

    // Frameworks
    $frameworks = $DB->get_records('competency_framework', [], '', 'id,shortname,idnumber');
    echo '<h3>1. Competency Frameworks</h3>';
    if ($frameworks) {
        echo '<table><tr><th>ID</th><th>Short Name</th><th>ID Number</th></tr>';
        foreach ($frameworks as $fw) {
            echo "<tr><td>{$fw->id}</td><td>{$fw->shortname}</td><td>{$fw->idnumber}</td></tr>";
        }
        echo '</table><p class="success">✅ Framework đã được import!</p>';
    } else {
        echo '<p class="error">❌ Chưa có framework nào!</p>';
    }

    // Domain competencies
    list($insql, $params) = $DB->get_in_or_equal([
        'CPP_INTRO','CPP_BASICS','CPP_CONTROL','CPP_LOOPS','CPP_ARRAYS',
        'CPP_FUNCTIONS','CPP_POINTERS','CPP_STRINGS','CPP_STRUCTS','CPP_FILES'
    ]);
    $domains = $DB->get_records_sql(
        "SELECT id, shortname, idnumber FROM {competency} WHERE idnumber $insql ORDER BY id",
        $params
    );

    echo '<h3>2. Domain Competencies (10 domain)</h3>';
    if ($domains) {
        echo '<table><tr><th>ID</th><th>Short Name</th><th>ID Number</th></tr>';
        foreach ($domains as $d) {
            echo "<tr><td>{$d->id}</td><td>{$d->shortname}</td><td>{$d->idnumber}</td></tr>";
        }
        echo '</table>';
        echo '<p class="success">✅ Tìm thấy ' . count($domains) . '/10 domain!</p>';
    } else {
        echo '<p class="error">❌ Không tìm thấy domain competencies!</p>';
    }

    // SV12
    $sv12_data = $DB->get_records('competency_usercomp', ['userid' => 128]);
    echo '<h3>3. Dữ liệu năng lực SV12 (userid=128)</h3>';
    if ($sv12_data) {
        echo '<p class="success">✅ SV12 đã có ' . count($sv12_data) . ' bản ghi năng lực</p>';
    } else {
        echo '<p class="warning">⚠️ SV12 chưa có dữ liệu → Nhấn "Nạp dữ liệu SV12"</p>';
    }

    // Demo courses
    $demo = $DB->get_records_sql(
        "SELECT id, fullname, shortname FROM {course} WHERE shortname LIKE 'DEMO\_%' ORDER BY id"
    );
    echo '<h3>4. Khóa học demo (DEMO_*)</h3>';
    if ($demo) {
        echo '<table><tr><th>ID</th><th>Tên</th><th>Short Name</th></tr>';
        foreach ($demo as $c) {
            echo "<tr><td>{$c->id}</td><td>{$c->fullname}</td><td>{$c->shortname}</td></tr>";
        }
        echo '</table>';
        echo '<p class="success">✅ Đã có ' . count($demo) . ' khóa học demo!</p>';
    } else {
        echo '<p class="warning">⚠️ Chưa có khóa học demo → Nhấn "Tạo 6 Khóa học"</p>';
    }

    echo '</div>';
}

// ── ACTION 2: TẠO 6 KHÓA HỌC ──────────────────────────────────
if ($action === 'create_courses') {
    @ini_set('display_errors', 1);
    error_reporting(E_ALL);

    echo '<div class="card"><h2>🏫 Tạo 6 Khóa học Demo</h2>';

    // Lấy category id
    $cats  = $DB->get_records('course_categories', null, 'id ASC', 'id', 0, 1);
    $catid = $cats ? reset($cats)->id : 1;
    echo "<p class='info'>ℹ️ Dùng category ID: <strong>$catid</strong></p>";

    // Lấy ID của site course để tham chiếu defaultsort
    $maxsortorder = $DB->get_field_sql("SELECT MAX(sortorder) FROM {course}");
    $sortorder    = ($maxsortorder ? $maxsortorder : 0) + 1000;

    $courses_to_create = [
        [
            'shortname' => 'DEMO_OOP_CPP',
            'icon'      => '🔵',
            'fullname'  => '[Demo] Lap trinh Huong Doi Tuong C++ OOP',
            'summary'   => 'Nam vung OOP trong C++: Class, Object, Inheritance, Polymorphism, Encapsulation.',
        ],
        [
            'shortname' => 'DEMO_DSA_CPP',
            'icon'      => '🟢',
            'fullname'  => '[Demo] Cau truc Du lieu va Giai thuat',
            'summary'   => 'Stack, Queue, Linked List, Tree, Graph va cac giai thuat sap xep, tim kiem nang cao.',
        ],
        [
            'shortname' => 'DEMO_PYTHON_BASIC',
            'icon'      => '🟡',
            'fullname'  => '[Demo] Lap trinh Python Co ban',
            'summary'   => 'Python cho beginner: bien, ham, list, dict, OOP, file. Phu hop nguoi da hoc C++.',
        ],
        [
            'shortname' => 'DEMO_JAVA_BASIC',
            'icon'      => '🟠',
            'fullname'  => '[Demo] Lap trinh Java Co ban',
            'summary'   => 'Java OOP: Class, Interface, Collections, Exception, I/O.',
        ],
        [
            'shortname' => 'DEMO_WEB_HTMLCSSJS',
            'icon'      => '🔴',
            'fullname'  => '[Demo] Phat trien Web HTML CSS JavaScript',
            'summary'   => 'HTML5, CSS3, JavaScript ES6+, DOM manipulation, Fetch API.',
        ],
        [
            'shortname' => 'DEMO_LINUX_SHELL',
            'icon'      => '🟣',
            'fullname'  => '[Demo] Lap trinh Linux va Shell Script',
            'summary'   => 'Linux co ban, Bash scripting, quan ly file, process, cron job.',
        ],
    ];

    $created = 0;
    $skipped = 0;

    foreach ($courses_to_create as $idx => $cd) {
        // Kiểm tra đã tồn tại
        if ($DB->record_exists('course', ['shortname' => $cd['shortname']])) {
            $existing = $DB->get_record('course', ['shortname' => $cd['shortname']], 'id,fullname');
            echo "<p class='warning'>⚠️ Đã tồn tại: <strong>{$cd['icon']} {$cd['fullname']}</strong> (ID: {$existing->id})</p>";
            $skipped++;
            continue;
        }

        try {
            $transaction = $DB->start_delegated_transaction();

            // 1. Insert vào bảng course
            $newcourse                   = new stdClass();
            $newcourse->category         = $catid;
            $newcourse->sortorder        = $sortorder + ($idx * 10);
            $newcourse->fullname         = $cd['icon'] . ' ' . $cd['fullname'];
            $newcourse->shortname        = $cd['shortname'];
            $newcourse->idnumber         = '';
            $newcourse->summary          = $cd['summary'];
            $newcourse->summaryformat    = FORMAT_HTML;
            $newcourse->format           = 'topics';
            $newcourse->showgrades       = 1;
            $newcourse->newsitems        = 5;
            $newcourse->startdate        = time();
            $newcourse->enddate          = 0;
            $newcourse->relativedatesmode = 0;
            $newcourse->marker           = 0;
            $newcourse->maxbytes         = 0;
            $newcourse->legacyfiles      = 0;
            $newcourse->showreports      = 0;
            $newcourse->visible          = 1;
            $newcourse->visibleold       = 1;
            $newcourse->groupmode        = 0;
            $newcourse->groupmodeforce   = 0;
            $newcourse->defaultgroupingid = 0;
            $newcourse->lang             = '';
            $newcourse->calendartype     = '';
            $newcourse->theme            = '';
            $newcourse->timecreated      = time();
            $newcourse->timemodified     = time();
            $newcourse->requested        = 0;
            $newcourse->enablecompletion = 1;
            $newcourse->completionnotify = 0;
            $newcourse->cacherev         = 0;

            $courseid = $DB->insert_record('course', $newcourse);

            // 2. Tạo section 0 (General)
            $section              = new stdClass();
            $section->course      = $courseid;
            $section->section     = 0;
            $section->name        = '';
            $section->summary     = '';
            $section->summaryformat = FORMAT_HTML;
            $section->sequence    = '';
            $section->visible     = 1;
            $section->availability = null;
            $section->timemodified = time();
            $DB->insert_record('course_sections', $section);

            // 3. Tạo section 1
            $section1              = new stdClass();
            $section1->course      = $courseid;
            $section1->section     = 1;
            $section1->name        = '';
            $section1->summary     = '';
            $section1->summaryformat = FORMAT_HTML;
            $section1->sequence    = '';
            $section1->visible     = 1;
            $section1->availability = null;
            $section1->timemodified = time();
            $DB->insert_record('course_sections', $section1);

            // 4. Course format options (topics)
            $formatopts = [
                ['courseid'=>$courseid,'format'=>'topics','sectionid'=>0,'name'=>'numsections','value'=>1],
                ['courseid'=>$courseid,'format'=>'topics','sectionid'=>0,'name'=>'hiddensections','value'=>1],
                ['courseid'=>$courseid,'format'=>'topics','sectionid'=>0,'name'=>'coursedisplay','value'=>0],
            ];
            foreach ($formatopts as $opt) {
                $fo = (object)$opt;
                $DB->insert_record('course_format_options', $fo);
            }

            $transaction->allow_commit();

            echo "<p class='success'>✅ Đã tạo: <strong>{$cd['icon']} {$cd['fullname']}</strong> → Course ID: <strong>$courseid</strong></p>";
            $created++;

        } catch (Exception $e) {
            $transaction->rollback($e);
            echo "<p class='error'>❌ Lỗi [{$cd['shortname']}]: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    echo '<hr>';
    if ($created > 0) {
        echo "<p class='success'>✅ Đã tạo thành công <strong>$created</strong> khóa học mới!</p>";
    }
    if ($skipped > 0) {
        echo "<p class='warning'>⚠️ Bỏ qua <strong>$skipped</strong> khóa đã tồn tại.</p>";
    }
    if ($created === 0 && $skipped === 0) {
        echo "<p class='error'>❌ Không tạo được khóa học nào. Kiểm tra lỗi ở trên.</p>";
    }

    echo '<a href="?action=check"     class="btn btn-primary">🔍 Kiểm tra DB</a>
          <a href="?action=seed_sv12" class="btn btn-warning">👤 Nạp dữ liệu SV12</a>';
    echo '</div>';
}


// ── ACTION 3: NẠP DỮ LIỆU SV12 ───────────────────────────────
if ($action === 'seed_sv12') {
    echo '<div class="card"><h2>👤 Nạp Dữ liệu Năng lực SV12 (userid=128)</h2>';

    $sv12 = $DB->get_record('user', ['id' => 128]);
    if (!$sv12) {
        echo '<p class="error">❌ Không tìm thấy user id=128!</p>';
        echo '</div></div></body></html>';
        exit;
    }
    echo "<p class='success'>✅ SV12: <strong>{$sv12->firstname} {$sv12->lastname}</strong> ({$sv12->email})</p>";

    // Điểm giả lập theo năng lực thực tế
    // 1=Chưa đạt | 2=Yếu | 3=Trung bình | 4=Khá | 5=Giỏi
    $scores = [
        'CPP_INTRO'     => 5,  // Giỏi
        'CPP_BASICS'    => 5,  // Giỏi
        'CPP_CONTROL'   => 4,  // Khá
        'CPP_LOOPS'     => 4,  // Khá
        'CPP_ARRAYS'    => 3,  // Trung bình
        'CPP_FUNCTIONS' => 4,  // Khá
        'CPP_POINTERS'  => 2,  // Yếu (khó nhất)
        'CPP_STRINGS'   => 4,  // Khá
        'CPP_STRUCTS'   => 3,  // Trung bình
        'CPP_FILES'     => 5,  // Giỏi
    ];
    $labels = [1=>'Chưa đạt',2=>'Yếu',3=>'Trung bình',4=>'Khá',5=>'Giỏi'];
    $colors = [1=>'#c62828',2=>'#e65100',3=>'#f57f17',4=>'#1565c0',5=>'#2e7d32'];

    echo '<table>
    <tr><th>Domain</th><th>Điểm</th><th>Mức độ</th><th>Trạng thái</th></tr>';

    $ok = 0; $fail = 0;
    foreach ($scores as $idnumber => $grade) {
        $comp = $DB->get_record('competency', ['idnumber' => $idnumber]);
        if (!$comp) {
            echo "<tr><td>$idnumber</td><td colspan='2'>Không tìm thấy trong DB</td>
                  <td style='color:#c62828'>❌ Không tìm thấy</td></tr>";
            $fail++; continue;
        }

        // Xoá cũ
        $DB->delete_records('competency_usercomp', ['userid'=>128, 'competencyid'=>$comp->id]);

        // Thêm mới
        $rec                = new stdClass();
        $rec->userid        = 128;
        $rec->competencyid  = $comp->id;
        $rec->status        = 0;
        $rec->reviewerid    = 0;
        $rec->proficiency   = ($grade >= 4) ? 1 : 0;
        $rec->grade         = $grade;
        $rec->timecreated   = time();
        $rec->timemodified  = time();
        $rec->usermodified  = $USER->id;

        try {
            $DB->insert_record('competency_usercomp', $rec);
            $color = $colors[$grade];
            $label = $labels[$grade];
            echo "<tr>
                <td><strong>$idnumber</strong></td>
                <td style='text-align:center;font-weight:bold;color:$color'>$grade/5</td>
                <td style='color:$color'>$label</td>
                <td style='color:#2e7d32'>✅ Đã nạp</td>
            </tr>";
            $ok++;
        } catch (Exception $e) {
            echo "<tr><td>$idnumber</td><td colspan='2'>" . htmlspecialchars($e->getMessage()) . "</td>
                  <td style='color:#c62828'>❌ Lỗi</td></tr>";
            $fail++;
        }
    }
    echo '</table>';
    echo "<p class='success'>✅ Thành công: <strong>$ok</strong> năng lực</p>";
    if ($fail) echo "<p class='error'>❌ Lỗi: <strong>$fail</strong></p>";

    echo '<a href="?action=check_sv12" class="btn btn-primary">📊 Xem kết quả</a>';
    echo '</div>';
}

// ── ACTION 4: XEM NĂNG LỰC SV12 ──────────────────────────────
if ($action === 'check_sv12') {
    echo '<div class="card"><h2>📊 Năng lực SV12 (userid=128)</h2>';

    $order = ['CPP_INTRO','CPP_BASICS','CPP_CONTROL','CPP_LOOPS','CPP_ARRAYS',
              'CPP_FUNCTIONS','CPP_POINTERS','CPP_STRINGS','CPP_STRUCTS','CPP_FILES'];
    $names = ['CPP_INTRO'=>'Giới thiệu & Cú pháp cơ bản','CPP_BASICS'=>'Biến & Kiểu dữ liệu',
              'CPP_CONTROL'=>'Cấu trúc điều kiện','CPP_LOOPS'=>'Vòng lặp','CPP_ARRAYS'=>'Mảng',
              'CPP_FUNCTIONS'=>'Hàm','CPP_POINTERS'=>'Con trỏ','CPP_STRINGS'=>'Chuỗi ký tự',
              'CPP_STRUCTS'=>'Struct','CPP_FILES'=>'Thao tác tập tin'];
    $labels = [1=>'Chưa đạt',2=>'Yếu',3=>'Trung bình',4=>'Khá',5=>'Giỏi'];
    $colors = [1=>'#c62828',2=>'#e65100',3=>'#f57f17',4=>'#1565c0',5=>'#2e7d32'];

    echo '<table><tr><th>Domain</th><th>Tên năng lực</th><th>Điểm</th><th>Mức độ</th><th>Tiến độ</th></tr>';

    $total = 0; $cnt = 0;
    foreach ($order as $id) {
        $comp = $DB->get_record('competency', ['idnumber' => $id]);
        if (!$comp) continue;
        $uc    = $DB->get_record('competency_usercomp', ['userid'=>128,'competencyid'=>$comp->id]);
        $grade = $uc ? (int)$uc->grade : 0;
        $pct   = $grade * 20;
        $label = isset($labels[$grade]) ? $labels[$grade] : 'Chưa có';
        $color = isset($colors[$grade]) ? $colors[$grade] : '#ccc';
        $bar   = '<div style="background:#eee;border-radius:4px;height:14px;width:150px">
                    <div style="background:'.$color.';width:'.$pct.'%;height:14px;border-radius:4px;
                                display:flex;align-items:center;padding-left:4px;
                                color:white;font-size:10px;font-weight:bold">'.
                    ($grade?"$grade/5":'').'</div></div>';
        echo "<tr>
            <td><strong>$id</strong></td>
            <td>{$names[$id]}</td>
            <td style='text-align:center;font-weight:bold;color:$color'>$grade/5</td>
            <td style='color:$color'>$label</td>
            <td>$bar</td>
        </tr>";
        $total += $grade; $cnt++;
    }
    echo '</table>';
    if ($cnt) {
        $avg = round($total / $cnt, 2);
        $pct = round($avg / 5 * 100);
        echo "<p class='info'>📈 Điểm TB: <strong>$avg/5</strong> ($pct%)</p>";
    } else {
        echo "<p class='warning'>⚠️ SV12 chưa có dữ liệu! Hãy nạp dữ liệu trước.</p>";
    }
    echo '<a href="?action=seed_sv12" class="btn btn-warning">👤 Nạp lại</a>';
    echo '</div>';
}

echo '</div></body></html>';
