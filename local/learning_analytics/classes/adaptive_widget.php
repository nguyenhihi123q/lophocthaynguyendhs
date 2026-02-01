<?php
namespace local_learning_analytics;

defined('MOODLE_INTERNAL') || die();

class adaptive_widget
{

    /**
     * Render widget lộ trình thích ứng
     * 
     * @param int $courseid ID khóa học
     * @return string HTML output
     */
    public static function render($courseid)
    {
        global $OUTPUT, $CFG;

        $data = [
            'courseid' => $courseid,
            'wwwroot' => $CFG->wwwroot  // Template cần biến này!
        ];

        return $OUTPUT->render_from_template('local_learning_analytics/adaptive_path_widget', $data);
    }

    /**
     * Inject widget vào course page
     * Hook này sẽ được gọi từ course/view.php hoặc format
     */
    public static function inject_to_course_page()
    {
        global $COURSE, $PAGE;

        // Chỉ hiển thị trong trang khóa học (không phải site homepage)
        if ($COURSE->id == SITEID) {
            return '';
        }

        // Kiểm tra context
        $context = \context_course::instance($COURSE->id);
        if (!has_capability('mod/quiz:attempt', $context)) {
            return ''; // Chỉ hiển thị cho học sinh, không hiển thị cho admin
        }

        return self::render($COURSE->id);
    }
}
