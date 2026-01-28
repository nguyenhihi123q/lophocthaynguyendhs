# 🎓 Lớp Học Thầy Nguyễn DHS - Moodle LMS

Hệ thống quản lý học tập trực tuyến (LMS) được xây dựng trên nền tảng Moodle 4.5, tùy chỉnh cho việc giảng dạy và học tập của học sinh THPT.

## 📋 Mục lục

- [Tính năng](#-tính-năng)
- [Cài đặt](#-cài-đặt)
- [Plugin Entry Survey](#-plugin-entry-survey)
- [Tùy chỉnh giao diện](#-tùy-chỉnh-giao-diện)
- [Quản trị](#-quản-trị)
- [Cấu trúc thư mục](#-cấu-trúc-thư-mục)

---

## ✨ Tính năng

### 🔹 Plugin Entry Survey (Khảo sát đầu vào)
- 10 câu hỏi khảo sát năng lực và sở thích học sinh
- Tự động chuyển hướng người dùng mới đến trang khảo sát
- Gợi ý khóa học phù hợp dựa trên câu trả lời
- Báo cáo chi tiết và thống kê cho quản trị viên
- Xuất dữ liệu CSV

### 🔹 Giao diện tùy chỉnh
- Theme Moove với màu sắc xanh dương hiện đại
- Dashboard được thiết kế lại với cards và animations
- Trang My Courses với filter và grid view đẹp mắt
- Responsive design cho mobile

### 🔹 Các khóa học
- 9 khóa học chính: Toán, Lý, Hóa, Sinh, Văn, Sử, Địa, Tiếng Anh, Tin Học
- Hệ thống đề xuất thông minh

---

## 🚀 Cài đặt

### Yêu cầu hệ thống
- PHP 8.0 trở lên
- MySQL 5.7 hoặc MariaDB 10.4
- Apache/Nginx web server
- 512MB RAM tối thiểu

### Bước 1: Clone repository

```bash
git clone https://github.com/khoamai291299/lophocthaynguyendhs.git
cd lophocthaynguyendhs
```

### Bước 2: Cấu hình database

Tạo database MySQL và cập nhật file `config.php`:

```php
$CFG->dbtype    = 'mariadb';
$CFG->dbhost    = 'localhost';
$CFG->dbname    = 'ten_database';
$CFG->dbuser    = 'username';
$CFG->dbpass    = 'password';
```

### Bước 3: Cài đặt Moodle

Truy cập `http://localhost/lophocthaynguyendhs` và làm theo hướng dẫn cài đặt.

### Bước 4: Cài đặt plugin Entry Survey

```bash
php admin/cli/upgrade.php --non-interactive --allow-unstable
php admin/cli/purge_caches.php
```

---

## 📝 Plugin Entry Survey

### Mô tả

Plugin khảo sát đầu vào giúp thu thập thông tin về:
- Cấp lớp học sinh (THCS, 10, 11, 12)
- Mục tiêu học tập
- Thời gian rảnh học online
- Nhóm môn tự tin nhất
- Phong cách giải quyết vấn đề
- Trình độ công nghệ
- Loại trí nhớ
- Định hướng nghề nghiệp
- Sở thích
- Phong cách học ưa thích

### Cách hoạt động

1. **Người dùng mới đăng nhập** → Tự động chuyển đến trang khảo sát
2. **Hoàn thành 10 câu hỏi** (chia 3 phần)
3. **Hệ thống phân tích** và tính điểm phù hợp
4. **Hiển thị top 5 khóa học** được đề xuất

### Truy cập

| Trang | URL |
|-------|-----|
| Làm khảo sát | `/local/entry_survey/survey.php` |
| Trang hoàn thành | `/local/entry_survey/complete.php` |
| Báo cáo (Admin) | `/local/entry_survey/report.php` |
| Thống kê (Admin) | `/local/entry_survey/stats.php` |

### Menu Admin

```
Quản trị khu vực → Báo cáo → Khảo sát đầu vào
```

### Cấu trúc database

Bảng `mdl_local_entry_survey_responses`:

| Trường | Kiểu | Mô tả |
|--------|------|-------|
| id | INT | ID tự tăng |
| userid | INT | ID người dùng |
| grade_level | INT | Cấp lớp (1-4) |
| learning_goal | VARCHAR | Mục tiêu học tập |
| time_budget | INT | Thời gian rảnh (1-3) |
| dominant_subject | VARCHAR | Nhóm môn tự tin |
| problem_solving | VARCHAR | Phong cách giải quyết |
| tech_literacy | INT | Trình độ công nghệ (1-3) |
| memory_type | VARCHAR | Loại trí nhớ |
| career_interest | VARCHAR | Nghề nghiệp |
| hobby_cluster | VARCHAR | Sở thích |
| learning_style | VARCHAR | Phong cách học |
| completed | INT | Trạng thái (0/1) |
| timecreated | INT | Timestamp |

---

## 🎨 Tùy chỉnh giao diện

### Files CSS chính

| File | Mô tả |
|------|-------|
| `theme/moove/scss/moove/_dashboard_custom.scss` | Style cho Dashboard |
| `theme/moove/scss/moove/_mycourses_custom.scss` | Style cho trang My Courses |
| `theme/moove/style/dashboard_custom.css` | CSS compiled |

### Màu sắc chính

```css
--dashboard-primary: #5B9BD5;      /* Xanh dương chính */
--dashboard-primary-light: #89BDE8; /* Xanh nhạt */
--dashboard-primary-dark: #3D7AB3;  /* Xanh đậm */
--dashboard-accent: #4ECDC4;        /* Xanh ngọc */
--dashboard-success: #45B7AF;       /* Xanh lục */
--dashboard-warning: #F7B733;       /* Vàng cam */
```

### Compile SCSS

Sau khi chỉnh sửa SCSS, chạy:

```bash
php admin/cli/purge_caches.php
```

Hoặc vào Admin → Development → Purge caches

---

## 🔧 Quản trị

### Tạo khóa học hàng loạt

```bash
php admin/cli/create_courses.php
```

Script này tạo 9 khóa học mặc định với shortname: TINHOC, SINHHOC, TOANHOC, VATLY, HOAHOC, NGUVAN, LICHSU, DIALY, TIENGANH.

### Purge cache

```bash
php admin/cli/purge_caches.php
```

### Upgrade database

```bash
php admin/cli/upgrade.php --non-interactive --allow-unstable
```

---

## 📁 Cấu trúc thư mục

```
lophocthaynguyendhs/
├── admin/
│   └── cli/
│       └── create_courses.php      # Script tạo khóa học
│
├── local/
│   └── entry_survey/               # Plugin khảo sát đầu vào
│       ├── version.php             # Thông tin version
│       ├── lib.php                 # Library functions
│       ├── survey.php              # Trang khảo sát
│       ├── complete.php            # Trang hoàn thành
│       ├── report.php              # Báo cáo admin
│       ├── stats.php               # Thống kê
│       ├── settings.php            # Cấu hình admin
│       ├── classes/
│       │   └── observer.php        # Event observer
│       ├── db/
│       │   ├── install.xml         # Database schema
│       │   ├── access.php          # Capabilities
│       │   └── events.php          # Event definitions
│       ├── lang/
│       │   ├── en/                 # English strings
│       │   └── vi/                 # Vietnamese strings
│       └── styles/
│           ├── survey.css          # Style cho survey
│           └── report.css          # Style cho report
│
├── theme/
│   └── moove/
│       ├── scss/
│       │   ├── default.scss
│       │   └── moove/
│       │       ├── _dashboard_custom.scss
│       │       └── _mycourses_custom.scss
│       └── style/
│           └── dashboard_custom.css
│
└── README.md
```

---

## 📊 Thuật toán đề xuất khóa học

Hệ thống sử dụng thuật toán scoring dựa trên:

1. **Nhóm môn tự tin** → +50 điểm cho môn liên quan
2. **Định hướng nghề nghiệp** → +30 điểm cho khối thi phù hợp
3. **Sở thích** → +20 điểm cho môn liên quan
4. **Phong cách học** → +15 điểm cho môn phù hợp
5. **Trình độ công nghệ** → +25 điểm cho Tin Học nếu cao

Kết quả: Top 5 khóa học có điểm cao nhất được hiển thị với % phù hợp.

---

## 👨‍💻 Tác giả

- **Thầy Nguyễn DHS**
- Website: [LMSDHS](http://localhost/lophocthaynguyendhs)

---

## 📄 License

Moodle LMS - GNU General Public License v3.0

---

## 🆘 Hỗ trợ

Nếu gặp vấn đề, vui lòng:
1. Kiểm tra phần [Issues](https://github.com/khoamai291299/lophocthaynguyendhs/issues)
2. Tạo issue mới với mô tả chi tiết
3. Liên hệ quản trị viên

---

*Cập nhật lần cuối: 29/01/2026*
