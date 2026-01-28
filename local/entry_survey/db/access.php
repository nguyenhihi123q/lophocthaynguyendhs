<?php
// This file is part of Moodle - http://moodle.org/
//
// Access control for Entry Survey plugin

defined('MOODLE_INTERNAL') || die();

$capabilities = array(
    'local/entry_survey:complete' => array(
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'user' => CAP_ALLOW,
            'student' => CAP_ALLOW,
        ),
    ),
    'local/entry_survey:viewresults' => array(
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'manager' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
        ),
    ),
);
