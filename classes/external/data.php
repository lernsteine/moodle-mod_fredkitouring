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
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Data of a built wish: own data of the person (load, save), shared entries (list, add, remove), the
 * first names of the course participants (people), data a trainer keeps for one person (forme, personload,
 * personsave, personall) and points for the gradebook (grade).
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class data extends external_api {
    /** @var int Largest own data in bytes. */
    const MAXOWN = 61440;

    /** @var int Largest shared entry in bytes. */
    const MAXENTRY = 10240;

    /** @var int Most shared entries per built wish. */
    const MAXENTRIES = 2000;

    /** @var int Most shared entries returned by list. */
    const LISTLIMIT = 500;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
            'action' => new external_value(
                PARAM_ALPHA,
                'load, save, list, add, remove, people, forme, personload, personsave, personall or grade'
            ),
            'value' => new external_value(
                PARAM_RAW,
                'JSON for save, add, personsave and grade, entry id for remove',
                VALUE_DEFAULT,
                ''
            ),
            'userid' => new external_value(
                PARAM_INT,
                'Person for personload, personsave and grade (0 = oneself)',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Run the action.
     *
     * @param int $cmid Course module id.
     * @param string $action Action.
     * @param string $value Value.
     * @param int $userid Person for the actions of trainers.
     * @return array With result as JSON.
     */
    public static function execute(int $cmid, string $action, string $value = '', int $userid = 0): array {
        global $DB, $USER;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['cmid' => $cmid, 'action' => $action, 'value' => $value, 'userid' => $userid]
        );
        $cm = get_coursemodule_from_id('fredkitouring', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/fredkitouring:view', $context);
        $id = (int)$cm->instance;
        $action = $params['action'];
        $target = (int)$params['userid'];
        $fortrainer = in_array($action, ['personload', 'personsave', 'personall'])
            || ($action === 'grade' && $target && $target !== (int)$USER->id);
        if ($fortrainer) {
            // Data for other persons: only trainers, only for participants they see.
            require_capability('mod/fredkitouring:manage', $context);
            if (
                $action !== 'personall' && !\mod_fredkitouring\participants::allowed(
                    \context_course::instance($cm->course),
                    \cm_info::create($cm),
                    $target
                )
            ) {
                throw new \invalid_parameter_exception('Unknown participant.');
            }
        } else if ($action !== 'list' && $action !== 'people') {
            require_capability('mod/fredkitouring:play', $context);
        }
        $manager = has_capability('mod/fredkitouring:manage', $context);

        switch ($action) {
            case 'load':
                $data = $DB->get_field('fredkitouring_response', 'data', ['fredkitouring' => $id, 'userid' => $USER->id]);
                return ['result' => $data ?: 'null'];

            case 'save':
                $json = self::check_json($params['value'], self::MAXOWN);
                $record = $DB->get_record('fredkitouring_response', ['fredkitouring' => $id, 'userid' => $USER->id]);
                if ($record) {
                    $record->data = $json;
                    $record->timemodified = time();
                    $DB->update_record('fredkitouring_response', $record);
                } else {
                    $DB->insert_record('fredkitouring_response', (object)['fredkitouring' => $id, 'userid' => $USER->id,
                        'data' => $json, 'timemodified' => time()]);
                }
                return ['result' => 'true'];

            case 'list':
                return ['result' => json_encode(self::entries($id, (int)$USER->id), JSON_UNESCAPED_UNICODE)];

            case 'people':
                return ['result' => json_encode(\mod_fredkitouring\participants::list(
                    \context_course::instance($cm->course),
                    \cm_info::create($cm),
                    $manager
                ), JSON_UNESCAPED_UNICODE)];

            case 'forme':
                $data = $DB->get_field('fredkitouring_person', 'data', ['fredkitouring' => $id, 'userid' => $USER->id]);
                return ['result' => $data ?: 'null'];

            case 'personload':
                $data = $DB->get_field('fredkitouring_person', 'data', ['fredkitouring' => $id, 'userid' => $target]);
                return ['result' => $data ?: 'null'];

            case 'personsave':
                $json = self::check_json($params['value'], self::MAXOWN);
                self::store_person($id, $target, ['data' => $json === 'null' ? null : $json]);
                return ['result' => 'true'];

            case 'personall':
                $allowed = \mod_fredkitouring\participants::users(
                    \context_course::instance($cm->course),
                    \cm_info::create($cm)
                );
                $all = new \stdClass();
                foreach (
                    $DB->get_records_select(
                        'fredkitouring_person',
                        'fredkitouring = ? AND data IS NOT NULL',
                        [$id],
                        '',
                        'id, userid, data'
                    ) as $record
                ) {
                    if (isset($allowed[$record->userid])) {
                        $all->{$record->userid} = json_decode($record->data);
                    }
                }
                return ['result' => json_encode($all, JSON_UNESCAPED_UNICODE)];

            case 'grade':
                return ['result' => self::grade($cm, $fortrainer ? $target : (int)$USER->id, $params['value'], $fortrainer)
                    ? 'true' : 'false'];

            case 'add':
                $json = self::check_json($params['value'], self::MAXENTRY);
                if ($DB->count_records('fredkitouring_entry', ['fredkitouring' => $id]) >= self::MAXENTRIES) {
                    throw new \moodle_exception('error:toomanyentries', 'mod_fredkitouring');
                }
                $entry = (object)['fredkitouring' => $id, 'userid' => $USER->id, 'data' => $json, 'timecreated' => time()];
                $entry->id = $DB->insert_record('fredkitouring_entry', $entry);
                return ['result' => json_encode(
                    self::export($entry, (int)$USER->id, $USER->firstname),
                    JSON_UNESCAPED_UNICODE
                )];

            case 'remove':
                $entry = $DB->get_record('fredkitouring_entry', ['id' => (int)$params['value'], 'fredkitouring' => $id]);
                if (!$entry) {
                    return ['result' => 'false'];
                }
                if ((int)$entry->userid !== (int)$USER->id && !$manager) {
                    throw new \required_capability_exception($context, 'mod/fredkitouring:manage', 'nopermissions', '');
                }
                $DB->delete_records('fredkitouring_entry', ['id' => $entry->id]);
                return ['result' => 'true'];
        }
        throw new \invalid_parameter_exception('Unknown action.');
    }

    /**
     * Store data or points for one person (insert or update the row).
     *
     * @param int $instanceid Instance.
     * @param int $userid Person.
     * @param array $fields Fields to set (data, grade).
     */
    protected static function store_person(int $instanceid, int $userid, array $fields): void {
        global $DB, $USER;
        $record = $DB->get_record('fredkitouring_person', ['fredkitouring' => $instanceid, 'userid' => $userid]);
        if (!$record) {
            $record = (object)['fredkitouring' => $instanceid, 'userid' => $userid, 'data' => null, 'grade' => null];
        }
        foreach ($fields as $key => $val) {
            $record->$key = $val;
        }
        $record->authorid = (int)$USER->id;
        $record->timemodified = time();
        if (!empty($record->id)) {
            $DB->update_record('fredkitouring_person', $record);
        } else {
            $DB->insert_record('fredkitouring_person', $record);
        }
    }

    /**
     * Points for the gradebook. The page reports points and its own maximum; the gradebook gets the same share of
     * the maximum grade of the activity. Null points remove the grade.
     *
     * @param \stdClass $cm Course module.
     * @param int $userid Person.
     * @param string $value JSON {points, max}.
     * @param bool $bytrainer Whether a trainer grades someone.
     * @return bool False if the activity has no grade or participants may not report their own points.
     */
    protected static function grade(\stdClass $cm, int $userid, string $value, bool $bytrainer): bool {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/fredkitouring/lib.php');
        $instance = $DB->get_record('fredkitouring', ['id' => $cm->instance], '*', MUST_EXIST);
        if ((int)$instance->grade <= 0) {
            return false;
        }
        if (
            !$bytrainer && empty($instance->gradeself)
            && !has_capability('mod/fredkitouring:manage', \context_module::instance($cm->id))
        ) {
            return false;
        }
        $given = json_decode(self::check_json($value, 200), true);
        $points = is_array($given) ? ($given['points'] ?? null) : $given;
        $grade = null;
        if ($points !== null) {
            if (!is_numeric($points)) {
                throw new \invalid_parameter_exception('Points must be a number.');
            }
            $max = is_array($given) && is_numeric($given['max'] ?? null) && $given['max'] > 0
                ? (float)$given['max'] : (float)$instance->grade;
            $grade = round(max(0, min(1, (float)$points / $max)) * (int)$instance->grade, 5);
        }
        self::store_person((int)$instance->id, $userid, ['grade' => $grade]);
        fredkitouring_update_grades($instance, $userid);
        return true;
    }

    /**
     * Check that a value is JSON and not too large.
     *
     * @param string $value Value.
     * @param int $max Largest size in bytes.
     * @return string
     */
    protected static function check_json(string $value, int $max): string {
        if (strlen($value) > $max) {
            throw new \moodle_exception('error:toolarge', 'mod_fredkitouring');
        }
        if ($value !== 'null' && json_decode($value) === null) {
            throw new \invalid_parameter_exception('Value must be JSON.');
        }
        return $value;
    }

    /**
     * Shared entries of a built wish, newest last.
     *
     * @param int $instanceid Instance id.
     * @param int $userid Current user.
     * @return array
     */
    public static function entries(int $instanceid, int $userid): array {
        global $DB;
        $sql = 'SELECT e.id, e.userid, e.data, e.timecreated, u.firstname
                  FROM {fredkitouring_entry} e
                  JOIN {user} u ON u.id = e.userid
                 WHERE e.fredkitouring = ?
              ORDER BY e.timecreated DESC, e.id DESC';
        $records = $DB->get_records_sql($sql, [$instanceid], 0, self::LISTLIMIT);
        $list = [];
        foreach (array_reverse($records) as $record) {
            $list[] = self::export($record, $userid, $record->firstname);
        }
        return $list;
    }

    /**
     * One entry as the page sees it.
     *
     * @param \stdClass $entry Entry.
     * @param int $userid Current user.
     * @param string $firstname First name of the author.
     * @return array
     */
    protected static function export(\stdClass $entry, int $userid, string $firstname): array {
        return [
            'id' => (int)$entry->id,
            'data' => json_decode($entry->data),
            'name' => $firstname,
            'mine' => (int)$entry->userid === $userid,
            'time' => (int)$entry->timecreated,
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'result' => new external_value(PARAM_RAW, 'Result as JSON'),
        ]);
    }
}
