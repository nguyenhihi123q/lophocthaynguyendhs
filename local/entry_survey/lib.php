<?php
// This file is part of Moodle - http://moodle.org/
//
// Library functions for Entry Survey plugin

defined('MOODLE_INTERNAL') || die();

/**
 * Check if user needs to complete the survey
 * 
 * @param int $userid User ID to check
 * @return bool True if survey is required
 */
function local_entry_survey_required($userid)
{
    global $DB;

    // Check if user has completed the survey
    $record = $DB->get_record('local_entry_survey_responses', array('userid' => $userid));

    if ($record && $record->completed == 1) {
        return false;
    }

    return true;
}

/**
 * Get survey URL
 * 
 * @return moodle_url Survey page URL
 */
function local_entry_survey_get_url()
{
    return new moodle_url('/local/entry_survey/survey.php');
}

/**
 * Save survey responses
 * 
 * @param int $userid User ID
 * @param object $data Form data
 * @return bool Success status
 */
function local_entry_survey_save_responses($userid, $data)
{
    global $DB;

    $record = new stdClass();
    $record->userid = $userid;
    $record->grade_level = $data->grade_level;
    $record->learning_goal = $data->learning_goal;
    $record->time_budget = $data->time_budget;
    $record->dominant_subject = $data->dominant_subject;
    $record->problem_solving = $data->problem_solving;
    $record->tech_literacy = $data->tech_literacy;
    $record->memory_type = $data->memory_type;
    $record->career_interest = $data->career_interest;
    $record->hobby_cluster = $data->hobby_cluster;
    $record->learning_style = $data->learning_style;
    $record->completed = 1;
    $record->timecreated = time();
    $record->timemodified = time();

    // Check if record exists
    $existing = $DB->get_record('local_entry_survey_responses', array('userid' => $userid));

    if ($existing) {
        $record->id = $existing->id;
        $record->timemodified = time();
        return $DB->update_record('local_entry_survey_responses', $record);
    } else {
        return $DB->insert_record('local_entry_survey_responses', $record);
    }
}

/**
 * Get user's survey responses
 * 
 * @param int $userid User ID
 * @return object|false Survey responses or false if not found
 */
function local_entry_survey_get_responses($userid)
{
    global $DB;
    return $DB->get_record('local_entry_survey_responses', array('userid' => $userid));
}

/**
 * Analyze survey responses and get course recommendations
 * 
 * @param object $responses Survey response object
 * @return array Recommended course shortnames with scores
 */
function local_entry_survey_get_recommendations($responses)
{
    $scores = array(
        'TINHOC' => 0,
        'SINHHOC' => 0,
        'TOANHOC' => 0,
        'VATLY' => 0,
        'HOAHOC' => 0,
        'NGUVAN' => 0,
        'LICHSU' => 0,
        'DIALY' => 0,
        'TIENGANH' => 0,
    );

    // Q2: Learning goal
    if ($responses->learning_goal == 'skill_dev') {
        $scores['TINHOC'] += 30;
        $scores['TIENGANH'] += 30;
    }

    // Q4: Dominant subject group
    switch ($responses->dominant_subject) {
        case 'math_physics':
            $scores['TOANHOC'] += 40;
            $scores['VATLY'] += 40;
            $scores['TINHOC'] += 20;
            break;
        case 'chem_bio':
            $scores['HOAHOC'] += 40;
            $scores['SINHHOC'] += 40;
            break;
        case 'lit_lang':
            $scores['NGUVAN'] += 40;
            $scores['TIENGANH'] += 40;
            break;
        case 'history_geo':
            $scores['LICHSU'] += 40;
            $scores['DIALY'] += 40;
            break;
    }

    // Q5: Problem solving - boost for programming
    if ($responses->problem_solving == 'self_explore') {
        $scores['TINHOC'] += 30;
        $scores['TOANHOC'] += 20;
    }

    // Q6: Tech literacy
    if ($responses->tech_literacy >= 3) {
        $scores['TINHOC'] += 30;
    }

    // Q7: Memory type
    switch ($responses->memory_type) {
        case 'logic':
            $scores['TOANHOC'] += 20;
            $scores['VATLY'] += 15;
            $scores['TINHOC'] += 15;
            break;
        case 'events':
            $scores['LICHSU'] += 25;
            $scores['DIALY'] += 20;
            $scores['NGUVAN'] += 15;
            break;
        case 'language':
            $scores['TIENGANH'] += 30;
            $scores['NGUVAN'] += 15;
            break;
    }

    // Q8: Career interest
    switch ($responses->career_interest) {
        case 'tech':
            $scores['TINHOC'] += 30;
            $scores['TOANHOC'] += 25;
            $scores['VATLY'] += 20;
            break;
        case 'science':
            $scores['SINHHOC'] += 30;
            $scores['HOAHOC'] += 30;
            break;
        case 'arts':
            $scores['NGUVAN'] += 30;
            $scores['TIENGANH'] += 20;
            break;
        case 'business':
            $scores['TOANHOC'] += 20;
            $scores['TIENGANH'] += 20;
            break;
    }

    // Q9: Hobby cluster
    switch ($responses->hobby_cluster) {
        case 'gaming':
            $scores['TOANHOC'] += 15;
            $scores['TINHOC'] += 25;
            break;
        case 'reading':
            $scores['NGUVAN'] += 25;
            $scores['TIENGANH'] += 20;
            break;
        case 'discovery':
            $scores['VATLY'] += 15;
            $scores['HOAHOC'] += 15;
            $scores['SINHHOC'] += 20;
            $scores['DIALY'] += 15;
            break;
    }

    // Sort by score descending
    arsort($scores);

    return $scores;
}

/**
 * Hook into page output to redirect users who need to complete the survey
 * This is called via local_entry_survey_before_footer
 */
function local_entry_survey_before_footer()
{
    global $PAGE, $SESSION, $USER;

    // Skip if not logged in
    if (!isloggedin() || isguestuser()) {
        return;
    }

    // Skip if already on survey page
    if (strpos($PAGE->url->get_path(), '/local/entry_survey/') !== false) {
        return;
    }

    // Skip for admins
    if (is_siteadmin()) {
        return;
    }

    // Check if redirect is set in session OR if user needs survey
    if (!empty($SESSION->entry_survey_redirect) || local_entry_survey_required($USER->id)) {
        // Clear the session flag
        unset($SESSION->entry_survey_redirect);

        // Redirect to survey
        redirect(new moodle_url('/local/entry_survey/survey.php'));
    }
}

/**
 * Extend navigation - alternative hook method
 * 
 * @param global_navigation $navigation
 */
function local_entry_survey_extend_navigation(global_navigation $navigation)
{
    global $PAGE, $SESSION, $USER;

    // Skip if not logged in
    if (!isloggedin() || isguestuser()) {
        return;
    }

    // Skip if already on survey page
    if (strpos($PAGE->url->get_path(), '/local/entry_survey/') !== false) {
        return;
    }

    // Skip for admins
    if (is_siteadmin()) {
        return;
    }

    // Check if user needs to complete survey
    if (local_entry_survey_required($USER->id)) {
        redirect(new moodle_url('/local/entry_survey/survey.php'));
    }
}
