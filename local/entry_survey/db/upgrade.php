<?php
// This file is part of Moodle - http://moodle.org/
//
// Upgrade steps for Entry Survey plugin

defined('MOODLE_INTERNAL') || die();

/**
 * Validates and saves the responses.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_entry_survey_upgrade($oldversion)
{
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026012900) {

        // Define field ml_profile to be added to local_entry_survey_responses.
        $table = new xmldb_table('local_entry_survey_responses');

        // Add ml_profile field (Text, can be null)
        $field = new xmldb_field('ml_profile', XMLDB_TYPE_TEXT, null, null, null, null, null, 'learning_style');

        // Conditionally launch add field ml_profile.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Local entry_survey savepoint reached.
        upgrade_plugin_savepoint(true, 2026012900, 'local', 'entry_survey');
    }

    return true;
}
