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
 * Library functions for mod_fredkitouring.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Features supported by this module. Like a text and media area: no page of its own.
 *
 * @param string $feature FEATURE_xx constant.
 * @return mixed
 */
function fredkitouring_supports($feature) {
    switch ($feature) {
        case FEATURE_NO_VIEW_LINK:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_GRADE_HAS_GRADE:
            return true;
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_GRADE_OUTCOMES:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_INTERACTIVECONTENT;
        default:
            return null;
    }
}

/**
 * Turn the form data into a record. A new wish is built by FredKI, a change request changes the page.
 *
 * @param stdClass $data Form data.
 * @param stdClass|null $current Stored record when editing.
 * @return stdClass
 */
function fredkitouring_prepare($data, $current = null) {
    $lang = current_language();
    $wish = trim($data->wish ?? '');
    $change = trim($data->change ?? '');
    if (!$current) {
        if (empty($data->content)) {
            // From the activity form; the wish bar brings a page that is already built.
            $data->content = \mod_fredkitouring\ai::available() && $wish !== ''
                ? \mod_fredkitouring\miniapp::create($wish, $lang)
                : \mod_fredkitouring\miniapp::sample();
        }
        $data->buildingblock = 'app';
        if (!isset($data->grade)) {
            // From the wish bar: a wish that gives points turns the grade on.
            $grading = fredkitouring_grading_of($data->content);
            $data->grade = $grading ? 100 : 0;
            $data->gradeself = $grading === 'self' ? 1 : 0;
        }
    } else if ($change !== '' && ($current->buildingblock ?? '') === 'app' && \mod_fredkitouring\ai::available()) {
        $data->content = \mod_fredkitouring\miniapp::change($current->content, $change, $lang);
        $data->wish = core_text::substr(trim($current->wish . "\n" . $change), -4000);
    } else {
        unset($data->content);
        $data->wish = $current->wish;
    }
    if (empty($data->name)) {
        $data->name = (!empty($data->content) ? \mod_fredkitouring\miniapp::title($data->content) : '')
            ?: get_string('modulename', 'mod_fredkitouring');
    }
    if (!isset($data->intro)) {
        $data->intro = '';
        $data->introformat = FORMAT_HTML;
    }
    if (isset($data->grade)) {
        // Only points; a scale or no grade is stored as 0.
        $data->grade = max(0, (int)$data->grade);
    }
    if (isset($data->gradeself)) {
        $data->gradeself = empty($data->gradeself) ? 0 : 1;
    }
    return $data;
}

/**
 * Who gives points in a built page, from its data (settings.grading): "trainer", "self" or null for no grade.
 *
 * @param string|null $html Page.
 * @return string|null
 */
function fredkitouring_grading_of($html) {
    $data = \mod_fredkitouring\miniapp::data_of((string)$html);
    $grading = is_array($data) && is_array($data['settings'] ?? null) ? ($data['settings']['grading'] ?? null) : null;
    if ($grading === 'self' || $grading === 'trainer') {
        return $grading;
    }
    return null;
}

/**
 * Add a new instance.
 *
 * @param stdClass $data Data.
 * @param mod_fredkitouring_mod_form|null $mform The form.
 * @return int New instance id.
 */
function fredkitouring_add_instance($data, $mform = null) {
    global $DB;
    $data = fredkitouring_prepare($data);
    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->id = $DB->insert_record('fredkitouring', $data);
    fredkitouring_grade_item_update($data);
    return $data->id;
}

/**
 * Update an instance.
 *
 * @param stdClass $data Data.
 * @param mod_fredkitouring_mod_form|null $mform The form.
 * @return bool
 */
function fredkitouring_update_instance($data, $mform = null) {
    global $DB;
    $current = $DB->get_record('fredkitouring', ['id' => $data->instance], '*', MUST_EXIST);
    $data = fredkitouring_prepare($data, $current);
    $data->id = $data->instance;
    $data->timemodified = time();
    $DB->update_record('fredkitouring', $data);
    $instance = $DB->get_record('fredkitouring', ['id' => $data->id]);
    $instance->cmidnumber = $data->cmidnumber ?? null;
    fredkitouring_update_grades($instance);
    return true;
}

/**
 * Delete an instance and all answers.
 *
 * @param int $id Instance id.
 * @return bool
 */
function fredkitouring_delete_instance($id) {
    global $DB;
    if (!$DB->record_exists('fredkitouring', ['id' => $id])) {
        return false;
    }
    $instance = $DB->get_record('fredkitouring', ['id' => $id]);
    $DB->delete_records('fredkitouring_response', ['fredkitouring' => $id]);
    $DB->delete_records('fredkitouring_entry', ['fredkitouring' => $id]);
    $DB->delete_records('fredkitouring_person', ['fredkitouring' => $id]);
    $DB->delete_records('fredkitouring', ['id' => $id]);
    fredkitouring_grade_item_delete($instance);
    return true;
}

/**
 * Create, change or remove the grade item of a wish.
 *
 * @param stdClass $instance Instance (with grade and, if known, cmidnumber).
 * @param array|string|null $grades Grades, 'reset' or null.
 * @return int GRADE_UPDATE_OK or an error code.
 */
function fredkitouring_grade_item_update($instance, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    if (empty($instance->grade) || $instance->grade <= 0) {
        // Without a grade the wish has no item in the gradebook.
        return fredkitouring_grade_item_delete($instance);
    }
    $params = ['itemname' => $instance->name, 'gradetype' => GRADE_TYPE_VALUE, 'grademax' => $instance->grade,
        'grademin' => 0];
    if (isset($instance->cmidnumber)) {
        $params['idnumber'] = $instance->cmidnumber;
    }
    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }
    return grade_update('mod/fredkitouring', $instance->course, 'mod', 'fredkitouring', $instance->id, 0, $grades, $params);
}

/**
 * Remove the grade item of a wish.
 *
 * @param stdClass|false $instance Instance.
 * @return int
 */
function fredkitouring_grade_item_delete($instance) {
    global $CFG;
    if (!$instance) {
        return GRADE_UPDATE_OK;
    }
    require_once($CFG->libdir . '/gradelib.php');
    return grade_update(
        'mod/fredkitouring',
        $instance->course,
        'mod',
        'fredkitouring',
        $instance->id,
        0,
        null,
        ['deleted' => 1]
    );
}

/**
 * Points of people in a wish.
 *
 * @param stdClass $instance Instance.
 * @param int $userid One person or 0 for all.
 * @return array Grades by user id (userid, rawgrade, usermodified, dategraded, datesubmitted).
 */
function fredkitouring_get_user_grades($instance, $userid = 0) {
    global $DB;
    $params = ['id' => $instance->id];
    $where = 'fredkitouring = :id AND grade IS NOT NULL';
    if ($userid) {
        $where .= ' AND userid = :userid';
        $params['userid'] = $userid;
    }
    $grades = [];
    foreach ($DB->get_records_select('fredkitouring_person', $where, $params) as $record) {
        $grades[$record->userid] = (object)[
            'userid' => $record->userid,
            'rawgrade' => $record->grade,
            'usermodified' => $record->authorid ?: $record->userid,
            'dategraded' => $record->timemodified,
            'datesubmitted' => $record->timemodified,
        ];
    }
    return $grades;
}

/**
 * Send the points of people to the gradebook.
 *
 * @param stdClass $instance Instance.
 * @param int $userid One person or 0 for all.
 * @param bool $nullifnone Send an empty grade if the person has none.
 */
function fredkitouring_update_grades($instance, $userid = 0, $nullifnone = true) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    if (empty($instance->grade) || $instance->grade <= 0) {
        fredkitouring_grade_item_update($instance);
        return;
    }
    $grades = fredkitouring_get_user_grades($instance, $userid);
    if (!$grades && $userid && $nullifnone) {
        $grades = [$userid => (object)['userid' => $userid, 'rawgrade' => null]];
    }
    fredkitouring_grade_item_update($instance, $grades ?: null);
}

/**
 * Whether a scale is used (wishes only give points).
 *
 * @param int $instanceid Instance.
 * @param int $scaleid Scale.
 * @return bool
 */
function fredkitouring_scale_used($instanceid, $scaleid) {
    return false;
}

/**
 * Whether a scale is used anywhere (wishes only give points).
 *
 * @param int $scaleid Scale.
 * @return bool
 */
function fredkitouring_scale_used_anywhere($scaleid) {
    return false;
}

/**
 * Remove all grades of wishes in a course (course reset).
 *
 * @param int $courseid Course.
 * @param string $type Type.
 */
function fredkitouring_reset_gradebook($courseid, $type = '') {
    global $DB;
    $sql = 'SELECT t.*, cm.idnumber AS cmidnumber
              FROM {fredkitouring} t
              JOIN {course_modules} cm ON cm.instance = t.id
              JOIN {modules} m ON m.id = cm.module AND m.name = :name
             WHERE t.course = :course';
    foreach ($DB->get_records_sql($sql, ['name' => 'fredkitouring', 'course' => $courseid]) as $instance) {
        fredkitouring_grade_item_update($instance, 'reset');
    }
}

/**
 * Information for the course page.
 *
 * @param stdClass $coursemodule Course module.
 * @return cached_cm_info
 */
function fredkitouring_get_coursemodule_info($coursemodule) {
    global $DB;
    $instance = $DB->get_record('fredkitouring', ['id' => $coursemodule->instance], 'id, name, buildingblock');
    if (!$instance) {
        return null;
    }
    $info = new cached_cm_info();
    $info->name = $instance->name;
    $info->customdata = ['block' => $instance->buildingblock];
    return $info;
}

/**
 * Show the built wish directly in the course section: a frame without border in the look of the theme.
 *
 * @param cm_info $cm Course module.
 */
function fredkitouring_cm_info_view(cm_info $cm) {
    global $DB, $USER, $PAGE, $OUTPUT;
    static $jsadded = false;
    $instance = $DB->get_record('fredkitouring', ['id' => $cm->instance]);
    if (!$instance) {
        return;
    }
    $context = context_module::instance($cm->id);
    $manager = has_capability('mod/fredkitouring:manage', $context);
    if ($instance->buildingblock !== 'app' || trim((string)$instance->content) === '') {
        // Building blocks of version 0.6 are no longer shown.
        $cm->set_content($manager ? html_writer::div(
            get_string('unsupported', 'mod_fredkitouring'),
            'alert alert-info'
        ) : '', true);
        return;
    }
    $canplay = isloggedin() && !isguestuser() && has_capability('mod/fredkitouring:play', $context);
    $page = \mod_fredkitouring\miniapp::document($instance->content);
    $stored = \mod_fredkitouring\images::stored($context);
    $cm->set_content($OUTPUT->render_from_template('mod_fredkitouring/app', [
        'cmid' => $cm->id,
        'title' => format_string($instance->name),
        'canplay' => $canplay ? 1 : 0,
        'canmanage' => $manager ? 1 : 0,
        'graded' => (int)($instance->grade ?? 0) > 0 ? 1 : 0,
        'editing' => ($manager && $PAGE->user_is_editing()) ? 1 : 0,
        'courseid' => $cm->course,
        'pagejson' => json_encode($page, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        'credits' => \mod_fredkitouring\images::credits_html($stored),
        'imagesjson' => json_encode(
            array_map(function ($p) {
                return ['name' => $p['name'], 'url' => $p['url']];
            }, $stored),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
        ),
        'storedjson' => ($manager && $PAGE->user_is_editing())
            ? json_encode($instance->content, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : '',
    ]), true);
    if (!$jsadded) {
        $jsadded = true;
        $me = ['name' => $USER->firstname ?? '', 'manager' => $manager];
        $PAGE->requires->js_call_amd('mod_fredkitouring/app', 'init', [$me, \mod_fredkitouring\ai::available()]);
    }
}

/**
 * Reset course: delete answers if asked.
 *
 * @param stdClass $data Reset form data.
 * @return array Status.
 */
function fredkitouring_reset_userdata($data) {
    global $DB;
    $status = [];
    if (!empty($data->reset_fredkitouring)) {
        foreach (['fredkitouring_response', 'fredkitouring_entry', 'fredkitouring_person'] as $table) {
            $DB->delete_records_select(
                $table,
                'fredkitouring IN (SELECT id FROM {fredkitouring} WHERE course = ?)',
                [$data->courseid]
            );
        }
        if (empty($data->reset_gradebook_grades)) {
            fredkitouring_reset_gradebook($data->courseid);
        }
        $status[] = ['component' => get_string('modulenameplural', 'mod_fredkitouring'),
            'item' => get_string('resetanswers', 'mod_fredkitouring'), 'error' => false];
    }
    return $status;
}

/**
 * Elements of the course reset form.
 *
 * @param MoodleQuickForm $mform Form.
 */
function fredkitouring_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'fredkitouringheader', get_string('modulenameplural', 'mod_fredkitouring'));
    $mform->addElement('advcheckbox', 'reset_fredkitouring', get_string('resetanswers', 'mod_fredkitouring'));
}

/**
 * Defaults of the course reset form.
 *
 * @param stdClass $course Course.
 * @return array
 */
function fredkitouring_reset_course_form_defaults($course) {
    return ['reset_fredkitouring' => 1];
}

/**
 * Serve the pictures of a wish.
 *
 * @param stdClass $course Course.
 * @param stdClass $cm Course module.
 * @param context $context Context.
 * @param string $filearea File area.
 * @param array $args Arguments.
 * @param bool $forcedownload Force download.
 * @param array $options Options.
 * @return bool False if not found.
 */
function fredkitouring_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_MODULE || $filearea !== 'image') {
        return false;
    }
    require_course_login($course, true, $cm);
    require_capability('mod/fredkitouring:view', $context);
    $itemid = (int)array_shift($args);
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'mod_fredkitouring', 'image', $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, DAYSECS, 0, $forcedownload, $options);
}
