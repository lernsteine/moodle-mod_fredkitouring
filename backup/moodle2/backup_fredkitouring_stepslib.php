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
 * Backup structure for mod_fredkitouring.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Backup structure step.
 */
class backup_fredkitouring_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');
        $touring = new backup_nested_element(
            'fredkitouring',
            ['id'],
            ['name', 'intro', 'introformat', 'buildingblock', 'wish', 'content', 'grade', 'gradeself', 'timecreated',
            'timemodified']
        );
        $responses = new backup_nested_element('responses');
        $response = new backup_nested_element('response', ['id'], ['userid', 'value', 'data', 'timemodified']);
        $entries = new backup_nested_element('entries');
        $entry = new backup_nested_element('entry', ['id'], ['userid', 'data', 'timecreated']);
        $persons = new backup_nested_element('persons');
        $person = new backup_nested_element('person', ['id'], ['userid', 'data', 'grade', 'authorid', 'timemodified']);
        $touring->add_child($responses);
        $responses->add_child($response);
        $touring->add_child($entries);
        $entries->add_child($entry);
        $touring->add_child($persons);
        $persons->add_child($person);
        $touring->set_source_table('fredkitouring', ['id' => backup::VAR_ACTIVITYID]);
        if ($userinfo) {
            $response->set_source_table('fredkitouring_response', ['fredkitouring' => backup::VAR_PARENTID]);
            $entry->set_source_table('fredkitouring_entry', ['fredkitouring' => backup::VAR_PARENTID]);
            $person->set_source_table('fredkitouring_person', ['fredkitouring' => backup::VAR_PARENTID]);
        }
        $response->annotate_ids('user', 'userid');
        $entry->annotate_ids('user', 'userid');
        $person->annotate_ids('user', 'userid');
        $person->annotate_ids('user', 'authorid');
        $touring->annotate_files('mod_fredkitouring', 'image', null);
        return $this->prepare_activity_structure($touring);
    }
}
