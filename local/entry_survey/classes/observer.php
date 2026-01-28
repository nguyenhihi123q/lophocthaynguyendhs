<?php
// This file is part of Moodle - http://moodle.org/
//
// Observer class for Entry Survey plugin

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../lib.php');

/**
 * Event observer for entry survey
 */
class local_entry_survey_observer
{

    /**
     * Handle user login event
     * 
     * @param \core\event\user_loggedin $event
     */
    public static function user_loggedin(\core\event\user_loggedin $event)
    {
        global $DB, $SESSION;

        $userid = $event->userid;

        // Skip for guest users and admins
        if (isguestuser($userid) || is_siteadmin($userid)) {
            return;
        }

        // Check if user needs to complete survey
        if (local_entry_survey_required($userid)) {
            // Set redirect URL in session
            $SESSION->entry_survey_redirect = true;
        }
    }
}
