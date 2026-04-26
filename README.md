# 🎓 Hướng dẫn Triển khai Hệ thống Gia sư Thông minh
(Bao gồm: Lớp Học Thầy Nguyễn DHS & Recommender API)

Tài liệu này hướng dẫn chi tiết cách clone, cài đặt, sử dụng và đưa toàn bộ "Hệ thống Gia sư Thông minh" lên môi trường Production (VPS/Server).

---

## 1. 🏗️ Tổng quan Hệ thống

Hệ thống được chia làm 2 thành phần (Microservices) hoạt động song song:

1.  **LMS Frontend & Core (Moodle):** Mã nguồn nằm ở `lophocthaynguyendhs`. Đây là hệ thống học tập chính bằng PHP/MySQL, giao diện người dùng, quản lý khóa học, bài giảng và chứa plugin **Entry Survey** (Khảo sát đầu vào).
2.  **AI Recommender API:** Mã nguồn nằm ở `recommender_api`. Đây là một API độc lập viết bằng Python (FastAPI). Nó nhận dữ liệu khảo sát từ Moodle và trả về danh sách khóa học phù hợp nhất dựa trên thuật toán học máy (Machine Learning).

---

## 2. 💻 Yêu cầu môi trường (Prerequisites)

Để chạy được cả 2 hệ thống, máy tính/server của bạn cần cài đặt:
*   **Web Server:** Apache hoặc Nginx.
*   **Database:** MySQL (>= 5.7) hoặc MariaDB (>= 10.4).
*   **PHP:** Phiên bản 8.0 trở lên (Kèm các extension: `mbstring`, `curl`, `zip`, `gd`, `intl`, `xml`, `mysqli`).
*   **Python:** Phiên bản 3.10 trở lên & `pip`.
*   **Git:** Dùng để clone mã nguồn.

---

## 3. 🚀 Hướng dẫn Cài đặt (Localhost)

Nên cài đặt **Recommender API** trước, sau đó cài đặt **Moodle LMS** để đảm bảo tính năng gợi ý hoạt động ngay.

### Phần 1: Cài đặt và chạy Recommender API (Python)

1.  **Clone mã nguồn:**
    ```bash
    git clone https://github.com/nguyenhihi123q/recommender_api.git
    cd recommender_api
    ```
2.  **Tạo và kích hoạt môi trường ảo (Virtual Environment):**
    *   *Windows:* `python -m venv venv` và `.\venv\Scripts\activate`
    *   *Linux/Mac:* `python3 -m venv venv` và `source venv/bin/activate`
3.  **Cài đặt thư viện:**
    ```bash
    pip install -r requirements.txt
    ```
4.  **Chạy Server:**
    *   *Windows:* Chạy file `run_server.bat`
    *   *Thủ công:* `python -m uvicorn app.main:app --host 0.0.0.0 --port 8001 --reload`
    *(Lúc này API đang chạy tại `http://localhost:8001`)*

### Phần 2: Cài đặt Moodle LMS (PHP)

1.  **Clone mã nguồn:** (Vào thư mục `htdocs` của XAMPP hoặc thư mục web root)
    ```bash
    git clone https://github.com/khoamai291299/lophocthaynguyendhs.git
    cd lophocthaynguyendhs
    ```
2.  **Cấu hình Database:**
    *   Mở phpMyAdmin, tạo một database trắng tên là `moodle_dhs` (collation: `utf8mb4_unicode_ci`).
    *   Mở file `config.php` (nếu có) hoặc tạo mới từ `config-dist.php`, sửa thông tin database:
        ```php
        $CFG->dbtype    = 'mariadb'; // hoặc mysqli
        $CFG->dbhost    = 'localhost';
        $CFG->dbname    = 'moodle_dhs';
        $CFG->dbuser    = 'root';
        $CFG->dbpass    = ''; // Mật khẩu database
        ```
    *   **Lưu ý quan trọng:** Cấu hình thư mục `moodledata` (Nơi Moodle lưu trữ file tải lên, nằm ngoài thư mục code web để bảo mật).
        ```php
        $CFG->dataroot  = 'D:\\Xampp\\moodledata'; // Ví dụ trên Windows
        ```
3.  **Cài đặt qua Web:**
    *   Mở trình duyệt: `http://localhost/lophocthaynguyendhs` và làm theo các bước cài đặt trên màn hình.
4.  **Kết nối Moodle với API:**
    *   Mở file `lophocthaynguyendhs/local/entry_survey/classes/ml_client.php`.
    *   Đảm bảo `$api_url` đang trỏ đúng tới địa chỉ của API Python:
        ```php
        public static $api_url = 'http://localhost:8001';
        ```

---

## 4. 🎮 Hướng dẫn Sử dụng Hệ thống

**1. Đối với Quản trị viên (Admin):**
*   Truy cập `Site Administration` -> Cài đặt giao diện theme Boost/Moove.
*   Vào Báo cáo -> `Khảo sát đầu vào (Entry Survey)` để xem danh sách học sinh và kết quả gợi ý.

**2. Đối với Học sinh (Hệ thống hoạt động như sau):**
*   **Bước 1:** Học sinh tạo tài khoản và đăng nhập lần đầu tiên.
*   **Bước 2:** Hệ thống lập tức điều hướng học sinh tới trang **Khảo sát đầu vào** (Entry Survey).
*   **Bước 3:** Học sinh trả lời 10 câu hỏi về sở thích, năng lực, định hướng nghề nghiệp,...
*   **Bước 4:** Moodle gói dữ liệu này thành JSON, gửi qua API `http://localhost:8001/api/recommend`.
*   **Bước 5:** AI Server trả về điểm số và mã khóa học phù hợp.
*   **Bước 6:** Học sinh nhìn thấy màn hình **Top 5 khóa học được thiết kế riêng** và bấm "Tham gia ngay".

---

## 5. 🌐 Hướng dẫn Host hệ thống lên Server (Production / VPS)

Dưới đây là các bước để đưa hệ thống chạy thực tế trên internet bằng một VPS (Ubuntu 22.04/24.04).

### Bước 1: Thuê VPS và chuẩn bị
*   Thuê VPS (DigitalOcean, Vultr, AWS,...) (Tối thiểu 2GB RAM, khuyên dùng 4GB).
*   Trỏ tên miền (Domain) của bạn về IP của VPS (Ví dụ: `lms.thaynguyen.edu.vn` và `api.thaynguyen.edu.vn`).

### Bước 2: Triển khai AI Recommender API (Gunicorn + Systemd)
Không dùng `uvicorn` trực tiếp trên production, hãy dùng `gunicorn` và chạy nền.

```bash
# 1. Clone code vào /var/www/recommender_api
cd /var/www/recommender_api
python3 -m venv venv
source venv/bin/activate
pip install -r requirements.txt
pip install gunicorn

# 2. Tạo file systemd service để tự động chạy khi khởi động máy
sudo nano /etc/systemd/system/recommender_api.service
```

*Nội dung file `recommender_api.service`:*
```ini
[Unit]
Description=Gunicorn instance to serve Recommender API
After=network.target

[Service]
User=root
Group=www-data
WorkingDirectory=/var/www/recommender_api
Environment="PATH=/var/www/recommender_api/venv/bin"
ExecStart=/var/www/recommender_api/venv/bin/gunicorn -k uvicorn.workers.UvicornWorker app.main:app -w 4 -b 127.0.0.1:8001

[Install]
WantedBy=multi-user.target
```

Kích hoạt service:
```bash
sudo systemctl start recommender_api
sudo systemctl enable recommender_api
```

### Bước 3: Triển khai Moodle LMS (LEMP Stack - Nginx, MySQL, PHP-FPM)
Cài đặt Nginx, MySQL và PHP-FPM trên Ubuntu:

```bash
sudo apt update
sudo apt install nginx mariadb-server php8.1-fpm php8.1-mysql php8.1-curl php8.1-gd php8.1-intl php8.1-mbstring php8.1-xml php8.1-zip
```

**Cấu hình Nginx cho Moodle:**
Tạo file cấu hình: `sudo nano /etc/nginx/sites-available/moodle`
```nginx
server {
    listen 80;
    server_name lms.thaynguyen.edu.vn;
    root /var/www/lophocthaynguyendhs;
    index index.php index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    # Cấu hình PHP
    location ~ [^/]\.php(/|$) {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    }
}
```

Kích hoạt Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/moodle /etc/nginx/sites-enabled/
sudo systemctl restart nginx
```

### Bước 4: Thiết lập thư mục Moodledata và Cấp quyền
Tạo thư mục `moodledata` bên ngoài thư mục public HTML để bảo mật.
```bash
sudo mkdir /var/moodledata
sudo chown -R www-data:www-data /var/moodledata
sudo chmod -R 777 /var/moodledata

# Đừng quên cấp quyền cho code moodle
sudo chown -R www-data:www-data /var/www/lophocthaynguyendhs
```

### Bước 5: Cấu hình lại Moodle trên Production
Sửa file `config.php` trên server:
```php
$CFG->wwwroot   = 'http://lms.thaynguyen.edu.vn';
$CFG->dataroot  = '/var/moodledata';
// Nhớ đổi API URL trong ml_client.php thành http://127.0.0.1:8001 nếu server API và LMS chạy chung một VPS.
```

### Bước 6: Cài đặt SSL (HTTPS) miễn phí với Certbot
Để hệ thống bảo mật, bạn nên cài HTTPS:
```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d lms.thaynguyen.edu.vn
```
(Sau khi cài xong, Moodle cần sửa lại `http` thành `https` trong `$CFG->wwwroot`).

---

**🎉 Chúc mừng! Hệ thống của bạn đã sẵn sàng đi vào hoạt động thực tế!** Mọi thắc mắc trong quá trình triển khai, hãy kiểm tra file log của Nginx (`/var/log/nginx/error.log`) hoặc API service (`journalctl -u recommender_api`).
