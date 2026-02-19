<?php
/**
 * AJAX Handler: Adaptive Learning Path Recommendation
 * v3.3 - CRITICAL FIX: Quiz-pass → completed_lessons sync
 *
 * ROOT CAUSE FIXED:
 * $completed_lesson_ids was ONLY from course_modules_completion.
 * Quizzes passed with >= 50% were NOT added to completed_lessons
 * because Moodle activity completion is separate from quiz grading.
 * Now: passed quiz cmids are explicitly added to $completed_lesson_ids.
 */

define('AJAX_SCRIPT', true);
ini_set('display_errors', '0');
error_reporting(0);

function debug_log($msg) {
    try {
        $logFile = __DIR__ . '/../../debug_ajax.txt'; 
        $time = date('Y-m-d H:i:s');
        file_put_contents($logFile, "[$time] $msg\n", FILE_APPEND);
    } catch (Exception $e) {}
}

function send_json_response($data, $http_code = 200) {
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    http_response_code($http_code);
    echo json_encode($data);
    exit;
}

ob_start();

try {
    require_once('../../config.php');
    require_once($CFG->libdir . '/filelib.php');
    require_login();
    $userid = $USER->id;
    $courseid = required_param('courseid', PARAM_INT);

    // ═══════════════════════════════════════════════════════════════
    // SECTION_MAP (mirrors Python hybrid_recommender.py)
    // ═══════════════════════════════════════════════════════════════
    $SECTION_MAP = [
        'syntax' => '2', 'output' => '2', 'intro' => '2', 'cpp_basic' => '2',
        'io_stream' => '2', 'history' => '2', 'comments' => '2',
        'basic concepts' => '2', 'input_output' => '2',
        'variables' => '3', 'data_types' => '3', 'constants' => '3',
        'casting' => '3', 'operators' => '3', 'arithmetic' => '3',
        'logic' => '3', 'bitwise' => '3', 'expressions' => '3', 'math' => '3',
        'if_else' => '4', 'control_flow' => '4', 'switch_case' => '4',
        'conditions' => '4', 'conditionals' => '4', 'if_condition' => '4',
        'nested_if' => '4', 'ternary' => '4', 'ternary_operator' => '4',
        'loops' => '5', 'for_loop' => '5', 'while_loop' => '5', 'do_while' => '5',
        'break' => '5', 'continue' => '5', 'nested_loops' => '5', 'game_logic' => '5',
        'arrays' => '6', '1d_array' => '6', '2d_array' => '6', 'indexing' => '6',
        'searching' => '6', 'sorting' => '6', 'declaration' => '6',
        'access' => '6', 'multidimensional_arrays' => '6',
        'functions' => '7', 'parameters' => '7', 'recursion' => '7',
        'modular' => '7', 'reference' => '7', 'scope' => '7',
        'pointers' => '8', 'memory_address' => '8', 'dereferencing' => '8',
        'dereference' => '8', 'dynamic_memory' => '8', 'memory_management' => '8', 'nullptr' => '8',
        'strings' => '9', 'char_arrays' => '9', 'string_functions' => '9',
        'char_array' => '9', 'c strings' => '9', 'comparison' => '9',
        'struct' => '10', 'structures' => '10', 'structs' => '10',
        'custom_types' => '10', 'user_defined_types' => '10',
        'file_io' => '11', 'files' => '11', 'reading' => '11', 'writing' => '11', 'libraries' => '11',
    ];

    // ═══════════════════════════════════════════════════════════════
    // 1. GET ALL QUIZ ATTEMPTS
    // ═══════════════════════════════════════════════════════════════
    $sql_attempts = "
        SELECT qa.id, qa.quiz, qa.uniqueid, qa.sumgrades, qa.timemodified, q.name, q.grade, q.sumgrades AS quiz_maxmarks
        FROM {quiz_attempts} qa
        JOIN {quiz} q ON qa.quiz = q.id
        WHERE qa.userid = :userid AND q.course = :courseid 
        AND qa.state = 'finished'
        ORDER BY qa.timemodified ASC 
    "; 
    $attempts = $DB->get_records_sql($sql_attempts, ['userid' => $userid, 'courseid' => $courseid]);

    $latest_attempts = []; 
    foreach ($attempts as $at) {
        $latest_attempts[$at->quiz] = $at; 
    }

    $incorrect_tags = [];
    $tags_to_remove = [];
    $mastered_sections = [];
    $passed_quiz_cmids = []; // ★ NEW: cmids of passed quizzes

    debug_log("User $userid: Found " . count($latest_attempts) . " quiz attempts.");

    $has_taken_placement = false;

    foreach ($latest_attempts as $quiz_instance_id => $attempt) {
        $quiz_name_lower = \core_text::strtolower($attempt->name);
        
        $is_placement = (strpos($quiz_name_lower, 'năng lực') !== false || strpos($quiz_name_lower, 'đầu vào') !== false);
        if ($is_placement) {
             $has_taken_placement = true;
        }

        // ═══════════════════════════════════════════════════════════════
        // GRADE CHECK: Pass if >= 50%
        // Use quiz_maxmarks (sumgrades) for accurate percentage
        // ═══════════════════════════════════════════════════════════════
        $is_passed = false;
        $student_marks = $attempt->sumgrades;
        $max_marks = $attempt->quiz_maxmarks; // quiz.sumgrades (total question marks)
        
        if ($student_marks !== null && $max_marks > 0) {
            $pct = $student_marks / $max_marks;
            if ($pct >= 0.5) {
                $is_passed = true;
            }
            debug_log("Quiz '{$attempt->name}': score={$student_marks}/{$max_marks} = " . round($pct*100) . "% → " . ($is_passed ? "PASSED" : "FAILED"));
        }
        
        // ═══════════════════════════════════════════════════════════════
        // ★ FIX 1: PASSED + NOT PLACEMENT → Get CMID → add to completed
        // This is the ROOT CAUSE fix. Previously, only Moodle's
        // course_modules_completion was used, but Moodle doesn't auto-mark
        // quizzes as "complete" unless admin configured it.
        // ═══════════════════════════════════════════════════════════════
        if ($is_passed && !$is_placement) {
            // Get the course module ID (cmid) for this quiz instance
            $sql_cmid = "SELECT cm.id 
                         FROM {course_modules} cm 
                         JOIN {modules} m ON cm.module = m.id 
                         WHERE m.name = 'quiz' 
                         AND cm.instance = :qid 
                         AND cm.course = :cid";
            $cm_rec = $DB->get_record_sql($sql_cmid, ['qid' => $quiz_instance_id, 'cid' => $courseid]);
            if ($cm_rec) {
                $passed_quiz_cmids[] = intval($cm_rec->id);
                debug_log("★ PASSED quiz cmid=" . $cm_rec->id . " added to completed_lessons");
            }

            // Collect mastered tags for section-level cleanup
            $sql_qs = "SELECT DISTINCT qa.questionid FROM {question_attempts} qa WHERE qa.questionusageid = :usageid";
            $qs = $DB->get_records_sql($sql_qs, ['usageid' => $attempt->uniqueid]);
            
            if (!empty($qs)) {
                $q_ids = array_keys($qs);
                list($insql, $inparams) = $DB->get_in_or_equal($q_ids);
                $sql_tags = "SELECT DISTINCT t.name FROM {tag} t JOIN {tag_instance} ti ON t.id = ti.tagid WHERE ti.itemid $insql AND ti.component = 'core_question' AND ti.itemtype = 'question'";
                $tags = $DB->get_records_sql($sql_tags, $inparams);
                foreach ($tags as $t) {
                    $tag_lower = \core_text::strtolower($t->name);
                    $tags_to_remove[] = $tag_lower;
                    
                    if (isset($SECTION_MAP[$tag_lower])) {
                        $sec = $SECTION_MAP[$tag_lower];
                        if (!isset($mastered_sections[$sec])) {
                            $mastered_sections[$sec] = 0;
                        }
                        $mastered_sections[$sec]++;
                    }
                }
            }
        } 
        
        // ═══════════════════════════════════════════════════════════════
        // IF FAILED OR PLACEMENT: Extract incorrect answer tags
        // ═══════════════════════════════════════════════════════════════
        if (!$is_passed || $is_placement) {
             $sql_not_perfect = "
                 SELECT qa.questionid
                FROM {question_attempts} qa
                JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id
                WHERE qa.questionusageid = :usageid
                AND qas.sequencenumber = (
                    SELECT MAX(sequencenumber) 
                    FROM {question_attempt_steps} 
                    WHERE questionattemptid = qa.id
                )
                AND (qas.fraction IS NULL OR qas.fraction < 1.0)
            ";
            $wrong_qs = $DB->get_records_sql($sql_not_perfect, ['usageid' => $attempt->uniqueid]);
            
            if (!empty($wrong_qs)) {
                $q_ids = array_keys($wrong_qs);
                list($insql, $inparams) = $DB->get_in_or_equal($q_ids);
                $sql_tags = "SELECT DISTINCT t.name FROM {tag} t JOIN {tag_instance} ti ON t.id = ti.tagid WHERE ti.itemid $insql AND ti.component = 'core_question' AND ti.itemtype = 'question'";
                $tags = $DB->get_records_sql($sql_tags, $inparams);
                foreach ($tags as $t) {
                    $incorrect_tags[] = \core_text::strtolower($t->name);
                }
            }
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 4. SMART TAG CLEANUP
    // ═══════════════════════════════════════════════════════════════
    $incorrect_unique = array_unique($incorrect_tags);
    $remove_unique = array_unique($tags_to_remove);
    $final_incorrect_tags = array_diff($incorrect_unique, $remove_unique);

    // Section-level cleanup
    foreach ($mastered_sections as $sec => $mastered_count) {
        $remaining_weak_in_section = 0;
        $tags_in_section = [];
        foreach ($final_incorrect_tags as $tag) {
            $tag_lower = \core_text::strtolower($tag);
            if (isset($SECTION_MAP[$tag_lower]) && $SECTION_MAP[$tag_lower] === $sec) {
                $remaining_weak_in_section++;
                $tags_in_section[] = $tag;
            }
        }
        if ($mastered_count >= $remaining_weak_in_section && $remaining_weak_in_section > 0) {
            debug_log("★ Section $sec CLEARED: mastered=$mastered_count >= weak=$remaining_weak_in_section");
            $final_incorrect_tags = array_diff($final_incorrect_tags, $tags_in_section);
        }
    }
    $final_incorrect_tags = array_values($final_incorrect_tags);

    // ═══════════════════════════════════════════════════════════════
    // 5. COMPLETED LESSONS — ★ FIX: Merge Moodle completion + passed quizzes
    // ═══════════════════════════════════════════════════════════════
    $completed_lesson_ids = [];
    
    // Source A: Moodle activity completion tracking
    $sql_manual = "SELECT cm.id FROM {course_modules_completion} cmc 
                   JOIN {course_modules} cm ON cmc.coursemoduleid = cm.id 
                   WHERE cmc.userid = ? AND cm.course = ? AND cmc.completionstate >= 1";
    $manual_cm = $DB->get_records_sql($sql_manual, [$userid, $courseid]);
    foreach ($manual_cm as $rec) {
        $completed_lesson_ids[] = intval($rec->id);
    }
    
    // ★ Source B: Passed quizzes (>= 50%) — THIS WAS MISSING!
    foreach ($passed_quiz_cmids as $cmid) {
        if (!in_array($cmid, $completed_lesson_ids)) {
            $completed_lesson_ids[] = $cmid;
        }
    }
    
    debug_log("Completed lessons (" . count($completed_lesson_ids) . "): " . implode(', ', array_slice($completed_lesson_ids, 0, 20)));
    debug_log("Final incorrect tags (" . count($final_incorrect_tags) . "): " . implode(', ', $final_incorrect_tags));

    // ═══════════════════════════════════════════════════════════════
    // 6. CALL PYTHON API — ★ FIX 4: No cache, fresh data every request
    // The payload is built from LIVE DB queries above, never from cache.
    // ═══════════════════════════════════════════════════════════════
    $payload = [
        "user_id" => (int)$userid,
        "completed_lessons" => array_values(array_unique($completed_lesson_ids)),
        "incorrect_tags" => $final_incorrect_tags
    ];
    
    $api_url = 'http://localhost:8001/api/adaptive/path';
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    debug_log("Python API response: HTTP $http_code");

    if ($http_code === 200 && $response) {
        $data = json_decode($response, true);
        
        $sys_empty = empty($data['system_path']);
        $com_empty = empty($data['community_path']);
        if ($sys_empty && $com_empty) {
             $has_taken_placement = false;
        }
        $data['placement_status'] = $has_taken_placement ? 'completed' : 'pending';

        // ═══════════════════════════════════════════════════════════════
        // 7. ENRICH WITH MOODLE CONTEXT
        // ═══════════════════════════════════════════════════════════════
        $cm_info = get_fast_modinfo($courseid);
        
        $enrich_item = function(&$item) use ($cm_info, $completed_lesson_ids) {
            if (!is_array($item) || !isset($item['lesson_id'])) return;
            try {
                $cm = $cm_info->get_cm($item['lesson_id']);
                $title = $cm->name;
                $title = preg_replace('/^bài\s+test\s+bài\s*/iu', '', $title);
                $item['title'] = trim($title) ?: $cm->name;
                $item['url'] = $cm->url->out(false);
                
                if (in_array($item['lesson_id'], $completed_lesson_ids)) {
                    $item['is_completed'] = true;
                }
            } catch (Exception $ex) {
                if (empty($item['url'])) $item['url'] = '#';
            }
        };

        if (isset($data['system_path']) && is_array($data['system_path'])) {
            foreach ($data['system_path'] as &$pair) {
                if (isset($pair['theory'])) $enrich_item($pair['theory']);
                if (isset($pair['practice'])) $enrich_item($pair['practice']);
            }
            unset($pair);
        }

        if (isset($data['community_path']) && is_array($data['community_path'])) {
            foreach ($data['community_path'] as &$item) {
                $enrich_item($item);
            }
            unset($item);
        }
        
        send_json_response($data);
    } else {
        send_json_response(['success' => false, 'message' => 'Lỗi kết nối AI'], 500);
    }

} catch (Exception $e) {
    debug_log("FATAL: " . $e->getMessage());
    send_json_response(['success' => false, 'message' => 'Server Error'], 500);
}
?>
