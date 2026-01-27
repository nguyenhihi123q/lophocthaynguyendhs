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
    // ======================================================================
    // 🔽 CHƯƠNG 9: KIỂU DỮ LIỆU CẤU TRÚC (STRUCT)
    // ======================================================================

    // --- BÀI 58 (Bài 91): Khái niệm và khai báo cấu trúc ---
    "bài test bài Bài 91 : Khái niệm và cách khai báo cấu trúc" => [
        [
            'q' => 'Struct (Cấu trúc) trong C++ dùng để làm gì?',
            'as' => [
                'Gom nhóm các biến có kiểu dữ liệu khác nhau thành một kiểu dữ liệu mới',
                'Tạo vòng lặp',
                'Tạo mảng các số nguyên',
                'Định nghĩa hàm'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Từ khóa nào dùng để định nghĩa một cấu trúc?',
            'as' => ['class', 'struct', 'object', 'record'],
            'ok' => 2
        ],
        [
            'q' => 'Sau dấu ngoặc nhọn kết thúc định nghĩa struct `};` bắt buộc phải có gì?',
            'as' => ['Dấu chấm phẩy (;)', 'Dấu phẩy (,)', 'Không cần gì cả', 'Hàm main'],
            'ok' => 1
        ],
        [
            'q' => 'Các biến bên trong struct được gọi là gì?',
            'as' => ['Biến toàn cục', 'Thành viên (Member variables / Fields)', 'Tham số', 'Hằng số'],
            'ok' => 2
        ],
        [
            'q' => 'Khai báo `struct Point { int x; int y; };` thì `sizeof(Point)` thường là bao nhiêu (trên máy 32/64-bit chuẩn)?',
            'as' => ['4 bytes', '8 bytes (4+4)', '2 bytes', '16 bytes'],
            'ok' => 2
        ],
        [
            'q' => 'Struct khác Mảng (Array) ở điểm cơ bản nào?',
            'as' => [
                'Mảng chứa các phần tử cùng kiểu; Struct chứa các thành viên có thể khác kiểu',
                'Mảng kích thước động; Struct kích thước tĩnh',
                'Struct không lưu được số',
                'Không khác nhau'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Có thể khai báo struct lồng nhau (struct trong struct) không?',
            'as' => ['Có', 'Không', 'Chỉ được 1 cấp', 'Tùy trình biên dịch'],
            'ok' => 1
        ],
        [
            'q' => 'Struct trong C++ khác gì struct trong C?',
            'as' => [
                'Giống hệt nhau',
                'Struct trong C++ có thể chứa hàm (method), constructor, quyền truy cập (public/private) gần giống Class',
                'Struct C++ yếu hơn',
                'Struct C++ không dùng được con trỏ'
            ],
            'ok' => 2
        ]
    ],

    // --- BÀI 59 (Bài 92): Truy cập thành viên cấu trúc ---
    "bài test bài Bài 92 : Truy cập các thành viên của biến cấu trúc" => [
        [
            'q' => 'Toán tử nào dùng để truy cập thành viên của một biến struct thông thường?',
            'as' => ['-> (mũi tên)', '. (dấu chấm)', ':: (phạm vi)', ': (hai chấm)'],
            'ok' => 2
        ],
        [
            'q' => 'Nếu có `Point p;` với thành viên `x`, cách truy cập đúng là?',
            'as' => ['p->x', 'p.x', 'p:x', 'x(p)'],
            'ok' => 2
        ],
        [
            'q' => 'Dữ liệu của các thành viên trong struct được lưu trữ thế nào trong bộ nhớ?',
            'as' => [
                'Rời rạc ngẫu nhiên',
                'Sắp xếp liền kề nhau theo thứ tự khai báo (có thể có padding)',
                'Lưu trên file',
                'Lưu ngược thứ tự'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Có thể dùng `cin` để nhập trực tiếp cho cả biến struct (`cin >> p;`) mặc định không?',
            'as' => [
                'Có',
                'Không, phải nhập từng thành viên (`cin >> p.x >> p.y`) hoặc nạp chồng toán tử',
                'Được nếu struct nhỏ',
                'Chỉ được dùng scanf'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Khởi tạo struct nhanh bằng danh sách khởi tạo (Initializer list) như thế nào?',
            'as' => ['Point p = (1, 2);', 'Point p = {1, 2};', 'Point p = [1, 2];', 'Point p = 1, 2;'],
            'ok' => 2
        ],
        [
            'q' => 'Thành viên của struct có thể là một mảng không?',
            'as' => ['Có', 'Không', 'Chỉ mảng ký tự', 'Chỉ mảng số nguyên'],
            'ok' => 1
        ],
        [
            'q' => 'Padding (đệm bộ nhớ) trong struct dùng để làm gì?',
            'as' => [
                'Tăng dung lượng file',
                'Căn chỉnh bộ nhớ (Memory Alignment) giúp CPU truy xuất nhanh hơn',
                'Lưu trữ dữ liệu rác',
                'Bảo mật thông tin'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Nếu `struct A { int id; };`, `A a;` thì giá trị `a.id` khi chưa khởi tạo là gì?',
            'as' => ['0', 'Rác (giá trị ngẫu nhiên)', 'Null', 'Lỗi biên dịch'],
            'ok' => 2
        ]
    ],

    // --- BÀI 60 (Bài 93): Lệnh gán cấu trúc ---
    "bài test bài Bài 93 : Lệnh gán cấu trúc" => [
        [
            'q' => 'Phép gán `p1 = p2;` (cùng kiểu struct) thực hiện điều gì?',
            'as' => [
                'Báo lỗi',
                'Sao chép địa chỉ',
                'Sao chép giá trị từng thành viên của p2 sang p1 (Member-wise copy)',
                'Di chuyển dữ liệu'
            ],
            'ok' => 3
        ],
        [
            'q' => 'Toán tử so sánh `p1 == p2` có mặc định dùng được cho struct không?',
            'as' => [
                'Có',
                'Không, C++ không hỗ trợ so sánh struct mặc định, phải tự viết hàm hoặc nạp chồng toán tử',
                'Chỉ so sánh được thành viên đầu tiên',
                'Được nếu struct rỗng'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Khi gán struct chứa con trỏ (`char *name`), phép gán mặc định `=` sẽ gây ra vấn đề gì?',
            'as' => [
                'Không có vấn đề gì',
                'Sao chép nông (Shallow copy) - cả 2 struct cùng trỏ vào 1 vùng nhớ, dễ lỗi khi giải phóng',
                'Sao chép sâu (Deep copy)',
                'Con trỏ bị NULL'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Để sao chép sâu (Deep copy) cho struct chứa con trỏ, ta phải làm gì?',
            'as' => [
                'Dùng phép gán mặc định',
                'Tự viết hàm gán/copy constructor để cấp phát bộ nhớ mới và sao chép dữ liệu',
                'Dùng hàm memcpy',
                'Dùng strcpy'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Có thể gán struct này cho struct khác kiểu không?',
            'as' => ['Có', 'Không', 'Được nếu cùng kích thước', 'Được nếu ép kiểu'],
            'ok' => 2
        ],
        [
            'q' => 'Hàm `memcpy(&p1, &p2, sizeof(Point))` tương đương với lệnh nào?',
            'as' => ['p1 == p2', 'p1 = p2 (về mặt dữ liệu nhị phân)', 'cin >> p1', 'cout << p2'],
            'ok' => 2
        ],
        [
            'q' => 'Khi truyền struct vào hàm theo tham trị (Value), điều gì xảy ra?',
            'as' => [
                'Một bản sao của struct được tạo ra (tốn bộ nhớ và thời gian copy)',
                'Hàm dùng trực tiếp biến gốc',
                'Hàm nhận con trỏ',
                'Lỗi'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Để tránh sao chép struct lớn khi truyền vào hàm, ta nên dùng cách nào?',
            'as' => [
                'Truyền tham biến (Reference) hoặc con trỏ (thường dùng `const &` nếu chỉ đọc)',
                'Dùng biến toàn cục',
                'Chia nhỏ struct',
                'Không truyền vào hàm'
            ],
            'ok' => 1
        ]
    ],

    // --- BÀI 61 (Bài 94): Mảng cấu trúc ---
    "bài test bài Bài 94 : Mảng cấu trúc" => [
        [
            'q' => 'Mảng cấu trúc (Array of Structures) là gì?',
            'as' => [
                'Một struct chứa mảng',
                'Một mảng mà mỗi phần tử là một biến struct',
                'Mảng 2 chiều',
                'Danh sách liên kết'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Khai báo `Student list[50];` tạo ra gì?',
            'as' => ['50 biến kiểu int', '50 biến kiểu Student', '1 biến Student có kích thước 50', 'Lỗi cú pháp'],
            'ok' => 2
        ],
        [
            'q' => 'Để truy cập thành viên `score` của sinh viên thứ `i` trong mảng `list`, ta viết?',
            'as' => ['list.score[i]', 'list[i]->score', 'list[i].score', 'list.i.score'],
            'ok' => 3
        ],
        [
            'q' => 'Cách khởi tạo mảng struct nào đúng?',
            'as' => [
                'Student s[] = {{1, "A"}, {2, "B"}};',
                'Student s = {1, "A"};',
                'Student s[] = (1, "A");',
                'Student s[] = [1, 2];'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Khi sắp xếp mảng cấu trúc (ví dụ theo điểm), ta hoán đổi (swap) cái gì?',
            'as' => [
                'Chỉ hoán đổi điểm số',
                'Hoán đổi toàn bộ biến struct (toàn bộ thông tin của phần tử đó)',
                'Hoán đổi tên',
                'Không hoán đổi được'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Để duyệt qua mảng cấu trúc, ta thường dùng vòng lặp nào?',
            'as' => ['if', 'switch', 'for (int i=0; i<n; i++)', 'do...while'],
            'ok' => 3
        ],
        [
            'q' => 'Mảng cấu trúc thường được dùng để quản lý dữ liệu dạng nào?',
            'as' => ['Danh sách (ví dụ: Danh sách sinh viên, Danh sách hàng hóa)', 'Ma trận số học', 'Chuỗi ký tự', 'Số đơn lẻ'],
            'ok' => 1
        ],
        [
            'q' => 'Kích thước của mảng `Student s[10]` bằng bao nhiêu?',
            'as' => ['10 bytes', '10 * sizeof(Student)', 'sizeof(Student)', 'Không xác định'],
            'ok' => 2
        ]
    ],

    // --- BÀI 62 (Bài 95): Con trỏ cấu trúc ---
    "bài test bài Bài 95 : Con trỏ cấu trúc" => [
        [
            'q' => 'Con trỏ cấu trúc dùng để làm gì?',
            'as' => ['Lưu giá trị struct', 'Lưu địa chỉ của một biến struct', 'Lưu tên struct', 'Tạo hàm'],
            'ok' => 2
        ],
        [
            'q' => 'Toán tử đặc biệt để truy cập thành viên qua con trỏ struct là gì?',
            'as' => ['. (dấu chấm)', '-> (mũi tên)', '::', '#'],
            'ok' => 2
        ],
        [
            'q' => 'Biểu thức `p->x` tương đương với biểu thức nào sau đây (với p là con trỏ)?',
            'as' => ['(*p).x', '*(p.x)', '&p.x', 'p.x'],
            'ok' => 1
        ],
        [
            'q' => 'Tại sao nên truyền con trỏ struct vào hàm thay vì truyền tham trị?',
            'as' => [
                'Để tránh việc sao chép dữ liệu lớn (tăng hiệu năng) và có thể thay đổi dữ liệu gốc',
                'Để code ngắn hơn',
                'Bắt buộc phải dùng',
                'Con trỏ dễ dùng hơn'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Khai báo `Student *ptr = &s;` đúng hay sai (với s là biến Student)?',
            'as' => ['Đúng', 'Sai', 'Phải dùng malloc', 'Chỉ đúng trong C'],
            'ok' => 1
        ],
        [
            'q' => 'Cấp phát động cho một biến struct dùng lệnh nào trong C++?',
            'as' => ['new Student', 'malloc(Student)', 'create Student', 'alloc Student'],
            'ok' => 1
        ],
        [
            'q' => '`(*p).name` và `*p.name` có giống nhau không?',
            'as' => [
                'Giống nhau',
                'Khác nhau do độ ưu tiên toán tử (`.` cao hơn `*`). `*p.name` sẽ bị hiểu sai.',
                'Đều lỗi',
                'Tùy trình biên dịch'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Khi dùng `new` để cấp phát struct, cần dùng lệnh gì để giải phóng?',
            'as' => ['free', 'delete', 'remove', 'clear'],
            'ok' => 2
        ]
    ],

    // --- BÀI 63: Hệ thống kiến thức Phần 9 ---
    "bài test bài Hệ thống kiến thức Phần 9: Kiểu dữ liệu cấu trúc (Struct)" => [
        [
            'q' => 'Struct là tiền đề của khái niệm nào trong lập trình hướng đối tượng (OOP)?',
            'as' => ['Class (Lớp)', 'Inheritance (Kế thừa)', 'Polymorphism (Đa hình)', 'Template'],
            'ok' => 1
        ],
        [
            'q' => 'Trong C++, sự khác biệt duy nhất về quyền truy cập mặc định giữa `struct` và `class` là gì?',
            'as' => [
                'Struct mặc định là public, Class mặc định là private',
                'Struct mặc định là private, Class mặc định là public',
                'Không khác gì',
                'Struct không có hàm'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Union (Hợp) khác Struct như thế nào?',
            'as' => [
                'Union dùng chung vùng nhớ cho tất cả thành viên (tiết kiệm bộ nhớ), Struct dùng vùng nhớ riêng',
                'Union lớn hơn Struct',
                'Union không dùng được trong C++',
                'Union giống mảng'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Enum (Liệt kê) thường dùng để làm gì khi kết hợp với Struct?',
            'as' => [
                'Định nghĩa các trạng thái, loại (type) rõ ràng hơn thay vì dùng số nguyên',
                'Lưu trữ chuỗi',
                'Tính toán',
                'Tạo vòng lặp'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Bit field trong struct dùng để làm gì?',
            'as' => [
                'Quy định số bit chính xác cho từng thành viên để tiết kiệm bộ nhớ tối đa',
                'Lưu trữ file',
                'Mã hóa dữ liệu',
                'Tăng tốc độ'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Struct có thể chứa hàm (member function) trong C++ không?',
            'as' => ['Có', 'Không', 'Chỉ hàm ảo', 'Chỉ hàm tĩnh'],
            'ok' => 1
        ],
        [
            'q' => 'Làm sao để trả về một struct từ hàm?',
            'as' => ['return ten_bien_struct;', 'Dùng tham biến', 'Dùng con trỏ', 'Tất cả đều được'],
            'ok' => 4
        ],
        [
            'q' => 'Kích thước của struct rỗng (empty struct) trong C++ là bao nhiêu?',
            'as' => ['0 byte', '1 byte (để đảm bảo mỗi object có địa chỉ riêng)', '4 bytes', 'Lỗi biên dịch'],
            'ok' => 2
        ]
    ],

    // ======================================================================
    // 🔽 CHƯƠNG 10: THAO TÁC VỚI TẬP TIN (FILES)
    // ======================================================================

    // --- BÀI 64 (Bài 100): Khái niệm tập tin ---
    "bài test bài Bài 100 : Khái niệm về tập tin" => [
        [
            'q' => 'Tại sao cần dùng Tập tin (File) trong lập trình?',
            'as' => [
                'Để lưu trữ dữ liệu lâu dài (Persistence) ngay cả khi tắt chương trình',
                'Để làm đẹp giao diện',
                'Để tăng tốc CPU',
                'Để xóa RAM'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Thư viện nào trong C++ dùng để thao tác file?',
            'as' => ['<iostream>', '<fstream>', '<stdio.h>', '<file.h>'],
            'ok' => 2
        ],
        [
            'q' => 'Lớp `ofstream` dùng để làm gì?',
            'as' => ['Đọc file', 'Ghi file (Output File Stream)', 'Vừa đọc vừa ghi', 'Tạo thư mục'],
            'ok' => 2
        ],
        [
            'q' => 'Lớp `ifstream` dùng để làm gì?',
            'as' => ['Ghi file', 'Đọc file (Input File Stream)', 'Xóa file', 'Copy file'],
            'ok' => 2
        ],
        [
            'q' => 'Sự khác biệt giữa Text file và Binary file?',
            'as' => [
                'Text file người đọc được, Binary file máy đọc hiệu quả hơn',
                'Binary file chỉ chứa số 0',
                'Text file không lưu số',
                'Không khác biệt'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Con trỏ tập tin (File Pointer) là gì?',
            'as' => ['Con trỏ chuột', 'Vị trí hiện tại trong file nơi việc đọc/ghi sẽ diễn ra', 'Địa chỉ RAM', 'Tên file'],
            'ok' => 2
        ],
        [
            'q' => 'EOF là viết tắt của gì?',
            'as' => ['End Of File', 'Error Of File', 'Exit On Fail', 'End Of Function'],
            'ok' => 1
        ],
        [
            'q' => 'Để thao tác vừa đọc vừa ghi, ta dùng lớp nào?',
            'as' => ['ifstream', 'ofstream', 'fstream', 'iostream'],
            'ok' => 3
        ]
    ],

    // --- BÀI 65 (Bài 101): Ghi file text ---
    "bài test bài Bài 101 : cách ghi tập tin text file" => [
        [
            'q' => 'Để mở file ghi, ta dùng hàm nào?',
            'as' => ['start()', 'open()', 'create()', 'write()'],
            'ok' => 2
        ],
        [
            'q' => 'Nếu mở file bằng `ofstream` mà file chưa tồn tại, chuyện gì xảy ra?',
            'as' => ['Báo lỗi', 'Tự động tạo file mới', 'Crash chương trình', 'Không làm gì'],
            'ok' => 2
        ],
        [
            'q' => 'Chế độ `ios::out` (mặc định của ofstream) làm gì với dữ liệu cũ?',
            'as' => ['Giữ nguyên', 'Xóa sạch (Truncate) và ghi mới từ đầu', 'Ghi chèn', 'Báo lỗi'],
            'ok' => 2
        ],
        [
            'q' => 'Để ghi nối tiếp (append) vào cuối file, ta dùng chế độ nào?',
            'as' => ['ios::app', 'ios::ate', 'ios::trunc', 'ios::end'],
            'ok' => 1
        ],
        [
            'q' => 'Toán tử nào dùng để ghi dữ liệu vào đối tượng file?',
            'as' => ['>>', '<<', '==', '='],
            'ok' => 2
        ],
        [
            'q' => 'Sau khi dùng xong file, BẮT BUỘC phải làm gì?',
            'as' => ['file.close()', 'file.stop()', 'file.delete()', 'file.end()'],
            'ok' => 1
        ],
        [
            'q' => 'Hàm `is_open()` dùng để làm gì?',
            'as' => ['Mở file', 'Kiểm tra xem file có mở thành công không', 'Đóng file', 'Xóa file'],
            'ok' => 2
        ],
        [
            'q' => 'Ký tự `\n` khi ghi xuống file text trên Windows có thể biến thành gì?',
            'as' => ['\r\n', '\0', '\t', 'Giữ nguyên'],
            'ok' => 1
        ]
    ],

    // --- BÀI 66 (Bài 102): Đọc file text ---
    "bài test bài Bài 102 : Cách đọc tập tin text file" => [
        [
            'q' => 'Nếu mở file đọc (`ifstream`) mà file không tồn tại, hàm `open()` sẽ thế nào?',
            'as' => ['Tạo file mới', 'Báo lỗi (Fail) - mở không thành công', 'Tự tìm file khác', 'Treo máy'],
            'ok' => 2
        ],
        [
            'q' => 'Toán tử nào dùng để đọc dữ liệu từ file vào biến?',
            'as' => ['<<', '>>', '::', '->'],
            'ok' => 2
        ],
        [
            'q' => 'Lệnh `file >> s` (với s là string) đọc chuỗi như thế nào?',
            'as' => ['Đọc cả dòng', 'Đọc đến khoảng trắng đầu tiên', 'Đọc từng ký tự', 'Đọc hết file'],
            'ok' => 2
        ],
        [
            'q' => 'Để đọc trọn vẹn một dòng (cả khoảng trắng), ta dùng hàm nào?',
            'as' => ['cin >> s', 'file.get()', 'getline(file, s)', 'file.read()'],
            'ok' => 3
        ],
        [
            'q' => 'Vòng lặp chuẩn để đọc hết file là gì?',
            'as' => ['while(!file.eof())', 'while(file >> x)', 'for(;;)', 'do...while'],
            'ok' => 2
        ],
        [
            'q' => 'Hàm `fail()` trả về true khi nào?',
            'as' => ['Mở thành công', 'Có lỗi xảy ra (không mở được, sai kiểu dữ liệu)', 'Đọc xong', 'Đóng file'],
            'ok' => 2
        ],
        [
            'q' => 'Khi đọc file, con trỏ tập tin di chuyển thế nào?',
            'as' => ['Đứng yên', 'Tự động dịch chuyển về sau', 'Nhảy ngẫu nhiên', 'Về đầu'],
            'ok' => 2
        ],
        [
            'q' => 'Nếu file chứa chữ "abc" mà ta dùng `int n; file >> n;` thì sao?',
            'as' => ['Biến n nhận giá trị rác hoặc 0, cờ lỗi (failbit) được bật', 'Tự ép kiểu', 'Bỏ qua chữ', 'Crash'],
            'ok' => 1
        ]
    ],

    // --- BÀI 67 (Bài 103): Ghi file nhị phân (Struct) ---
    "bài test bài Bài 103 : Cách ghi cấu trúc xuống tập tin" => [
        [
            'q' => 'Tại sao nên ghi Struct xuống file nhị phân?',
            'as' => [
                'Để người dùng đọc được',
                'Tối ưu tốc độ và dung lượng, ghi nguyên khối nhớ, không cần ép kiểu text',
                'Bắt buộc',
                'Mã hóa'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Chế độ mở file nào bắt buộc cho file nhị phân?',
            'as' => ['ios::bin', 'ios::binary', 'ios::text', 'ios::struct'],
            'ok' => 2
        ],
        [
            'q' => 'Hàm dùng để ghi nhị phân là?',
            'as' => ['write()', 'put()', '<<', 'print()'],
            'ok' => 1
        ],
        [
            'q' => 'Tham số đầu tiên của `write()` yêu cầu kiểu gì?',
            'as' => ['char*', 'void*', 'int*', 'string'],
            'ok' => 1
        ],
        [
            'q' => 'Cú pháp `write` đúng để ghi struct `sv`?',
            'as' => ['f.write((char*)&sv, sizeof(sv));', 'f << sv;', 'write(sv);', 'f.write(sv);'],
            'ok' => 1
        ],
        [
            'q' => 'Có nên lưu con trỏ trong struct xuống file không?',
            'as' => ['Có', 'Không (vì địa chỉ bộ nhớ sẽ vô nghĩa khi đọc lại)', 'Tùy ý', 'Được nếu dùng binary'],
            'ok' => 2
        ],
        [
            'q' => '`sizeof(SinhVien)` dùng trong hàm write để làm gì?',
            'as' => ['Xác định số byte cần ghi', 'Đặt tên file', 'Kiểm tra lỗi', 'Cấp phát bộ nhớ'],
            'ok' => 1
        ],
        [
            'q' => 'File nhị phân mở bằng Notepad sẽ thấy gì?',
            'as' => ['Văn bản rõ ràng', 'Các ký tự loằng ngoằng không đọc được', 'Số 0101', 'Không mở được'],
            'ok' => 2
        ]
    ],

    // --- BÀI 68 (Bài 104): Đọc file nhị phân (Struct) ---
    "bài test bài Bài 104 : Cách đọc cấu trúc từ tập tin" => [
        [
            'q' => 'Hàm dùng để đọc dữ liệu nhị phân?',
            'as' => ['read()', 'get()', 'scan()', '>>'],
            'ok' => 1
        ],
        [
            'q' => 'Quy tắc quan trọng nhất khi đọc file struct nhị phân?',
            'as' => [
                'Đọc ngẫu nhiên',
                'Cấu trúc struct khi đọc phải KHỚP HOÀN TOÀN với cấu trúc khi ghi',
                'Tên biến phải giống',
                'Phải mở text mode'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Hàm `file.read((char*)&sv, sizeof(SinhVien))` làm gì?',
            'as' => [
                'Đọc 1 dòng',
                'Đọc chính xác số byte của struct từ file đổ vào vùng nhớ biến sv',
                'Tạo file mới',
                'Đọc tên'
            ],
            'ok' => 2
        ],
        [
            'q' => 'Hàm `seekg()` dùng để làm gì?',
            'as' => ['Tìm kiếm file', 'Di chuyển con trỏ đọc đến vị trí bất kỳ (Random Access)', 'Xóa file', 'Ghi file'],
            'ok' => 2
        ],
        [
            'q' => '`seekg(0, ios::end)` di chuyển con trỏ đi đâu?',
            'as' => ['Về đầu file', 'Về cuối file', 'Về giữa file', 'Không di chuyển'],
            'ok' => 2
        ],
        [
            'q' => 'Hàm `tellg()` trả về gì?',
            'as' => ['Tên file', 'Vị trí hiện tại của con trỏ đọc (byte)', 'Dung lượng đĩa', 'Thời gian'],
            'ok' => 2
        ],
        [
            'q' => 'Để tính kích thước file, ta thường dùng combo nào?',
            'as' => ['seekg đến cuối rồi dùng tellg', 'sizeof(file)', 'len(file)', 'đếm từng dòng'],
            'ok' => 1
        ],
        [
            'q' => 'Nếu đọc file nhị phân bằng chế độ text (`>>`), kết quả thế nào?',
            'as' => ['Đúng', 'Sai lệch do cơ chế xử lý ký tự xuống dòng/khoảng trắng', 'Máy treo', 'File bị xóa'],
            'ok' => 2
        ]
    ],

    // --- BÀI 69: Hệ thống kiến thức Phần 10 ---
    "bài test bài Hệ thống kiến thức Phần 10: Thao tác với Tập tin (Files)" => [
        [
            'q' => 'Quy trình 3 bước chuẩn với file?',
            'as' => ['Đọc -> Ghi -> Xóa', 'Mở -> Thao tác -> Đóng', 'Tạo -> Sửa -> Lưu', 'Khai báo -> Gán -> In'],
            'ok' => 2
        ],
        [
            'q' => 'Tại sao phải đóng file `close()`?',
            'as' => [
                'Để giải phóng buffer, đảm bảo dữ liệu ghi xuống đĩa, trả quyền truy cập cho OS',
                'Không cần đóng',
                'Để xóa file',
                'Để đổi tên'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Chế độ `ios::trunc` có tác dụng gì?',
            'as' => ['Nối thêm', 'Cắt bỏ (xóa) nội dung cũ khi mở', 'Đọc file', 'Mở binary'],
            'ok' => 2
        ],
        [
            'q' => 'Sự khác nhau giữa `seekg` và `seekp`?',
            'as' => [
                'seekg cho luồng đọc (get), seekp cho luồng ghi (put)',
                'Giống nhau',
                'seekp cho text',
                'seekg nhanh hơn'
            ],
            'ok' => 1
        ],
        [
            'q' => 'Tập tin nhị phân thường có đuôi gì?',
            'as' => ['.txt', '.bin, .dat (hoặc tùy ý)', '.cpp', '.exe'],
            'ok' => 2
        ],
        [
            'q' => 'Làm sao kiểm tra file có tồn tại không?',
            'as' => ['Dùng `ifstream.open` rồi check `if(file)`', 'Hỏi người dùng', 'Dùng `system`', 'Try catch'],
            'ok' => 1
        ],
        [
            'q' => 'Lớp `fstream` có thể làm gì?',
            'as' => ['Chỉ đọc', 'Chỉ ghi', 'Cả đọc và ghi', 'Chỉ tạo file'],
            'ok' => 3
        ],
        [
            'q' => 'Khi ghi file text, số nguyên 123 sẽ được lưu thế nào?',
            'as' => ['3 byte mã ASCII của \'1\', \'2\', \'3\'', '4 byte số nguyên', '1 byte', 'Nhị phân'],
            'ok' => 1
        ]
    ] // Kết thúc mảng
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