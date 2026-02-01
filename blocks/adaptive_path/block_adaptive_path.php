<?php
class block_adaptive_path extends block_base
{

    public function init()
    {
        $this->title = get_string('pluginname', 'block_adaptive_path');
    }

    public function get_content()
    {
        global $COURSE;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass;

        // Gọi widget từ learning_analytics plugin
        require_once(__DIR__ . '/../../local/learning_analytics/classes/adaptive_widget.php');

        $this->content->text = \local_learning_analytics\adaptive_widget::render($COURSE->id);
        $this->content->footer = '';

        return $this->content;
    }

    public function applicable_formats()
    {
        return array('course-view' => true);
    }

    public function instance_allow_multiple()
    {
        return false;
    }

    public function has_config()
    {
        return false;
    }
}
