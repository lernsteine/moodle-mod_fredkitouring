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

namespace mod_fredkitouring;

/**
 * Adds the wish bar to course pages in editing mode.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Before the footer: on a course page in editing mode, load the wish bar.
     *
     * @param \core\hook\output\before_footer_html_generation $hook Hook.
     */
    public static function before_footer(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE;
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }
        if (strpos((string)$PAGE->pagetype, 'course-view-') !== 0 || !$PAGE->user_is_editing()) {
            return;
        }
        $course = $PAGE->course;
        if (empty($course->id) || $course->id == SITEID) {
            return;
        }
        $context = \context_course::instance($course->id);
        if (
            !has_capability('moodle/course:manageactivities', $context)
                || !has_capability('mod/fredkitouring:addinstance', $context)
        ) {
            return;
        }
        global $USER;
        $PAGE->requires->js_call_amd('mod_fredkitouring/wishbar', 'init', [(int)$course->id, ai::available(),
            ['name' => $USER->firstname ?? '', 'manager' => true]]);
    }
}
