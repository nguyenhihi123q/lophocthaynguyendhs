<?php
class block_adaptive_nav extends block_base {
    public function init() {
        $this->title = get_string('pluginname', 'block_adaptive_nav');
    }

    public function get_content() {
        global $USER, $DB, $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass;
        
        // --- CẤU HÌNH ---
        // ID Bài kiểm tra đầu vào (ID 809 như trong danh sách sếp gửi)
        $ENTRANCE_QUIZ_CMID = 809; 
        
        // 1. Lấy dữ liệu gợi ý mới nhất từ Database
        $recommendation = $DB->get_record_sql(
            "SELECT * FROM {local_la_recommend} 
             WHERE userid = ? AND courseid = ? 
             ORDER BY timecreated DESC",
            [$USER->id, $this->page->course->id]
        );

        // --- TRƯỜNG HỢP 1: CHƯA CÓ DỮ LIỆU (Cold Start) ---
        if (!$recommendation) {
            // Link đến bài thi đầu vào
            $url = new moodle_url('/mod/quiz/view.php', ['id' => $ENTRANCE_QUIZ_CMID]);
            
            $this->content->text = "
                <div class='alert alert-warning' style='margin-bottom:10px'>
                    <strong>👋 Chào $USER->firstname!</strong><br>
                    Chưa có dữ liệu phân tích. Hãy làm bài kiểm tra đầu vào để nhận lộ trình cá nhân hóa.
                </div>
            ";
            $this->content->text .= $OUTPUT->single_button($url, 'Làm bài kiểm tra năng lực', 'get', ['class' => 'btn-primary btn-block']);
        } 
        
        // --- TRƯỜNG HỢP 2: ĐÃ CÓ GỢI Ý (Hiển thị bài học) ---
        else {
            $suggested_id = $recommendation->suggested_cmid;
            $reason_code = $recommendation->reason;
            
            // Xử lý màu sắc dựa trên lý do
            $alert_class = 'alert-info'; // Mặc định màu xanh dương
            $msg_title = "📌 Gợi ý bài học tiếp theo";
            
            if (strpos($reason_code, 'remedial') !== false) {
                $alert_class = 'alert-danger'; // Màu đỏ (Cảnh báo yếu)
                $msg_title = "⚠️ Cần ôn tập lại (Điểm thấp)";
                $msg_desc = "Dựa trên kết quả vừa rồi, đây là bài học phù hợp nhất để bạn củng cố kiến thức:";
            } elseif (strpos($reason_code, 'advanced') !== false) {
                $alert_class = 'alert-success'; // Màu xanh lá (Giỏi)
                $msg_title = "🌟 Xuất sắc! Thử thách tiếp theo";
                $msg_desc = "Bạn đã nắm vững kiến thức! Hãy thử sức với bài nâng cao này:";
            } else {
                $msg_desc = "Tiếp tục lộ trình học tập của bạn với bài:";
            }

            // Lấy thông tin chi tiết bài học để tạo Link chuẩn
            try {
                // Hàm này lấy thông tin module (tên, loại: page/quiz/assign...) từ ID
                $cm = get_coursemodule_from_id('', $suggested_id);
                
                if ($cm) {
                    // 👇 [QUAN TRỌNG] Tạo link động dựa trên loại module
                    // Ví dụ: /mod/page/view.php?id=15 hoặc /mod/quiz/view.php?id=...
                    $url = new moodle_url("/mod/$cm->modname/view.php", ['id' => $cm->id]);
                    $btn_text = "Vào học ngay ($cm->name)";
                    
                    // Hiển thị ra màn hình
                    $this->content->text = "
                        <div class='alert $alert_class' style='margin-bottom:10px'>
                            <strong>$msg_title</strong><br>
                            $msg_desc
                        </div>
                    ";
                    $this->content->text .= $OUTPUT->single_button($url, $btn_text, 'get', ['class' => 'btn-primary btn-block']);
                    
                } else {
                    $this->content->text = "<div class='alert alert-secondary'>Không tìm thấy bài học (ID: $suggested_id)</div>";
                }
            } catch (Exception $e) {
                $this->content->text = "<div class='alert alert-danger'>Lỗi link bài học</div>";
            }
        }

        return $this->content;
    }
}