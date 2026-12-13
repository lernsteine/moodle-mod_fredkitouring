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
 * Restore structure for mod_fredkitouring.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore structure step.
 */
class restore_fredkitouring_activity_structure_step extends restore_activity_structure_step {

    /**
     * Paths to restore.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [new restore_path_element('fredkitouring', '/activity/fredkitouring')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('fredkitouring_response', '/activity/fredkitouring/responses/response');
            $paths[] = new restore_path_element('fredkitouring_entry', '/activity/fredkitouring/entries/entry');
            $paths[] = new restore_path_element('fredkitouring_person', '/activity/fredkitouring/persons/person');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore the instance.
     *
     * @param array $data Data.
     */
    protected function process_fredkitouring($data) {
        global $DB;
        $data = (object)$data;
        $data->course = $this->get_courseid();
        $newid = $DB->insert_record('fredkitouring', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restore one answer.
     *
     * @param array $data Data.
     */
    protected function process_fredkitouring_response($data) {
        global $DB;
        $data = (object)$data;
        $data->fredkitouring = $this->get_new_parentid('fredkitouring');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if ($data->userid) {
            $DB->insert_record('fredkitouring_response', $data);
        }
    }

    /**
     * Restore one shared entry.
     *
     * @param array $data Data.
     */
    protected function process_fredkitouring_entry($data) {
        global $DB;
        $data = (object)$data;
        $data->fredkitouring = $this->get_new_parentid('fredkitouring');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if ($data->userid) {
            $DB->insert_record('fredkitouring_entry', $data);
        }
    }

    /**
     * Restore the data of a trainer for one person and the points.
     *
     * @param array $data Data.
     */
    protected function process_fredkitouring_person($data) {
        global $DB;
        $data = (object)$data;
        $data->fredkitouring = $this->get_new_parentid('fredkitouring');
        $data->userid = $this->get_mappingid('user', $data->userid);
        $data->authorid = $data->authorid ? (int)$this->get_mappingid('user', $data->authorid) : 0;
        if ($data->userid) {
            $DB->insert_record('fredkitouring_person', $data);
        }
    }

    /**
     * Restore the pictures.
     */
    protected function after_execute() {
        $this->add_related_files('mod_fredkitouring', 'image', null);
    }
}
