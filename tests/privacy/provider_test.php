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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use mod_fredkitouring\external\data;

/**
 * Privacy tests: export and deletion of own data and shared entries.
 *
 * @package    mod_fredkitouring
 * @category   test
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_fredkitouring\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {

    /**
     * Export and delete the data of one person.
     */
    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $module = $gen->create_module('fredkitouring', ['course' => $course->id]);
        $context = \context_module::instance($module->cmid);
        $anna = $gen->create_and_enrol($course, 'student');
        $ben = $gen->create_and_enrol($course, 'student');
        foreach ([$anna, $ben] as $user) {
            $this->setUser($user);
            data::execute($module->cmid, 'save', '{"a":1}');
            data::execute($module->cmid, 'add', '{"text":"x"}');
        }

        $contexts = provider::get_contexts_for_userid($anna->id);
        $this->assertContains((int)$context->id, array_map('intval', $contexts->get_contextids()));

        provider::export_user_data(new approved_contextlist($anna, 'mod_fredkitouring', [$context->id]));
        $this->assertTrue(writer::with_context($context)->has_any_data());

        provider::delete_data_for_user(new approved_contextlist($anna, 'mod_fredkitouring', [$context->id]));
        $this->assertSame(0, $DB->count_records('fredkitouring_entry', ['userid' => $anna->id]));
        $this->assertSame(0, $DB->count_records('fredkitouring_response', ['userid' => $anna->id]));
        $this->assertSame(1, $DB->count_records('fredkitouring_entry', ['userid' => $ben->id]));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertSame(0, $DB->count_records('fredkitouring_entry'));
    }
}
