<?php
// FILE: sinh_sql_hang_loat.php
// PHIÊN BẢN: V3.0 - FIX LỖI BACKSLASH SQL
// DỮ LIỆU: 6 BÀI PHẦN 1 (Đã fix lỗi cú pháp)

define('CLI_SCRIPT', false);
require(__DIR__ . '/config.php');

// Tắt lỗi hiển thị
error_reporting(0);
ini_set('display_errors', 0);
@set_time_limit(0);

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

// ============================================================================
// 👇 HÀM XỬ LÝ CHUỖI AN TOÀN CHO SQL (QUAN TRỌNG)
// ============================================================================
function sql_safe($str) {
    // Bước 1: Xử lý dấu gạch chéo ngược trước ( \ thành \\ )
    // Nếu không làm bước này, \ sẽ escape ký tự tiếp theo và gây lỗi cú pháp
    $str = str_replace('\\', '\\\\', $str);
    
    // Bước 2: Xử lý dấu nháy đơn ( ' thành \' )
    $str = str_replace("'", "\'", $str);
    
    return $str;
}

// ============================================================================
// 👇 DỮ LIỆU CÂU HỎI (6 BÀI PHẦN 1)
// ============================================================================
$DATA_INPUT = [
    // BÀI 100
    "bài test bài Bài 100 : Khái niệm về tập tin" => [
        [
            'q' => 'Tại sao chúng ta cần sử dụng Tập tin (File) trong lập trình?', 
            'as' => [
                'Để làm đẹp giao diện', 
                'Để lưu trữ dữ liệu lâu dài (Persistence) ngay cả khi tắt chương trình', 
                'Để tăng tốc độ CPU', 
                'Để xóa bộ nhớ RAM'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Thư viện chuẩn nào trong C++ cung cấp các lớp để thao tác với tập tin?', 
            'as' => ['<iostream>', '<fstream>', '<stdio.h>', '<file.h>'], 
            'ok' => 1
        ],
        [
            'q' => 'Sự khác biệt chính giữa Tập tin văn bản (Text file) và Tập tin nhị phân (Binary file) là gì?', 
            'as' => [
                'Text file dành cho người đọc (human-readable), Binary file dành cho máy đọc (hiệu quả hơn về dung lượng/tốc độ)', 
                'Binary file chỉ chứa số 0 và 1', 
                'Text file không lưu được số', 
                'Không có sự khác biệt'
            ], 
            'ok' => 0
        ],
        [
            'q' => 'Lớp <code>ifstream</code> được dùng để làm gì?', 
            'as' => [
                'Ghi dữ liệu vào file (Output)', 
                'Đọc dữ liệu từ file (Input)', 
                'Cả đọc và ghi', 
                'Tạo thư mục'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Lớp <code>ofstream</code> được dùng để làm gì?', 
            'as' => [
                'Ghi dữ liệu vào file (Output)', 
                'Đọc dữ liệu từ file', 
                'Xóa file', 
                'Đổi tên file'
            ], 
            'ok' => 0
        ],
        [
            'q' => 'Để thao tác vừa đọc vừa ghi trên cùng một file, ta dùng lớp nào?', 
            'as' => ['ifstream', 'ofstream', 'fstream', 'iostream'], 
            'ok' => 2
        ],
        [
            'q' => 'Khái niệm "Con trỏ tập tin" (File Pointer/Cursor) là gì?', 
            'as' => [
                'Con trỏ chuột trên màn hình', 
                'Vị trí hiện tại trong file nơi thao tác đọc/ghi tiếp theo sẽ diễn ra', 
                'Địa chỉ file trên ổ cứng', 
                'Tên file'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'EOF (End Of File) có ý nghĩa gì?', 
            'as' => [
                'Lỗi file', 
                'Dấu hiệu báo kết thúc tập tin (không còn dữ liệu để đọc)', 
                'Tên một hàm', 
                'Ký tự xuống dòng'
            ], 
            'ok' => 1
        ]
    ],

    // BÀI 101
    "bài test bài Bài 101 : cách ghi tập tin text file" => [
        [
            'q' => 'Để mở một file để ghi, ta dùng hàm thành viên nào?', 
            'as' => ['start()', 'open()', 'create()', 'write()'], 
            'ok' => 1
        ],
        [
            'q' => 'Nếu mở file bằng <code>ofstream</code> mà file đó chưa tồn tại, điều gì sẽ xảy ra?', 
            'as' => [
                'Báo lỗi Runtime', 
                'Chương trình tự động tạo file mới', 
                'Không làm gì cả', 
                'Máy tính bị treo'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Chế độ mở file <code>ios::out</code> mặc định sẽ làm gì với nội dung cũ của file?', 
            'as' => [
                'Giữ nguyên và ghi tiếp', 
                'Xóa sạch nội dung cũ (Truncate) và ghi mới từ đầu', 
                'Báo lỗi nếu file đã có dữ liệu', 
                'Ghi chèn vào giữa'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Để ghi nối tiếp vào cuối file (Append) mà không xóa dữ liệu cũ, ta dùng chế độ nào?', 
            'as' => ['ios::app', 'ios::ate', 'ios::trunc', 'ios::end'], 
            'ok' => 0
        ],
        [
            'q' => 'Toán tử nào được dùng để đẩy dữ liệu vào đối tượng file (ghi file)?', 
            'as' => ['>>', '<<', '==', '='], 
            'ok' => 1
        ],
        [
            'q' => 'Sau khi thao tác xong với file, lệnh quan trọng nào BẮT BUỘC phải gọi để giải phóng tài nguyên?', 
            'as' => ['file.stop();', 'file.close();', 'file.delete();', 'file.end();'], 
            'ok' => 1
        ],
        [
            'q' => 'Hàm <code>is_open()</code> dùng để làm gì?', 
            'as' => [
                'Mở file', 
                'Kiểm tra xem file có mở thành công hay không', 
                'Đóng file', 
                'Kiểm tra file rỗng'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Đường dẫn file trong Windows thường dùng dấu `\`, trong chuỗi C++ ta phải viết thế nào?', 
            'as' => [
                'Viết 1 dấu `\`', 
                'Viết 2 dấu `\\` (Escape character)', 
                'Dùng dấu `/`', 
                'Cả B và C đều được'
            ], 
            'ok' => 3
        ]
    ],

    // BÀI 102
    "bài test bài Bài 102 : Cách đọc tập tin text file" => [
        [
            'q' => 'Nếu mở file bằng <code>ifstream</code> để đọc mà file không tồn tại, hàm <code>open()</code> sẽ thế nào?', 
            'as' => [
                'Tạo file mới', 
                'Báo lỗi (Fail) và không mở được', 
                'Tự động tìm file khác', 
                'Crash chương trình'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Toán tử nào dùng để đọc dữ liệu từ file vào biến?', 
            'as' => ['<<', '>>', '::', '->'], 
            'ok' => 1
        ],
        [
            'q' => 'Lệnh <code>file >> str;</code> sẽ đọc chuỗi ký tự như thế nào?', 
            'as' => [
                'Đọc cả dòng bao gồm khoảng trắng', 
                'Chỉ đọc đến khi gặp khoảng trắng đầu tiên (Space, Tab, Enter)', 
                'Đọc từng ký tự một', 
                'Đọc toàn bộ file'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Để đọc trọn vẹn một dòng văn bản (bao gồm cả khoảng trắng) từ file, ta dùng hàm nào?', 
            'as' => ['cin >> s', 'file.get()', 'getline(file, s)', 'file.read()'], 
            'ok' => 2
        ],
        [
            'q' => 'Vòng lặp chuẩn để đọc hết file text là gì?', 
            'as' => [
                'while (file.open())', 
                'while (!file.eof())', 
                'for (int i=0; i<10; i++)', 
                'do...while'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Hàm <code>file.fail()</code> trả về True khi nào?', 
            'as' => [
                'Khi mở file thành công', 
                'Khi có lỗi xảy ra (ví dụ: mở file không tồn tại, đọc sai kiểu dữ liệu)', 
                'Khi đọc xong file', 
                'Khi đóng file'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Khi đọc file, con trỏ tập tin di chuyển như thế nào?', 
            'as' => [
                'Đứng yên', 
                'Tự động dịch chuyển về phía sau tương ứng với lượng dữ liệu đã đọc', 
                'Nhảy ngẫu nhiên', 
                'Về đầu file'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Nếu file chứa dòng "123 abc", lệnh <code>int n; file >> n;</code> sẽ làm gì?', 
            'as' => [
                'Biến n nhận giá trị 123, con trỏ file dừng trước chữ "abc"', 
                'Báo lỗi vì có chữ', 
                'Đọc hết dòng', 
                'n bằng 0'
            ], 
            'ok' => 0
        ]
    ],

    // BÀI 103
    "bài test bài Bài 103 : Cách ghi cấu trúc xuống tập tin" => [
        [
            'q' => 'Tại sao nên ghi Struct xuống file dưới dạng Nhị phân (Binary) thay vì Text?', 
            'as' => [
                'Để người dùng đọc được', 
                'Để tối ưu dung lượng và tốc độ (ghi nguyên khối nhớ), không cần ép kiểu qua lại', 
                'Vì Text không lưu được Struct', 
                'Để mã hóa dữ liệu'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Chế độ mở file nào bắt buộc phải có khi ghi file nhị phân?', 
            'as' => [
                'ios::bin', 
                'ios::binary', 
                'ios::text', 
                'ios::struct'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Hàm nào dùng để ghi một khối dữ liệu nhị phân?', 
            'as' => ['put()', 'write()', 'print()', '<<'], 
            'ok' => 1
        ],
        [
            'q' => 'Tham số đầu tiên của hàm <code>write()</code> yêu cầu kiểu dữ liệu gì?', 
            'as' => ['void*', 'char*', 'int*', 'string'], 
            'ok' => 1
        ],
        [
            'q' => 'Cú pháp ép kiểu con trỏ struct <code>&sv</code> để truyền vào hàm write là gì?', 
            'as' => [
                '(char)sv', 
                '(char*)&sv', 
                '(string)sv', 
                '&sv'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Tham số thứ hai của hàm <code>write()</code> là gì?', 
            'as' => [
                'Tên file', 
                'Số lượng byte cần ghi (thường dùng sizeof)', 
                'Ngày tháng năm', 
                'Kiểu dữ liệu'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Có nên lưu biến con trỏ (pointer) bên trong struct xuống file không?', 
            'as' => [
                'Có, rất tốt', 
                'Không, vì con trỏ chỉ chứa địa chỉ bộ nhớ tạm thời, khi đọc lại địa chỉ đó sẽ vô nghĩa (Garbage)', 
                'Tùy hệ điều hành', 
                'Được nếu dùng text file'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Cú pháp ghi toàn bộ biến struct <code>SinhVien sv</code> xuống file <code>f</code> là?', 
            'as' => [
                'f << sv;', 
                'f.write((char*)&sv, sizeof(SinhVien));', 
                'f.write(sv);', 
                'write(f, sv);'
            ], 
            'ok' => 1
        ]
    ],

    // BÀI 104
    "bài test bài Bài 104 : Cách đọc cấu trúc từ tập tin" => [
        [
            'q' => 'Hàm nào dùng để đọc dữ liệu nhị phân từ file vào biến struct?', 
            'as' => ['get()', 'read()', 'scan()', '>>'], 
            'ok' => 1
        ],
        [
            'q' => 'Quy tắc quan trọng nhất khi đọc file nhị phân struct là gì?', 
            'as' => [
                'Đọc ngẫu nhiên', 
                'Cấu trúc struct khi đọc phải KHỚP HOÀN TOÀN với cấu trúc struct khi ghi', 
                'Tên biến phải giống nhau', 
                'Phải mở bằng Notepad'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Hàm <code>file.read((char*)&sv, sizeof(SinhVien))</code> sẽ làm gì?', 
            'as' => [
                'Đọc một dòng text', 
                'Đọc chính xác số byte của struct SinhVien từ file và đổ vào vùng nhớ của biến sv', 
                'Đọc tên sinh viên', 
                'Tạo file mới'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Làm sao để biết hàm <code>read()</code> đã đọc thành công hay chưa (hoặc đã hết file)?', 
            'as' => [
                'Kiểm tra <code>file.gcount()</code> (số byte đã đọc) hoặc kiểm tra đối tượng file trong điều kiện vòng lặp', 
                'Hàm read trả về int', 
                'Không kiểm tra được', 
                'Dùng cout'
            ], 
            'ok' => 0
        ],
        [
            'q' => 'Nếu dùng <code>read()</code> để đọc file text bình thường thì sao?', 
            'as' => [
                'Không đọc được', 
                'Vẫn đọc được từng byte nhưng dữ liệu sẽ không có ý nghĩa cấu trúc (raw bytes)', 
                'Máy báo lỗi', 
                'File bị xóa'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Hàm <code>seekg()</code> dùng để làm gì?', 
            'as' => [
                'Tìm kiếm file', 
                'Di chuyển con trỏ đọc (get pointer) đến vị trí bất kỳ trong file (Random Access)', 
                'Xóa file', 
                'Ghi file'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Để di chuyển con trỏ về đầu file, ta dùng lệnh nào?', 
            'as' => [
                'seekg(0, ios::beg);', 
                'seekg(0, ios::end);', 
                'rewind();', 
                'reset();'
            ], 
            'ok' => 0
        ],
        [
            'q' => 'Khi đọc một mảng struct từ file, ta thường dùng vòng lặp nào?', 
            'as' => [
                'while(file.read(...))', 
                'if(file.open())', 
                'switch(file)', 
                'for(;;)'
            ], 
            'ok' => 0
        ]
    ],

    // TỔNG HỢP PHẦN 10
    "bài test bài Hệ thống kiến thức Phần 10: Thao tác với Tập tin (Files)" => [
        [
            'q' => 'Quy trình chuẩn 3 bước khi làm việc với tập tin là gì?', 
            'as' => [
                'Đọc -> Ghi -> Xóa', 
                'Mở file -> Thao tác (Đọc/Ghi) -> Đóng file', 
                'Tạo -> Sửa -> Lưu', 
                'Khai báo -> Gán -> In'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Tại sao phải đóng file (<code>close()</code>) sau khi sử dụng?', 
            'as' => [
                'Để giải phóng bộ nhớ đệm (buffer) đảm bảo dữ liệu được ghi xuống đĩa và trả lại quyền truy cập cho hệ điều hành', 
                'Không cần đóng cũng được', 
                'Để xóa file', 
                'Để đổi tên file'
            ], 
            'ok' => 0
        ],
        [
            'q' => 'Chế độ <code>ios::trunc</code> có tác dụng gì?', 
            'as' => [
                'Nối thêm dữ liệu', 
                'Cắt bỏ (xóa) toàn bộ nội dung cũ của file khi mở', 
                'Đọc file', 
                'Mở file nhị phân'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Sự khác nhau giữa <code>seekg</code> và <code>seekp</code>?', 
            'as' => [
                'seekg dùng cho luồng đọc (get), seekp dùng cho luồng ghi (put)', 
                'Giống hệt nhau', 
                'seekp dùng cho text, seekg dùng cho binary', 
                'seekg nhanh hơn'
            ], 
            'ok' => 0
        ],
        [
            'q' => 'Hàm <code>tellg()</code> trả về thông tin gì?', 
            'as' => [
                'Tên file', 
                'Vị trí hiện tại của con trỏ đọc (tính bằng byte so với đầu file)', 
                'Dung lượng file', 
                'Thời gian tạo file'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Để kiểm tra file có tồn tại hay không một cách đơn giản nhất?', 
            'as' => [
                'Dùng hàm ifstream open() và kiểm tra if(file)', 
                'Dùng try-catch', 
                'Dùng lệnh system', 
                'Hỏi người dùng'
            ], 
            'ok' => 0
        ],
        [
            'q' => 'Tập tin nhị phân (Binary) thường có đuôi mở rộng là gì?', 
            'as' => [
                '.txt', 
                '.bin, .dat (hoặc bất kỳ đuôi nào, do người lập trình quy định)', 
                '.cpp', 
                '.exe'
            ], 
            'ok' => 1
        ],
        [
            'q' => 'Khi ghi file text, ký tự xuống dòng <code>\n</code> có thể bị hệ điều hành (như Windows) biến đổi thành gì?', 
            'as' => [
                '\r\n (Carriage Return + Line Feed)', 
                '\0', 
                '\t', 
                'Không đổi'
            ], 
            'ok' => 0
        ]
    ]
];

// ============================================================================
// 🤖 MÁY XỬ LÝ HÀNG LOẠT (ENGINE V3.0)
// ============================================================================

$COURSE_ID = 3;
echo $OUTPUT->header();
global $DB, $USER;

$sql_final = "";
$userid = $USER->id;
$now = time();
$course_context = context_course::instance($COURSE_ID);

echo "<h2>🏭 ĐANG SINH SQL - PHIÊN BẢN FIX LỖI BACKSLASH</h2>";

foreach ($DATA_INPUT as $quiz_name => $questions) {
    // 1. Tìm TẤT CẢ các Quiz có tên giống hoặc gần giống (để xử lý vụ trùng lặp ID)
    $quizzes = $DB->get_records_sql("SELECT id, name FROM {quiz} WHERE course = ? AND name LIKE ?", [$COURSE_ID, "%" . $quiz_name . "%"]);

    if (!$quizzes) {
        $sql_final .= "\n-- ⚠️ CẢNH BÁO: Không tìm thấy bài nào tên chứa '$quiz_name'. Sếp check lại DB nhé!\n";
        continue;
    }

    foreach ($quizzes as $quiz) {
        // 2. Chuẩn bị Context
        $cm = get_coursemodule_from_instance('quiz', $quiz->id, $COURSE_ID);
        $mod_context = context_module::instance($cm->id);

        // 3. Header SQL
        $sql_final .= "-- ==================================================\n";
        $sql_final .= "-- ♻️ NẠP BÀI: {$quiz->name} (ID: {$quiz->id})\n";
        $sql_final .= "-- ==================================================\n";
        
        // 4. Xóa cũ
        $sql_final .= "DELETE FROM mdl_quiz_slots WHERE quizid = {$quiz->id};\n";
        $sql_final .= "DELETE FROM mdl_question_categories WHERE name = '{$quiz->name}' AND contextid = {$course_context->id};\n\n";

        // 5. Tạo Category Mới
        $cat_stamp = make_unique_id_code();
        $sql_final .= "INSERT INTO mdl_question_categories (name, contextid, info, infoformat, stamp, parent, sortorder, idnumber) VALUES \n";
        $sql_final .= "('{$quiz->name}', {$course_context->id}, '', 0, '$cat_stamp', 0, 999, NULL);\n";
        $sql_final .= "SET @catid = LAST_INSERT_ID();\n\n";

        // 6. Loop tạo câu hỏi
        $slot = 1;
        foreach ($questions as $d) {
            $q_stamp = make_unique_id_code();
            // ⚠️ FIX QUAN TRỌNG: Dùng hàm sql_safe thay vì str_replace đơn thuần
            $qtext = sql_safe($d['q']);
            
            $sql_final .= "-- Câu $slot\n";
            $sql_final .= "INSERT INTO mdl_question_bank_entries (questioncategoryid, idnumber, ownerid) VALUES (@catid, NULL, $userid);\n";
            $sql_final .= "SET @entryid = LAST_INSERT_ID();\n";
            
            $sql_final .= "INSERT INTO mdl_question (parent, name, questiontext, questiontextformat, generalfeedback, generalfeedbackformat, defaultmark, penalty, qtype, length, stamp, timecreated, timemodified, createdby, modifiedby) VALUES \n";
            $sql_final .= "(0, 'Câu $slot', '$qtext', 1, '', 1, 1.0, 0.3333333, 'multichoice', 1, '$q_stamp', $now, $now, $userid, $userid);\n";
            $sql_final .= "SET @qid = LAST_INSERT_ID();\n";

            $sql_final .= "INSERT INTO mdl_question_versions (questionbankentryid, questionid, version, status) VALUES (@entryid, @qid, 1, 'ready');\n";
            $sql_final .= "INSERT INTO mdl_qtype_multichoice_options (questionid, single, shuffleanswers, answernumbering, shownumcorrect, correctfeedback, correctfeedbackformat, partiallycorrectfeedback, partiallycorrectfeedbackformat, incorrectfeedback, incorrectfeedbackformat) VALUES \n";
            $sql_final .= "(@qid, 1, 1, 'abc', 1, '', 1, '', 1, '', 1);\n";

            foreach ($d['as'] as $idx => $ans) {
                // ⚠️ FIX QUAN TRỌNG: Dùng hàm sql_safe
                $ans_text = sql_safe($ans);
                $fraction = ($idx == $d['ok']) ? 1.0 : 0.0;
                $sql_final .= "INSERT INTO mdl_question_answers (question, answer, answerformat, fraction, feedback, feedbackformat) VALUES \n";
                $sql_final .= "(@qid, '$ans_text', 1, $fraction, '', 1);\n";
            }

            $sql_final .= "INSERT INTO mdl_quiz_slots (quizid, slot, page, requireprevious, maxmark) VALUES \n";
            $sql_final .= "({$quiz->id}, $slot, $slot, 0, 1.0);\n";
            $sql_final .= "SET @slotid = LAST_INSERT_ID();\n";
            $sql_final .= "INSERT INTO mdl_question_references (usingcontextid, component, questionarea, itemid, questionbankentryid, version) VALUES \n";
            $sql_final .= "({$mod_context->id}, 'mod_quiz', 'slot', @slotid, @entryid, NULL);\n\n";

            $slot++;
        }

        // 7. Cập nhật điểm tổng
        $total = count($questions) * 1.0;
        $sql_final .= "UPDATE mdl_quiz SET sumgrades = $total WHERE id = {$quiz->id};\n\n";
    }
}

echo "<h3>✅ ĐÃ SINH SQL THÀNH CÔNG (PHIÊN BẢN FIX LỖI BACKSLASH)</h3>";
echo "<p>Sếp copy và chạy trong phpMyAdmin nhé:</p>";
echo "<textarea style='width:100%; height:600px; font-family:monospace; background:#e6fffa; padding:10px; border:2px solid green;' onclick='this.select()'>";
echo $sql_final;
echo "</textarea>";

echo $OUTPUT->footer();