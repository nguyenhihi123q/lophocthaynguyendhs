<?php
// This file is part of Moodle - http://moodle.org/
//
// Script to create sample courses for the LMS
// Run from CLI: php admin/cli/create_courses.php

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/clilib.php');

// Get the default category (usually category 1)
$category = $DB->get_record('course_categories', array('id' => 1));
if (!$category) {
    // Create a default category if it doesn't exist
    $category = core_course_category::create(array(
        'name' => 'Các môn học',
        'description' => 'Danh mục các môn học chính',
        'visible' => 1
    ));
    $categoryid = $category->id;
} else {
    $categoryid = $category->id;
}

// Define the courses to create
$courses = array(
    array(
        'fullname' => 'Tin Học',
        'shortname' => 'TINHOC',
        'summary' => '<p>Khóa học Tin Học cung cấp kiến thức về công nghệ thông tin, lập trình cơ bản, và ứng dụng máy tính trong học tập và cuộc sống.</p>
        <ul>
            <li>Kiến thức cơ bản về máy tính</li>
            <li>Lập trình cơ bản</li>
            <li>Ứng dụng văn phòng</li>
            <li>An toàn thông tin</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
    array(
        'fullname' => 'Sinh Học',
        'shortname' => 'SINHHOC',
        'summary' => '<p>Khóa học Sinh Học khám phá thế giới sống từ cấp độ tế bào đến hệ sinh thái, giúp học sinh hiểu về sự sống và các quá trình sinh học.</p>
        <ul>
            <li>Tế bào học</li>
            <li>Di truyền học</li>
            <li>Sinh thái học</li>
            <li>Tiến hóa</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
    array(
        'fullname' => 'Toán Học',
        'shortname' => 'TOANHOC',
        'summary' => '<p>Khóa học Toán Học phát triển tư duy logic và kỹ năng giải quyết vấn đề thông qua các chủ đề từ đại số đến giải tích.</p>
        <ul>
            <li>Đại số</li>
            <li>Hình học</li>
            <li>Giải tích</li>
            <li>Xác suất thống kê</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
    array(
        'fullname' => 'Vật Lý',
        'shortname' => 'VATLY',
        'summary' => '<p>Khóa học Vật Lý giúp học sinh hiểu các quy luật tự nhiên từ cơ học, điện từ đến vật lý hiện đại.</p>
        <ul>
            <li>Cơ học</li>
            <li>Nhiệt học</li>
            <li>Điện từ học</li>
            <li>Quang học</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
    array(
        'fullname' => 'Hóa Học',
        'shortname' => 'HOAHOC',
        'summary' => '<p>Khóa học Hóa Học khám phá thế giới phân tử và các phản ứng hóa học, từ vô cơ đến hữu cơ.</p>
        <ul>
            <li>Hóa học đại cương</li>
            <li>Hóa vô cơ</li>
            <li>Hóa hữu cơ</li>
            <li>Hóa học ứng dụng</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
    array(
        'fullname' => 'Ngữ Văn',
        'shortname' => 'NGUVAN',
        'summary' => '<p>Khóa học Ngữ Văn phát triển kỹ năng đọc hiểu, viết và cảm thụ văn học thông qua các tác phẩm văn học Việt Nam và thế giới.</p>
        <ul>
            <li>Văn học dân gian</li>
            <li>Văn học trung đại</li>
            <li>Văn học hiện đại</li>
            <li>Làm văn</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
    array(
        'fullname' => 'Lịch Sử',
        'shortname' => 'LICHSU',
        'summary' => '<p>Khóa học Lịch Sử đưa học sinh khám phá quá khứ, từ lịch sử Việt Nam đến lịch sử thế giới.</p>
        <ul>
            <li>Lịch sử Việt Nam</li>
            <li>Lịch sử thế giới cổ đại</li>
            <li>Lịch sử thế giới cận hiện đại</li>
            <li>Lịch sử địa phương</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
    array(
        'fullname' => 'Địa Lý',
        'shortname' => 'DIALY',
        'summary' => '<p>Khóa học Địa Lý giúp học sinh hiểu về Trái Đất, các hiện tượng tự nhiên và hoạt động kinh tế - xã hội của con người.</p>
        <ul>
            <li>Địa lý tự nhiên</li>
            <li>Địa lý kinh tế - xã hội</li>
            <li>Địa lý Việt Nam</li>
            <li>Địa lý thế giới</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
    array(
        'fullname' => 'Tiếng Anh',
        'shortname' => 'TIENGANH',
        'summary' => '<p>Khóa học Tiếng Anh phát triển 4 kỹ năng: Nghe, Nói, Đọc, Viết để giao tiếp hiệu quả bằng tiếng Anh.</p>
        <ul>
            <li>Ngữ pháp</li>
            <li>Từ vựng</li>
            <li>Kỹ năng giao tiếp</li>
            <li>Luyện thi</li>
        </ul>',
        'summaryformat' => FORMAT_HTML,
    ),
);

echo "===========================================\n";
echo "  TẠO CÁC KHÓA HỌC MẪU CHO LMS\n";
echo "===========================================\n\n";

$created = 0;
$skipped = 0;

foreach ($courses as $coursedata) {
    // Check if course already exists
    $existing = $DB->get_record('course', array('shortname' => $coursedata['shortname']));

    if ($existing) {
        echo "⏭️  Bỏ qua: {$coursedata['fullname']} (đã tồn tại)\n";
        $skipped++;
        continue;
    }

    // Set default course settings
    $coursedata['category'] = $categoryid;
    $coursedata['format'] = 'topics';
    $coursedata['numsections'] = 10;
    $coursedata['visible'] = 1;
    $coursedata['startdate'] = time();
    $coursedata['enddate'] = strtotime('+1 year');
    $coursedata['enablecompletion'] = 1;
    $coursedata['showgrades'] = 1;
    $coursedata['newsitems'] = 5;
    $coursedata['showreports'] = 1;

    try {
        $course = create_course((object) $coursedata);
        echo "✅ Đã tạo: {$coursedata['fullname']} (ID: {$course->id})\n";
        $created++;
    } catch (Exception $e) {
        echo "❌ Lỗi khi tạo {$coursedata['fullname']}: " . $e->getMessage() . "\n";
    }
}

echo "\n===========================================\n";
echo "  KẾT QUẢ\n";
echo "===========================================\n";
echo "✅ Đã tạo: $created khóa học\n";
echo "⏭️  Bỏ qua: $skipped khóa học (đã tồn tại)\n";
echo "\n📝 Ghi chú: Bạn có thể thêm ảnh cho mỗi khóa học tại:\n";
echo "   Site Administration → Courses → Manage courses and categories\n";
echo "   Sau đó chọn khóa học → Edit settings → Course image\n";
echo "\n";
