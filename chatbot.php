<?php
require_once(__DIR__ . '/config.php');

// Bắt buộc học sinh phải đăng nhập mới được chat
require_login();

// Cài đặt trang
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/chatbot.php'));
$PAGE->set_title('Hỏi gia sư thông minh');
$PAGE->set_heading('Hỏi gia sư thông minh');

// Sử dụng layout standard để có thanh điều hướng và footer của Moodle
$PAGE->set_pagelayout('standard');

// Thêm vào thanh điều hướng (Breadcrumb)
$PAGE->navbar->add('Hỏi gia sư thông minh');

// Xuất header của Moodle
echo $OUTPUT->header();

// Lấy thông tin user hiện tại
global $USER, $DB;
$username = fullname($USER);
$userid = $USER->id;

// TRUY VẤN MỖI LIÊN KẾT ĐỂ TÌM BÀI HỌC GẦN NHẤT
$current_lesson_name = "Chưa có dữ liệu bài học";
$course_id = 3; // ID khóa học "Nắm vững C++ qua 108 bài học"

try {
    $sql = "
        SELECT cm.id, m.name AS modname, cm.instance
        FROM {course_modules_completion} cmc
        JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
        JOIN {modules} m ON m.id = cm.module
        WHERE cmc.userid = ? AND cm.course = ? AND cmc.completionstate IN (1, 2)
        ORDER BY cmc.timemodified DESC
    ";
    
    // Lấy record bài học hoàn thành gần nhất
    $latest_cm = $DB->get_record_sql($sql, array($userid, $course_id), IGNORE_MULTIPLE);
    
    if ($latest_cm) {
        // Truy xuất vào bảng chi tiết của module đó (ví dụ bảng 'page', 'assign', 'quiz'...) để lấy Tên bài
        $module_db = $DB->get_record($latest_cm->modname, array('id' => $latest_cm->instance));
        if ($module_db && isset($module_db->name)) {
            $current_lesson_name = $module_db->name;
        }
    }
} catch (Exception $e) {
    // Bỏ qua nếu có lỗi CSDL để không sập Chatbot
}
?>

<!-- Import Font & Icon -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* CSS cho giao diện Chat Full Page */
    .chatbot-wrapper {
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        display: flex;
        flex-direction: column;
        height: 75vh; /* Chiều cao chiếm 75% màn hình */
        min-height: 500px;
        max-height: 800px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
        font-family: 'Inter', sans-serif;
        margin-top: 20px;
        margin-bottom: 40px;
    }
    
    .chat-header-full {
        background: linear-gradient(to right, #ffffff, #f8fafc);
        padding: 24px 30px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .tutor-avatar {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #2563eb, #1e40af);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        box-shadow: 0 4px 10px rgba(37,99,235,0.2);
    }
    
    .chat-header-info h3 {
        margin: 0 0 5px 0;
        font-size: 20px;
        color: #0f172a;
        font-weight: 600;
    }
    
    .chat-header-info p {
        margin: 0;
        font-size: 14px;
        color: #10b981; /* Màu xanh lá thể hiện online */
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .chat-header-info p::before {
        content: '';
        display: block;
        width: 8px;
        height: 8px;
        background-color: #10b981;
        border-radius: 50%;
    }

    .chat-body-full {
        flex: 1;
        padding: 30px;
        overflow-y: auto;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    /* Message Styles */
    .msg-row {
        display: flex;
        flex-direction: column;
        max-width: 80%;
    }
    
    .msg-row.bot {
        align-self: flex-start;
    }
    
    .msg-row.user {
        align-self: flex-end;
        align-items: flex-end;
    }
    
    .msg-sender {
        font-size: 13px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 8px;
        margin-left: 16px;
    }
    
    .msg-row.user .msg-sender {
        margin-right: 16px;
        margin-left: 0;
    }
    
    .msg-bubble {
        padding: 16px 24px;
        border-radius: 20px;
        font-size: 15.5px;
        line-height: 1.6;
        animation: slideUp 0.3s ease-out;
    }
    
    .msg-row.bot .msg-bubble {
        background: #ffffff;
        color: #334155;
        border: 1px solid #e2e8f0;
        border-bottom-left-radius: 4px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.02);
    }
    
    .msg-row.user .msg-bubble {
        background: #2563eb;
        color: #ffffff;
        border-bottom-right-radius: 4px;
        box-shadow: 0 4px 12px rgba(37,99,235,0.2);
    }
    
    @keyframes slideUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Input Area */
    .chat-input-full {
        padding: 20px 30px;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .chat-input-full input {
        flex: 1;
        padding: 16px 24px;
        border: 1px solid #cbd5e1;
        border-radius: 30px;
        font-size: 16px;
        outline: none;
        transition: all 0.3s;
        box-shadow: 0 2px 5px rgba(0,0,0,0.02) inset;
        font-family: 'Inter', sans-serif;
    }
    
    .chat-input-full input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
    }
    
    .chat-input-full button {
        background: #2563eb;
        color: white;
        border: none;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        font-size: 20px;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .chat-input-full button:hover {
        background: #1d4ed8;
        transform: scale(1.05);
    }

    /* Hiệu ứng đang gõ */
    .typing-indicator-row {
        display: none; /* Ẩn mặc định */
    }
    .typing-indicator {
        display: flex;
        gap: 5px;
        padding: 16px 24px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        border-bottom-left-radius: 4px;
        align-self: flex-start;
    }
    .typing-indicator span {
        width: 8px;
        height: 8px;
        background-color: #94a3b8;
        border-radius: 50%;
        animation: bounce 1.4s infinite ease-in-out both;
    }
    .typing-indicator span:nth-child(1) { animation-delay: -0.32s; }
    .typing-indicator span:nth-child(2) { animation-delay: -0.16s; }
    
    @keyframes bounce {
        0%, 80%, 100% { transform: scale(0); }
        40% { transform: scale(1); }
    }

    /* Nút Admin quản trị tri thức */
    .admin-btn {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 18px;
        background: linear-gradient(135deg, #7c3aed, #4f46e5);
        color: white;
        border-radius: 10px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        font-family: 'Inter', sans-serif;
        box-shadow: 0 3px 12px rgba(124,58,237,0.35);
        transition: transform 0.15s, box-shadow 0.15s;
        border: none;
        cursor: pointer;
    }
    .admin-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(124,58,237,0.45);
        color: white;
        text-decoration: none;
    }
    .admin-btn i { font-size: 14px; }
</style>

<div class="container">
    <div class="chatbot-wrapper">
        <!-- Header -->
        <div class="chat-header-full">
            <div class="tutor-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="chat-header-info">
                <h3>Gia Sư Thông Minh</h3>
                <p>Đang trực tuyến, sẵn sàng hỗ trợ bạn</p>
            </div>
            <?php if (is_siteadmin()): ?>
            <a href="<?php echo (new moodle_url('/admin_kb.php'))->out(); ?>" class="admin-btn">
                <i class="fas fa-database"></i>
                Quản trị Tri thức
            </a>
            <?php endif; ?>
        </div>

        <!-- Body / Messages -->
        <div class="chat-body-full" id="chat-body">
            <!-- Lời chào ban đầu -->
            <div class="msg-row bot">
                <div class="msg-sender">Gia Sư AI</div>
                <div class="msg-bubble">
                    Chào <b><?php echo htmlspecialchars($username); ?></b>! 👋<br><br>
                    Thầy là Gia sư thông minh. Thầy ở đây để giúp em giải đáp các thắc mắc về khóa học, lý thuyết cũng như bài tập thực hành. <br>Hôm nay em muốn tìm hiểu về chủ đề gì nào?
                </div>
            </div>
        </div>
        
        <!-- Hiệu ứng đang trả lời (Nằm ngoài để dễ show/hide) -->
        <div class="chat-body-full" style="padding-top:0; padding-bottom:0; flex:none;">
             <div class="msg-row bot typing-indicator-row" id="typing-indicator-row">
                <div class="msg-sender">Gia Sư AI đang suy nghĩ...</div>
                <div class="typing-indicator">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>

        <!-- Input Area -->
        <div class="chat-input-full">
            <input type="text" id="chat-input-box" placeholder="Nhập câu hỏi của em vào đây..." autocomplete="off">
            <button id="chat-btn-send" title="Gửi tin nhắn"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const inputField = document.getElementById('chat-input-box');
        const sendBtn = document.getElementById('chat-btn-send');
        const chatBody = document.getElementById('chat-body');
        const typingRow = document.getElementById('typing-indicator-row');

        function scrollToBottom() {
            chatBody.scrollTop = chatBody.scrollHeight;
        }

        function addMessage(text, sender) {
            const row = document.createElement('div');
            row.className = `msg-row ${sender}`;
            
            const senderName = document.createElement('div');
            senderName.className = 'msg-sender';
            senderName.innerText = sender === 'user' ? 'Em' : 'Gia Sư AI';
            
            const bubble = document.createElement('div');
            bubble.className = 'msg-bubble';
            bubble.innerHTML = text; // Hỗ trợ HTML cơ bản
            
            row.appendChild(senderName);
            row.appendChild(bubble);
            chatBody.appendChild(row);
            scrollToBottom();
        }

        function handleSend() {
            const msg = inputField.value.trim();
            if(!msg) return;

            // Thêm tin nhắn của User
            addMessage(msg, 'user');
            inputField.value = '';

            // Hiện hiệu ứng typing
            typingRow.style.display = 'flex';
            chatBody.appendChild(typingRow); // Dời xuống cuối
            scrollToBottom();

            // GỌI THẬT API BACKEND FASTAPI
            fetch('http://localhost:8001/api/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    user_id: <?php echo $userid ?? 1; ?>,
                    user_name: '<?php echo addslashes($username); ?>',
                    current_lesson: '<?php echo addslashes($current_lesson_name); ?>',
                    message: msg
                })
            })
            .then(response => response.json())
            .then(data => {
                typingRow.style.display = 'none';
                if(data.success) {
                    addMessage(data.reply, 'bot');
                } else {
                    addMessage("Lỗi từ server: " + data.reply, 'bot');
                }
            })
            .catch(error => {
                typingRow.style.display = 'none';
                addMessage("Lỗi mạng: Không thể kết nối tới Gia sư AI. Hãy chắc chắn Server Python đang chạy.", 'bot');
                console.error('Error:', error);
            });
        }

        sendBtn.addEventListener('click', handleSend);
        inputField.addEventListener('keypress', function(e) {
            if(e.key === 'Enter') handleSend();
        });
    });
</script>

<?php
// Xuất footer của Moodle
echo $OUTPUT->footer();
?>
