<?php
// This file is part of Moodle - http://moodle.org/
//
// Settings for Entry Survey plugin

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Add a new category for Entry Survey reports
    $ADMIN->add('reports', new admin_externalpage(
        'local_entry_survey_report',
        get_string('pluginname', 'local_entry_survey'),
        new moodle_url('/local/entry_survey/report.php'),
        'local/entry_survey:viewresults'
    ));
}
