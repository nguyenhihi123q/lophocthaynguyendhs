<?php
/**
 * admin_kb.php — Trang Quản trị Cơ sở Tri thức Chatbot AI
 *
 * Chức năng:
 *   - Xem danh sách toàn bộ tri thức trong knowledge_base.csv
 *   - Thêm mới, chỉnh sửa, xóa từng dòng tri thức
 *   - Import hàng loạt bằng cách upload file CSV
 *   - Tìm kiếm nhanh theo từ khóa / chủ đề
 *
 * Phân quyền: Chỉ Admin Moodle hoặc người có quyền quản lý khóa học mới được dùng.
 * Bảo mật: Dùng sesskey() của Moodle để chống tấn công CSRF.
 */
require_once(__DIR__ . '/config.php');

// ================================================================
// KIỂM TRA QUYỀN TRUY CẬP
// Chỉ cho phép tài khoản có vai trò Admin hoặc Manager vào trang này.
// Nếu không đủ quyền, Moodle sẽ tự động hiển thị trang "Access Denied".
// ================================================================
require_login();
$context = context_system::instance();
if (!has_capability('moodle/site:config', $context) && !has_capability('moodle/course:manageactivities', context_system::instance())) {
    require_capability('moodle/site:config', $context); // Ném ngoại lệ "Access Denied" nếu không đủ quyền
}

// ================================================================
// ĐƯỜNG DẪN FILE CSV
// ================================================================
$csv_path = 'D:/Xampp/htdocs/recommender_api/data/knowledge_base.csv';

// ================================================================
// XỬ LÝ FORM ACTIONS (POST REQUEST)
// ================================================================
// Biến lưu thông báo phản hồi hiển thị sau khi thực hiện hành động (thêm/sửa/xóa/upload)
$message = '';
$message_type = ''; // Loại thông báo: 'success' | 'warning' | 'error'

// ================================================================
// XỬ LÝ FORM — CHỈ CHẠY KHI CÓ REQUEST POST
// Tất cả hành động thêm/sửa/xóa/upload đều gửi qua phương thức POST.
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy tên hành động từ hidden input <input name="action">
    $action = optional_param('action', '', PARAM_ALPHA);
    require_sesskey(); // Xác minh sesskey — chống tấn công CSRF

    // ----------------------------------------------------------------
    // CHỨC NĂNG: THÊM MỚI TRI THỨC
    // Khi người dùng submit form "Thêm tri thức mới" ở cột phải.
    // ----------------------------------------------------------------
    if ($action === 'add') {
        // Lấy dữ liệu từ form, Moodle tự lọc ký tự nguy hiểm theo kiểu tham số
        $chu_de   = required_param('chu_de', PARAM_TEXT);
        $tu_khoa  = required_param('tu_khoa', PARAM_TEXT);
        $noi_dung = required_param('noi_dung', PARAM_RAW); // RAW vì nội dung có thể chứa ký tự đặc biệt

        // Đọc toàn bộ CSV để tìm ID lớn nhất hiện có → tạo ID mới = max_id + 1
        $rows = array_map('str_getcsv', file($csv_path));
        $max_id = 0;
        foreach (array_slice($rows, 1) as $r) { // Bỏ qua dòng header (index 0)
            if (!empty($r[0]) && is_numeric($r[0])) {
                $max_id = max($max_id, (int)$r[0]);
            }
        }

        // Ghi thêm 1 dòng mới vào cuối file CSV (chế độ 'a' = append)
        $fp = fopen($csv_path, 'a');
        fputcsv($fp, [$max_id + 1, $chu_de, $tu_khoa, $noi_dung]);
        fclose($fp);
        $message = '✅ Đã thêm tri thức mới thành công!';
        $message_type = 'success';
    }

    // ----------------------------------------------------------------
    // CHỨC NĂNG: XÓA TRI THỨC
    // Khi người dùng bấm nút "Xóa" và xác nhận trong hộp thoại confirm().
    // Cơ chế: đọc toàn bộ CSV → lọc bỏ dòng có ID cần xóa → ghi đè lại file.
    // ----------------------------------------------------------------
    if ($action === 'delete') {
        $del_id = required_param('del_id', PARAM_INT); // ID của dòng cần xóa

        // Đọc toàn bộ CSV vào mảng
        $rows = array_map('str_getcsv', file($csv_path));
        $header = $rows[0]; // Giữ lại dòng tiêu đề (id, chu_de, tu_khoa, noi_dung)
        $new_rows = [$header];

        // Duyệt từng dòng dữ liệu, chỉ giữ lại dòng KHÔNG có ID cần xóa
        foreach (array_slice($rows, 1) as $r) {
            if (!empty($r[0]) && (int)$r[0] !== $del_id) {
                $new_rows[] = $r;
            }
        }

        // Ghi đè toàn bộ file CSV với danh sách đã lọc (chế độ 'w' = overwrite)
        $fp = fopen($csv_path, 'w');
        foreach ($new_rows as $row) {
            fputcsv($fp, $row);
        }
        fclose($fp);
        $message = '🗑️ Đã xóa tri thức thành công!';
        $message_type = 'warning';
    }

    // ----------------------------------------------------------------
    // CHỨC NĂNG: CHỈNH SỬA TRI THỨC
    // Khi người dùng sửa nội dung trong form "Chỉnh sửa" và nhấn "Lưu thay đổi".
    // Cơ chế: đọc toàn bộ CSV → tìm đúng dòng có edit_id → thay thế → ghi đè lại file.
    // ----------------------------------------------------------------
    if ($action === 'edit') {
        $edit_id  = required_param('edit_id', PARAM_INT);  // ID dòng cần cập nhật
        $chu_de   = required_param('chu_de', PARAM_TEXT);
        $tu_khoa  = required_param('tu_khoa', PARAM_TEXT);
        $noi_dung = required_param('noi_dung', PARAM_RAW);

        // Đọc toàn bộ CSV và ghi đè ngay, thay thế dòng khớp ID
        $rows = array_map('str_getcsv', file($csv_path));
        $fp = fopen($csv_path, 'w'); // Mở ở chế độ ghi đè
        foreach ($rows as $i => $row) {
            if ($i === 0) {
                fputcsv($fp, $row); // Dòng 0 là header — giữ nguyên
            } elseif (!empty($row[0]) && (int)$row[0] === $edit_id) {
                // Dòng khớp ID → ghi nội dung mới vào
                fputcsv($fp, [$edit_id, $chu_de, $tu_khoa, $noi_dung]);
            } else {
                // Các dòng khác → giữ nguyên
                fputcsv($fp, $row);
            }
        }
        fclose($fp);
        $message = '✏️ Đã cập nhật tri thức thành công!';
        $message_type = 'success';
    }

    // ----------------------------------------------------------------
    // CHỨC NĂNG: IMPORT HÀNG LOẠT TỪ FILE CSV
    // Khi người dùng upload file CSV từ khu vực kéo-thả ở đầu trang.
    // Hỗ trợ 2 chế độ:
    //   - 'merge'  : Gộp thêm dữ liệu mới vào, giữ nguyên dữ liệu cũ
    //   - 'replace': Xóa toàn bộ dữ liệu cũ, thay bằng file mới upload
    // ----------------------------------------------------------------
    if ($action === 'upload') {
        $upload_mode = optional_param('upload_mode', 'merge', PARAM_ALPHA); // Chế độ: 'merge' hoặc 'replace'

        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            $message = '❌ Lỗi: Không nhận được file. Vui lòng thử lại!';
            $message_type = 'error';
        } else {
            $file_ext = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
            if ($file_ext !== 'csv') {
                $message = '❌ Lỗi: Chỉ chấp nhận file .CSV!';
                $message_type = 'error';
            } else {
                $tmp_path = $_FILES['csv_file']['tmp_name'];
                $uploaded_rows = array_map('str_getcsv', file($tmp_path));

                // Tách dòng tiêu đề (header) ra khỏi mảng dữ liệu
                $header_row = array_shift($uploaded_rows);

                // Chuẩn hóa tên cột: chuyển về chữ thường và cắt khoảng trắng
                // để tìm đúng vị trí cột dù người dùng gõ hoa/thường trong file CSV
                $h = array_map('strtolower', array_map('trim', $header_row));
                $idx_chu_de   = array_search('chu_de',   $h); // Vị trí cột "chu_de" trong file upload
                $idx_tu_khoa  = array_search('tu_khoa',  $h); // Vị trí cột "tu_khoa"
                $idx_noi_dung = array_search('noi_dung', $h); // Vị trí cột "noi_dung"

                if ($idx_chu_de === false || $idx_noi_dung === false) {
                    $message = '❌ Lỗi: File CSV phải có cột "chu_de" và "noi_dung". Vui lòng kiểm tra lại!';
                    $message_type = 'error';
                } else {
                    // Lấy dữ liệu hiện tại để biết max_id
                    $existing_rows = [];
                    if ($upload_mode === 'merge' && file_exists($csv_path)) {
                        $existing_raw = array_map('str_getcsv', file($csv_path));
                        array_shift($existing_raw); // bỏ header
                        foreach ($existing_raw as $r) {
                            if (!empty($r[0])) $existing_rows[] = $r;
                        }
                    }

                    $max_id = 0;
                    foreach ($existing_rows as $r) {
                        if (is_numeric($r[0])) $max_id = max($max_id, (int)$r[0]);
                    }

                    // Chuẩn bị rows mới từ file upload
                    $new_entries = [];
                    foreach ($uploaded_rows as $r) {
                        if (empty($r[$idx_chu_de])) continue;
                        $max_id++;
                        $new_entries[] = [
                            $max_id,
                            trim($r[$idx_chu_de]),
                            isset($r[$idx_tu_khoa])  ? trim($r[$idx_tu_khoa])  : '',
                            isset($r[$idx_noi_dung]) ? trim($r[$idx_noi_dung]) : '',
                        ];
                    }

                    // Ghi vào file CSV
                    $fp = fopen($csv_path, 'w');
                    fputcsv($fp, ['id', 'chu_de', 'tu_khoa', 'noi_dung']);
                    if ($upload_mode === 'merge') {
                        foreach ($existing_rows as $r) fputcsv($fp, $r);
                    }
                    foreach ($new_entries as $r) fputcsv($fp, $r);
                    fclose($fp);

                    $count = count($new_entries);
                    $mode_label = $upload_mode === 'replace' ? 'thay thế toàn bộ' : 'gộp thêm';
                    $message = "📥 Upload thành công! Đã $mode_label <b>$count tri thức</b> từ file CSV.";
                    $message_type = 'success';
                }
            }
        }
    }
}

// ================================================================
// ĐỌC DỮ LIỆU CSV HIỆN TẠI ĐỂ HIỂN THỊ LÊN BẢNG
// Chạy sau khi xử lý POST xong → đọc lại file để bảng luôn hiển thị dữ liệu mới nhất.
// ================================================================
$all_rows = [];
if (file_exists($csv_path)) {
    $rows = array_map('str_getcsv', file($csv_path)); // Đọc từng dòng CSV thành mảng
    array_shift($rows); // Bỏ dòng đầu tiên (header: id, chu_de, tu_khoa, noi_dung)
    foreach ($rows as $r) {
        // Chỉ lấy dòng hợp lệ: đủ 4 cột và có ID không rỗng
        if (count($r) >= 4 && !empty($r[0])) {
            $all_rows[] = ['id' => (int)$r[0], 'chu_de' => $r[1], 'tu_khoa' => $r[2], 'noi_dung' => $r[3]];
        }
    }
}
// Kiểm tra xem người dùng có đang yêu cầu SỬA một dòng cụ thể không
// bằng cách đọc tham số ?edit=<id> trên URL (ví dụ: admin_kb.php?edit=5)
$edit_row = null; // null = đang ở chế độ Thêm mới; có giá trị = đang Chỉnh sửa
$edit_id_param = optional_param('edit', 0, PARAM_INT);
if ($edit_id_param) {
    // Tìm dòng có ID khớp trong danh sách đã đọc → điền vào form bên phải
    foreach ($all_rows as $r) {
        if ($r['id'] === $edit_id_param) {
            $edit_row = $r;
            break;
        }
    }
}

// ================================================================
// OUTPUT MOODLE HEADER
// ================================================================
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/admin_kb.php'));
$PAGE->set_title('Quản trị Tri thức Chatbot');
$PAGE->set_heading('Quản trị Tri thức Chatbot AI');
$PAGE->set_pagelayout('standard');
$PAGE->navbar->add('Gia sư thông minh', new moodle_url('/chatbot.php'));
$PAGE->navbar->add('Quản trị tri thức');

echo $OUTPUT->header();
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

:root {
    --primary: #1e40af;
    --primary-light: #3b82f6;
    --success: #16a34a;
    --danger: #dc2626;
    --warning: #d97706;
    --bg: #f1f5f9;
    --card: #ffffff;
    --border: #e2e8f0;
    --text: #1e293b;
    --text-muted: #64748b;
    --radius: 12px;
}

.kb-wrap {
    font-family: 'Inter', sans-serif;
    max-width: 1100px;
    margin: 24px auto;
    padding: 0 16px;
    color: var(--text);
}

/* Header Banner */
.kb-hero {
    background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 50%, #0ea5e9 100%);
    border-radius: var(--radius);
    padding: 28px 32px;
    color: white;
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 24px;
    box-shadow: 0 8px 32px rgba(30, 64, 175, 0.3);
}
.kb-hero-icon { font-size: 48px; }
.kb-hero h1 { font-size: 24px; font-weight: 700; margin: 0 0 4px; }
.kb-hero p  { font-size: 14px; opacity: 0.85; margin: 0; }
.kb-hero-stat {
    margin-left: auto;
    text-align: center;
    background: rgba(255,255,255,0.15);
    padding: 12px 20px;
    border-radius: 10px;
    backdrop-filter: blur(6px);
}
.kb-hero-stat-num { font-size: 32px; font-weight: 700; }
.kb-hero-stat-label { font-size: 12px; opacity: 0.8; }

/* Alert */
.kb-alert {
    padding: 14px 18px;
    border-radius: 10px;
    font-weight: 500;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: fadeIn 0.3s ease;
}
.kb-alert.success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
.kb-alert.warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.kb-alert.error   { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

/* Upload Zone */
.kb-upload-card {
    background: var(--card);
    border-radius: var(--radius);
    padding: 20px 24px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    border: 1px solid var(--border);
    margin-bottom: 20px;
}
.kb-upload-card h3 { font-size: 15px; font-weight: 700; margin: 0 0 14px; display: flex; align-items: center; gap: 8px; }
.upload-zone {
    border: 2px dashed #93c5fd;
    border-radius: 10px;
    padding: 24px;
    text-align: center;
    background: #eff6ff;
    transition: all 0.2s;
    cursor: pointer;
    position: relative;
}
.upload-zone:hover, .upload-zone.dragover { background: #dbeafe; border-color: #3b82f6; }
.upload-zone-icon { font-size: 36px; margin-bottom: 8px; }
.upload-zone p { margin: 4px 0; color: #1e40af; font-size: 14px; font-weight: 500; }
.upload-zone small { color: #64748b; font-size: 12px; }
.upload-zone input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
.upload-file-name { margin-top: 10px; font-size: 13px; color: #1e40af; font-weight: 600; display: none; }
.upload-options { display: flex; gap: 12px; margin-top: 14px; }
.radio-option {
    flex: 1; padding: 10px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px; cursor: pointer;
    display: flex; align-items: center; gap: 8px;
    font-size: 13px; font-weight: 500;
    transition: all 0.15s; background: #f8fafc;
}
.radio-option:has(input:checked) { border-color: #3b82f6; background: #eff6ff; color: #1e40af; }
.radio-option input { accent-color: #3b82f6; }
.btn-upload {
    width: 100%; margin-top: 14px;
    background: linear-gradient(135deg, #0ea5e9, #0284c7);
    color: white; border: none;
    padding: 11px; border-radius: 8px;
    font-size: 14px; font-weight: 600;
    cursor: pointer; font-family: 'Inter', sans-serif;
    transition: transform 0.1s, box-shadow 0.2s;
    display: flex; align-items: center; justify-content: center; gap: 8px;
}
.btn-upload:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(14,165,233,0.35); }
.csv-template { font-size: 11px; color: #0369a1; margin-top: 10px; text-align: center; }
.csv-template code { background: #e0f2fe; padding: 2px 6px; border-radius: 4px; font-family: monospace; }

/* Card layout */
.kb-grid { display: grid; grid-template-columns: 1fr 380px; gap: 20px; }

/* Form Card */
.kb-form-card {
    background: var(--card);
    border-radius: var(--radius);
    padding: 24px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    border: 1px solid var(--border);
    position: sticky;
    top: 20px;
    align-self: start;
}
.kb-form-card h2 {
    font-size: 17px; font-weight: 700;
    margin: 0 0 20px;
    padding-bottom: 14px;
    border-bottom: 2px solid var(--border);
    display: flex; align-items: center; gap: 8px;
}
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
.form-group input, .form-group textarea {
    width: 100%; box-sizing: border-box;
    padding: 10px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    transition: border-color 0.2s, box-shadow 0.2s;
    color: var(--text);
    background: #f8fafc;
}
.form-group input:focus, .form-group textarea:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    background: white;
}
.form-group textarea { resize: vertical; min-height: 100px; }
.btn-primary {
    width: 100%;
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    border: none;
    padding: 12px;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.1s, box-shadow 0.2s;
    font-family: 'Inter', sans-serif;
}
.btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 16px rgba(30, 64, 175, 0.35); }
.btn-cancel {
    width: 100%;
    background: var(--bg);
    color: var(--text-muted);
    border: 1.5px solid var(--border);
    padding: 10px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    margin-top: 8px;
    font-family: 'Inter', sans-serif;
    transition: background 0.2s;
}
.btn-cancel:hover { background: #e2e8f0; }

/* Table Card */
.kb-table-card {
    background: var(--card);
    border-radius: var(--radius);
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    border: 1px solid var(--border);
    overflow: hidden;
}
.kb-table-head {
    padding: 18px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--border);
    background: #f8fafc;
}
.kb-table-head h2 { font-size: 17px; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 8px; }
.kb-search {
    padding: 8px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-size: 13px;
    width: 220px;
    font-family: 'Inter', sans-serif;
}
.kb-table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
thead th {
    background: #f1f5f9;
    padding: 12px 16px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    border-bottom: 1px solid var(--border);
}
tbody tr { transition: background 0.15s; border-bottom: 1px solid #f1f5f9; }
tbody tr:hover { background: #f8fafc; }
tbody td { padding: 14px 16px; font-size: 13px; vertical-align: top; }
.badge-topic {
    display: inline-block;
    background: #dbeafe;
    color: #1e40af;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}
.content-preview { color: var(--text-muted); line-height: 1.5; max-width: 300px; }
.keywords { font-size: 11px; color: #7c3aed; background: #f5f3ff; padding: 3px 8px; border-radius: 4px; }
.action-btns { display: flex; gap: 6px; }
.btn-edit {
    background: #eff6ff; color: #1d4ed8;
    border: 1px solid #bfdbfe;
    padding: 6px 14px; border-radius: 6px;
    font-size: 12px; font-weight: 600; cursor: pointer;
    text-decoration: none; display: inline-block;
    transition: background 0.15s;
}
.btn-edit:hover { background: #dbeafe; }
.btn-delete {
    background: #fef2f2; color: #dc2626;
    border: 1px solid #fecaca;
    padding: 6px 14px; border-radius: 6px;
    font-size: 12px; font-weight: 600; cursor: pointer;
    transition: background 0.15s;
}
.btn-delete:hover { background: #fee2e2; }
.kb-empty { text-align: center; padding: 60px 20px; color: var(--text-muted); }
.kb-empty .empty-icon { font-size: 48px; margin-bottom: 12px; }

@keyframes fadeIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="kb-wrap">

    <!-- Hero Banner -->
    <div class="kb-hero">
        <div class="kb-hero-icon">🧠</div>
        <div>
            <h1>Quản trị Tri thức Chatbot AI</h1>
            <p>Quản lý cơ sở dữ liệu tri thức để Gia sư thông minh trả lời chính xác hơn</p>
        </div>
        <div class="kb-hero-stat">
            <div class="kb-hero-stat-num"><?php echo count($all_rows); ?></div>
            <div class="kb-hero-stat-label">Tri thức đang có</div>
        </div>
    </div>

    <!-- Alert -->
    <?php if ($message): ?>
    <div class="kb-alert <?php echo $message_type; ?>">
        <?php echo $message; ?>
    </div>
    <?php endif; ?>

    <!-- Upload CSV Card -->
    <div class="kb-upload-card">
        <h3>📥 Import hàng loạt từ file CSV</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
            <input type="hidden" name="action" value="upload">

            <div class="upload-zone" id="upload-zone">
                <input type="file" name="csv_file" id="csv-file-input" accept=".csv" onchange="showFileName(this)">
                <div class="upload-zone-icon">☁️</div>
                <p>Kéo thả file vào đây hoặc <u>nhấn để chọn file</u></p>
                <small>Chỉ chấp nhận file .CSV • Dung lượng tối đa 5MB</small>
            </div>
            <div class="upload-file-name" id="file-name-display">📄 <span id="file-name-text"></span></div>

            <div class="upload-options">
                <label class="radio-option">
                    <input type="radio" name="upload_mode" value="merge" checked> Gộp thêm (Giữ dữ liệu cũ)
                </label>
                <label class="radio-option">
                    <input type="radio" name="upload_mode" value="replace"> Thay thế toàn bộ ⚠️
                </label>
            </div>

            <button type="submit" class="btn-upload">📤 Upload và Import CSV</button>

            <div class="csv-template">
                💡 Định dạng cột bắt buộc:
                <code>id, chu_de, tu_khoa, noi_dung</code>
                — Cột <code>id</code> có thể để trống, hệ thống sẽ tự điền.
            </div>
        </form>
    </div>

    <!-- Main Grid -->
    <div class="kb-grid">

        <!-- Bảng tri thức (cột trái, lớn) -->
        <div class="kb-table-card">
            <div class="kb-table-head">
                <h2>📋 Danh sách Tri thức</h2>
                <input type="text" id="kb-search-input" class="kb-search" placeholder="🔍 Tìm kiếm..." oninput="filterTable(this.value)">
            </div>
            <div class="kb-table-wrap">
            <?php if (empty($all_rows)): ?>
                <div class="kb-empty">
                    <div class="empty-icon">📭</div>
                    <div>Chưa có tri thức nào. Hãy thêm tri thức đầu tiên!</div>
                </div>
            <?php else: ?>
                <table id="kb-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Chủ đề</th>
                            <th>Từ khóa</th>
                            <th>Nội dung</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($all_rows as $row): ?>
                        <tr>
                            <td><strong><?php echo $row['id']; ?></strong></td>
                            <td><span class="badge-topic"><?php echo htmlspecialchars($row['chu_de']); ?></span></td>
                            <td><span class="keywords"><?php echo htmlspecialchars($row['tu_khoa']); ?></span></td>
                            <td><div class="content-preview"><?php echo htmlspecialchars(mb_substr($row['noi_dung'], 0, 120)) . (mb_strlen($row['noi_dung']) > 120 ? '...' : ''); ?></div></td>
                            <td>
                                <div class="action-btns">
                                    <a href="?edit=<?php echo $row['id']; ?>" class="btn-edit">✏️ Sửa</a>
                                    <form method="POST" onsubmit="return confirm('Bạn chắc chắn muốn xóa tri thức #<?php echo $row['id']; ?> này không?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="del_id" value="<?php echo $row['id']; ?>">
                                        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                        <button type="submit" class="btn-delete">🗑️ Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>
        </div>

        <!-- Form thêm/sửa (cột phải) -->
        <div class="kb-form-card">
            <h2><?php echo $edit_row ? '✏️ Chỉnh sửa Tri thức' : '➕ Thêm Tri thức Mới'; ?></h2>
            <form method="POST">
                <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                <?php if ($edit_row): ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="edit_id" value="<?php echo $edit_row['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="add">
                <?php endif; ?>

                <div class="form-group">
                    <label>Chủ đề</label>
                    <input type="text" name="chu_de"
                           value="<?php echo $edit_row ? htmlspecialchars($edit_row['chu_de']) : ''; ?>"
                           placeholder="Vd: C++ Cơ bản, Khóa học..."
                           required>
                </div>

                <div class="form-group">
                    <label>Từ khóa (cách nhau bởi dấu phẩy)</label>
                    <input type="text" name="tu_khoa"
                           value="<?php echo $edit_row ? htmlspecialchars($edit_row['tu_khoa']) : ''; ?>"
                           placeholder="Vd: vòng lặp, for, while"
                           required>
                </div>

                <div class="form-group">
                    <label>Nội dung Tri thức</label>
                    <textarea name="noi_dung" rows="6"
                              placeholder="Nhập nội dung chi tiết mà Gia sư AI sẽ dùng để trả lời học sinh..."
                              required><?php echo $edit_row ? htmlspecialchars($edit_row['noi_dung']) : ''; ?></textarea>
                </div>

                <button type="submit" class="btn-primary">
                    <?php echo $edit_row ? '💾 Lưu thay đổi' : '➕ Thêm tri thức'; ?>
                </button>

                <?php if ($edit_row): ?>
                <a href="admin_kb.php">
                    <button type="button" class="btn-cancel">✖ Hủy chỉnh sửa</button>
                </a>
                <?php endif; ?>
            </form>

            <!-- Hướng dẫn nhanh -->
            <div style="margin-top:20px; padding:14px; background:#f0f9ff; border-radius:8px; border:1px solid #bae6fd;">
                <div style="font-size:12px; font-weight:700; color:#0369a1; margin-bottom:8px;">💡 Hướng dẫn nhanh</div>
                <ul style="font-size:12px; color:#0c4a6e; margin:0; padding-left:16px; line-height:1.8;">
                    <li><b>Chủ đề:</b> Danh mục tri thức (VD: C++ Cơ bản)</li>
                    <li><b>Từ khóa:</b> Chatbot dùng để tìm kiếm nội dung phù hợp</li>
                    <li><b>Nội dung:</b> Giải thích chi tiết, càng rõ ràng AI càng trả lời tốt</li>
                </ul>
            </div>
        </div>

    </div><!-- .kb-grid -->
</div><!-- .kb-wrap -->

<script>
/**
 * filterTable(query)
 * Chức năng: Tìm kiếm realtime trên bảng tri thức (không reload trang).
 * Lọc từng dòng <tr> trong tbody: ẩn dòng nào không chứa từ khóa tìm kiếm.
 */
function filterTable(query) {
    const q = query.toLowerCase();
    document.querySelectorAll('#kb-table tbody tr').forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none'; // Hiện nếu khớp, ẩn nếu không
    });
}

// Tự động ẩn thông báo (alert) sau 4 giây bằng hiệu ứng fade-out
const alert = document.querySelector('.kb-alert');
if (alert) setTimeout(() => { alert.style.transition = 'opacity 0.5s'; alert.style.opacity = '0'; setTimeout(() => alert.remove(), 500); }, 4000);

/**
 * showFileName(input)
 * Chức năng: Hiển thị tên file CSV vừa được chọn ngay dưới vùng kéo-thả,
 * giúp người dùng xác nhận đúng file trước khi upload.
 */
function showFileName(input) {
    if (input.files && input.files[0]) {
        const display = document.getElementById('file-name-display');
        document.getElementById('file-name-text').textContent = input.files[0].name;
        display.style.display = 'block';
    }
}

// Xử lý Drag & Drop file vào vùng upload
// dragover: thêm class highlight khi kéo file vào vùng
// dragleave: bỏ highlight khi kéo ra ngoài
// drop: gán file được thả vào input[type=file] và hiện tên file
const zone = document.getElementById('upload-zone');
if (zone) {
    zone.addEventListener('dragover',  (e) => { e.preventDefault(); zone.classList.add('dragover'); });
    zone.addEventListener('dragleave', ()  => zone.classList.remove('dragover'));
    zone.addEventListener('drop',      (e) => {
        e.preventDefault();
        zone.classList.remove('dragover');
        const input = document.getElementById('csv-file-input');
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files; // Gán file thả vào input ẩn
            showFileName(input);                // Hiển thị tên file
        }
    });
}
</script>

<?php echo $OUTPUT->footer(); ?>
