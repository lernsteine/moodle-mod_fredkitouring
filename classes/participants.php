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
 * The people of a course for built wishes (random picker, teams, lists): first names only.
 *
 * Only people the current user may see anyway: participants of the course (with moodle/course:viewparticipants),
 * in separate groups mode only the own groups. Trainers are left out, so a wheel picks participants.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class participants {
    /** @var int Most people returned. */
    const MAX = 300;

    /**
     * The active participants a person may see: enrolled with the right to take part, trainers left out,
     * own groups only in separate groups mode.
     *
     * @param \context_course $context Course context.
     * @param \cm_info|\stdClass|null $cm Course module (for its groups), null in the preview.
     * @return \stdClass[] Users with id, firstname and lastname, by id.
     */
    public static function users(\context_course $context, $cm = null): array {
        global $USER;
        if (!has_capability('moodle/course:viewparticipants', $context)) {
            return [];
        }
        $groupid = 0;
        if ($cm) {
            $mode = groups_get_activity_groupmode($cm);
            $modcontext = \context_module::instance($cm->id);
            if ($mode == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $modcontext)) {
                $groups = groups_get_all_groups($cm->course, $USER->id, $cm->groupingid);
                if (!$groups) {
                    return [];
                }
                $groupid = array_keys($groups);
            }
        }
        $fields = 'u.id, u.firstname, u.lastname';
        $users = [];
        foreach ((array)$groupid as $gid) {
            foreach (
                get_enrolled_users(
                    $context,
                    'mod/fredkitouring:play',
                    $gid,
                    $fields,
                    'u.firstname, u.lastname',
                    0,
                    self::MAX,
                    true
                ) as $user
            ) {
                $users[$user->id] = $user;
            }
        }
        // Trainers are not picked.
        $trainers = get_enrolled_users($context, 'moodle/course:manageactivities', 0, 'u.id', '', 0, 0, true);
        return array_slice(array_diff_key($users, $trainers), 0, self::MAX, true);
    }

    /**
     * Whether a trainer may keep data and grades for a person: the person is one of the participants the trainer sees.
     *
     * @param \context_course $context Course context.
     * @param \cm_info|\stdClass $cm Course module.
     * @param int $userid Person.
     * @return bool
     */
    public static function allowed(\context_course $context, $cm, int $userid): bool {
        return $userid > 0 && array_key_exists($userid, self::users($context, $cm));
    }

    /**
     * First names of the active participants (a last-name initial is added when first names repeat).
     *
     * @param \context_course $context Course context.
     * @param \cm_info|\stdClass|null $cm Course module (for its groups), null in the preview.
     * @param bool $withids Add the user id (only for trainers, who keep data for single persons).
     * @return array [{name, me}] or [{id, name, me}] sorted by name.
     */
    public static function list(\context_course $context, $cm = null, bool $withids = false): array {
        global $USER;
        $users = self::users($context, $cm);
        $count = [];
        foreach ($users as $user) {
            $key = \core_text::strtolower(trim($user->firstname));
            $count[$key] = ($count[$key] ?? 0) + 1;
        }
        $out = [];
        foreach ($users as $user) {
            $name = trim($user->firstname);
            if ($count[\core_text::strtolower($name)] > 1 && trim($user->lastname) !== '') {
                $name .= ' ' . \core_text::substr(trim($user->lastname), 0, 1) . '.';
            }
            $person = ['name' => $name, 'me' => (int)$user->id === (int)$USER->id];
            if ($withids) {
                $person = ['id' => (int)$user->id] + $person;
            }
            $out[] = $person;
        }
        usort($out, function ($a, $b) {
            return strcoll($a['name'], $b['name']);
        });
        return $out;
    }
}
