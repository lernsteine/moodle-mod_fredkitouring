<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Upgrade steps for mod_fredkitouring.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion Version before the upgrade.
 * @return bool
 */
function xmldb_fredkitouring_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026121000) {
        // Version 0.6 replaces scenarios and mini-apps with building blocks in the course section.
        $table = new xmldb_table('fredkitouring_response');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('fredkitouring', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('value', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('data', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fredkitouring', XMLDB_KEY_FOREIGN, ['fredkitouring'], 'fredkitouring', ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('instanceuser', XMLDB_INDEX_UNIQUE, ['fredkitouring', 'userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        foreach (['fredkitouring_attempts', 'fredkitouring_appstate'] as $old) {
            $oldtable = new xmldb_table($old);
            if ($dbman->table_exists($oldtable)) {
                $dbman->drop_table($oldtable);
            }
        }
        $main = new xmldb_table('fredkitouring');
        $grade = new xmldb_field('grade');
        if ($dbman->field_exists($main, $grade)) {
            $dbman->drop_field($main, $grade);
        }
        $default = new xmldb_field('buildingblock', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'flashcards', 'introformat');
        $dbman->change_field_default($main, $default);
        upgrade_mod_savepoint(true, 2026121000, 'fredkitouring');
    }
    if ($oldversion < 2026121100) {
        // Version 0.7: any wish becomes a built page; shared entries for pin boards, votes and the like.
        $table = new xmldb_table('fredkitouring_entry');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('fredkitouring', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('data', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fredkitouring', XMLDB_KEY_FOREIGN, ['fredkitouring'], 'fredkitouring', ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        $main = new xmldb_table('fredkitouring');
        $default = new xmldb_field('buildingblock', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'app', 'introformat');
        $dbman->change_field_default($main, $default);
        // Progress of the fixed building blocks of 0.6 does not fit built pages.
        $DB->delete_records_select(
            'fredkitouring_response',
            "fredkitouring IN (SELECT id FROM {fredkitouring} WHERE buildingblock <> 'app')"
        );
        upgrade_mod_savepoint(true, 2026121100, 'fredkitouring');
    }
    if ($oldversion < 2026121300) {
        // Version 1.0.7: data of the trainer for one person, and grades.
        $main = new xmldb_table('fredkitouring');
        $field = new xmldb_field('grade', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'content');
        if (!$dbman->field_exists($main, $field)) {
            $dbman->add_field($main, $field);
        }
        $field = new xmldb_field('gradeself', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'grade');
        if (!$dbman->field_exists($main, $field)) {
            $dbman->add_field($main, $field);
        }
        $table = new xmldb_table('fredkitouring_person');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('fredkitouring', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('data', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('grade', XMLDB_TYPE_NUMBER, '10, 5', null, null, null, null);
        $table->add_field('authorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fredkitouring', XMLDB_KEY_FOREIGN, ['fredkitouring'], 'fredkitouring', ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('authorid', XMLDB_KEY_FOREIGN, ['authorid'], 'user', ['id']);
        $table->add_index('instanceuser', XMLDB_INDEX_UNIQUE, ['fredkitouring', 'userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026121300, 'fredkitouring');
    }
    return true;
}
