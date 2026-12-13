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

namespace mod_fredkitouring\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_fredkitouring\images;
use mod_fredkitouring\miniapp;

/**
 * Put a built wish into a course section (like a text and media area), or replace the page of an existing one.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class insert extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'section' => new external_value(PARAM_INT, 'Section number', VALUE_DEFAULT, 0),
            'name' => new external_value(PARAM_TEXT, 'Name for the course page', VALUE_DEFAULT, ''),
            'html' => new external_value(PARAM_RAW, 'The built page'),
            'wish' => new external_value(PARAM_TEXT, 'Wish of the trainer', VALUE_DEFAULT, ''),
            'cmid' => new external_value(PARAM_INT, 'Existing course module to update, 0 for a new one', VALUE_DEFAULT, 0),
            'images' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Name'),
                'alt' => new external_value(PARAM_TEXT, 'What it shows', VALUE_DEFAULT, ''),
                'data' => new external_value(PARAM_RAW, 'Picture as data URL', VALUE_DEFAULT, ''),
                'credit' => new external_value(PARAM_RAW, 'Credit as JSON', VALUE_DEFAULT, ''),
            ]), 'Pictures of the wish', VALUE_DEFAULT, []),
        ]);
    }

    /**
     * Check the page again and create or update the course module.
     *
     * @param int $courseid Course id.
     * @param int $section Section number.
     * @param string $name Name.
     * @param string $html Page.
     * @param string $wish Wish.
     * @param int $cmid Existing course module.
     * @param array $images Pictures.
     * @return array
     */
    public static function execute(
        int $courseid,
        int $section = 0,
        string $name = '',
        string $html = '',
        string $wish = '',
        int $cmid = 0,
        array $images = []
    ): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/fredkitouring/lib.php');
        $params = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid,
            'section' => $section, 'name' => $name, 'html' => $html, 'wish' => $wish, 'cmid' => $cmid, 'images' => $images]);
        $course = get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $page = miniapp::clean($params['html']);
        $pictures = images::check($params['images'], false);
        if ($pictures) {
            $page = miniapp::set_images($page, $pictures);
        }
        $name = trim($params['name']);
        if ($name === '') {
            $name = miniapp::title($page) ?: get_string('modulename', 'mod_fredkitouring');
        }
        $name = \core_text::substr($name, 0, 255);

        if ($params['cmid']) {
            $cm = get_coursemodule_from_id('fredkitouring', $params['cmid'], $course->id, false, MUST_EXIST);
            require_capability('mod/fredkitouring:manage', \context_module::instance($cm->id));
            $record = $DB->get_record('fredkitouring', ['id' => $cm->instance], '*', MUST_EXIST);
            $record->content = $page;
            $record->buildingblock = 'app';
            if ($params['wish'] !== '') {
                $record->wish = \core_text::substr(trim($record->wish . "\n" . $params['wish']), -4000);
            }
            $grading = fredkitouring_grading_of($page);
            if ($grading && (int)$record->grade <= 0) {
                // The changed wish gives points now: turn the grade on.
                $record->grade = 100;
                $record->gradeself = $grading === 'self' ? 1 : 0;
            }
            $record->timemodified = time();
            $DB->update_record('fredkitouring', $record);
            if ($grading) {
                $record->cmidnumber = $cm->idnumber;
                fredkitouring_update_grades($record);
            }
            images::store(\context_module::instance($cm->id), $pictures);
            rebuild_course_cache($course->id, true);
            return ['cmid' => (int)$cm->id];
        }

        require_capability('mod/fredkitouring:addinstance', $context);
        $moduleinfo = create_module((object)[
            'modulename' => 'fredkitouring',
            'course' => $course->id,
            'section' => $params['section'],
            'visible' => 1,
            'name' => $name,
            'buildingblock' => 'app',
            'content' => $page,
            'wish' => \core_text::substr($params['wish'], 0, 4000),
        ]);
        images::store(\context_module::instance($moduleinfo->coursemodule), $pictures);
        return ['cmid' => (int)$moduleinfo->coursemodule];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
        ]);
    }
}
