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

namespace mod_fredkitouring\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: own data and shared entries of people in a built wish; wishes of trainers go to FredKI.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] Tables with data of people. */
    const TABLES = ['fredkitouring_response', 'fredkitouring_entry', 'fredkitouring_person'];

    /**
     * Describe the stored and sent data.
     *
     * @param collection $collection Collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('fredkitouring_response', [
            'userid' => 'privacy:metadata:response:userid',
            'data' => 'privacy:metadata:response:data',
            'timemodified' => 'privacy:metadata:response:timemodified',
        ], 'privacy:metadata:response');
        $collection->add_database_table('fredkitouring_entry', [
            'userid' => 'privacy:metadata:entry:userid',
            'data' => 'privacy:metadata:entry:data',
            'timecreated' => 'privacy:metadata:entry:timecreated',
        ], 'privacy:metadata:entry');
        $collection->add_database_table('fredkitouring_person', [
            'userid' => 'privacy:metadata:person:userid',
            'data' => 'privacy:metadata:person:data',
            'grade' => 'privacy:metadata:person:grade',
            'authorid' => 'privacy:metadata:person:authorid',
            'timemodified' => 'privacy:metadata:person:timemodified',
        ], 'privacy:metadata:person');
        $collection->add_subsystem_link('core_grades', [], 'privacy:metadata:core_grades');
        $collection->add_external_location_link('fredki', [
            'wish' => 'privacy:metadata:fredki:wish',
            'document' => 'privacy:metadata:fredki:document',
        ], 'privacy:metadata:fredki');
        return $collection;
    }

    /**
     * SQL that finds course modules of this plugin with data of a table.
     *
     * @param string $table Table.
     * @return string
     */
    protected static function join(string $table): string {
        return "FROM {context} ctx
                JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
                JOIN {modules} m ON m.id = cm.module AND m.name = 'fredkitouring'
                JOIN {" . $table . "} r ON r.fredkitouring = cm.instance";
    }

    /**
     * Contexts with data of a person.
     *
     * @param int $userid User id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        foreach (self::TABLES as $table) {
            $contextlist->add_from_sql(
                'SELECT ctx.id ' . self::join($table) . ' WHERE r.userid = :userid',
                ['level' => CONTEXT_MODULE, 'userid' => $userid]
            );
        }
        $contextlist->add_from_sql(
            'SELECT ctx.id ' . self::join('fredkitouring_person') . ' WHERE r.authorid = :userid',
            ['level' => CONTEXT_MODULE, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * People with data in a context.
     *
     * @param userlist $userlist List.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        foreach (self::TABLES as $table) {
            $userlist->add_from_sql(
                'userid',
                'SELECT r.userid ' . self::join($table) . ' WHERE ctx.id = :ctxid',
                ['level' => CONTEXT_MODULE, 'ctxid' => $context->id]
            );
        }
        $userlist->add_from_sql('authorid', 'SELECT r.authorid ' . self::join('fredkitouring_person') .
            ' WHERE ctx.id = :ctxid AND r.authorid > 0', ['level' => CONTEXT_MODULE, 'ctxid' => $context->id]);
    }

    /**
     * Export the data of a person.
     *
     * @param approved_contextlist $contextlist Contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $cm = get_coursemodule_from_id('fredkitouring', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $own = $DB->get_record('fredkitouring_response', ['fredkitouring' => $cm->instance, 'userid' => $userid]);
            $entries = $DB->get_records(
                'fredkitouring_entry',
                ['fredkitouring' => $cm->instance, 'userid' => $userid],
                'timecreated'
            );
            $person = $DB->get_record('fredkitouring_person', ['fredkitouring' => $cm->instance, 'userid' => $userid]);
            if ($person) {
                writer::with_context($context)->export_data([get_string('privacy:person', 'mod_fredkitouring')], (object)[
                    'data' => json_decode((string)$person->data),
                    'grade' => $person->grade,
                    'timemodified' => transform::datetime($person->timemodified),
                ]);
            }
            if (!$own && !$entries) {
                continue;
            }
            $export = (object)[
                'owndata' => $own ? json_decode((string)$own->data) : null,
                'timemodified' => $own ? transform::datetime($own->timemodified) : null,
                'entries' => array_values(array_map(function ($e) {
                    return ['data' => json_decode($e->data), 'timecreated' => transform::datetime($e->timecreated)];
                }, $entries)),
            ];
            writer::with_context($context)->export_data([get_string('privacy:response', 'mod_fredkitouring')], $export);
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context Context.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_module && ($cm = get_coursemodule_from_id('fredkitouring', $context->instanceid))) {
            foreach (self::TABLES as $table) {
                $DB->delete_records($table, ['fredkitouring' => $cm->instance]);
            }
        }
    }

    /**
     * Delete the data of a person.
     *
     * @param approved_contextlist $contextlist Contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_module && ($cm = get_coursemodule_from_id('fredkitouring', $context->instanceid))) {
                foreach (self::TABLES as $table) {
                    $DB->delete_records($table, ['fredkitouring' => $cm->instance, 'userid' => $userid]);
                }
                // What the person stored for others belongs to them; only the author is removed.
                $DB->set_field(
                    'fredkitouring_person',
                    'authorid',
                    0,
                    ['fredkitouring' => $cm->instance, 'authorid' => $userid]
                );
            }
        }
    }

    /**
     * Delete the data of several people in a context.
     *
     * @param approved_userlist $userlist List.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_module || !($cm = get_coursemodule_from_id('fredkitouring', $context->instanceid))) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $params['id'] = $cm->instance;
        foreach (self::TABLES as $table) {
            $DB->delete_records_select($table, "fredkitouring = :id AND userid {$insql}", $params);
        }
        $DB->set_field_select('fredkitouring_person', 'authorid', 0, "fredkitouring = :id AND authorid {$insql}", $params);
    }
}
