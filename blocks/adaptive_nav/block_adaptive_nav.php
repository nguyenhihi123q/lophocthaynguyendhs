<?php
defined('MOODLE_INTERNAL') || die();

class block_adaptive_nav extends block_base {
    public function init() {
        $this->title = get_string('pluginname', 'block_adaptive_nav');
    }

    public function get_content() {
        global $USER, $COURSE, $DB;
        if ($this->content !== null) return $this->content;

        $this->content = new stdClass();
        $this->content->text = '';

        $rec = $DB->get_record('local_la_recommend', ['userid' => $USER->id, 'courseid' => $COURSE->id]);

        if ($rec) {
            $cm = get_coursemodule_from_id('', $rec->suggested_cmid);
            if ($cm) {
                $url = new moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $cm->id]);
                $reason_text = get_string('reason_' . $rec->reason, 'block_adaptive_nav');

                // 1. Hiển thị đề xuất chính
                $html = html_writer::start_div('adaptive-card p-2 border rounded mb-2 bg-light border-primary');
                $html .= html_writer::tag('small', $reason_text, ['class' => 'font-weight-bold text-primary']);
                $html .= html_writer::link($url, '➔ ' . $cm->name, ['class' => 'h6 d-block mt-1 text-dark']);
                $html .= html_writer::end_div();

                // 2. NẾU LÀ HỌC SINH GIỎI: Hiển thị thêm tùy chọn nâng cao
                if ($rec->reason === 'advanced') {
                    $adv_id = \local_learning_analytics\analytics_helper::get_challenge_activity($COURSE->id);
                    if ($adv_id) {
                        $adv_cm = get_coursemodule_from_id('', $adv_id);
                        $adv_url = new moodle_url('/mod/' . $adv_cm->modname . '/view.php', ['id' => $adv_cm->id]);
                        
                        $html .= html_writer::start_div('advanced-option p-2 border border-success rounded bg-white mt-3');
                        $html .= html_writer::tag('small', '🚀 Thử thách dành riêng cho bạn', ['class' => 'text-success font-weight-bold']);
                        $html .= html_writer::link($adv_url, '➔ ' . $adv_cm->name, ['class' => 'd-block small mt-1 text-success']);
                        $html .= html_writer::end_div();
                    }
                }
                $this->content->text = $html;
            }
        } else {
            $this->content->text = get_string('no_rec', 'block_adaptive_nav');
        }
        return $this->content;
    }
}