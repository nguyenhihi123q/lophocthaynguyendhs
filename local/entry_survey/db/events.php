<?php
// This file is part of Moodle - http://moodle.org/
//
// Event observers for Entry Survey plugin
// Redirects new users to survey after first login

defined('MOODLE_INTERNAL') || die();

$observers = array(
    array(
        'eventname' => '\core\event\user_loggedin',
        'callback' => 'local_entry_survey_observer::user_loggedin',
    ),
);
