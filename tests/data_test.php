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

use mod_fredkitouring\external\data;

/**
 * Tests for own data and shared entries of a wish.
 *
 * @package    mod_fredkitouring
 * @category   test
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_fredkitouring\external\data
 * @covers     \mod_fredkitouring\participants
 * @covers     ::fredkitouring_update_grades
 */
final class data_test extends \advanced_testcase {

    /**
     * Own data, shared entries and who may remove them.
     */
    public function test_data(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $module = $gen->create_module('fredkitouring', ['course' => $course->id]);
        $anna = $gen->create_and_enrol($course, 'student', ['firstname' => 'Anna']);
        $ben = $gen->create_and_enrol($course, 'student', ['firstname' => 'Ben']);

        $this->setUser($anna);
        $this->assertSame('null', data::execute($module->cmid, 'load')['result']);
        data::execute($module->cmid, 'save', '{"done":[1,2]}');
        $this->assertSame('{"done":[1,2]}', data::execute($module->cmid, 'load')['result']);
        $entry = json_decode(data::execute($module->cmid, 'add', '{"text":"Mehr zuhören"}')['result'], true);
        $this->assertSame('Anna', $entry['name']);
        $this->assertTrue($entry['mine']);

        $this->setUser($ben);
        $this->assertSame('null', data::execute($module->cmid, 'load')['result']);
        $list = json_decode(data::execute($module->cmid, 'list')['result'], true);
        $this->assertCount(1, $list);
        $this->assertFalse($list[0]['mine']);
        try {
            data::execute($module->cmid, 'remove', (string)$entry['id']);
            $this->fail('Ben must not remove the entry of Anna.');
        } catch (\required_capability_exception $e) {
            $this->assertSame(1, count(json_decode(data::execute($module->cmid, 'list')['result'], true)));
        }

        $this->setUser($anna);
        data::execute($module->cmid, 'remove', (string)$entry['id']);
        $this->assertSame('[]', data::execute($module->cmid, 'list')['result']);
    }

    /**
     * Data that is not JSON or too large is refused.
     */
    public function test_checks(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $module = $gen->create_module('fredkitouring', ['course' => $course->id]);
        $this->setUser($gen->create_and_enrol($course, 'student'));
        $this->expectException(\invalid_parameter_exception::class);
        data::execute($module->cmid, 'add', 'no json');
    }

    /**
     * The participant list has the first names of the course participants, without trainers.
     */
    public function test_people(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $module = $gen->create_module('fredkitouring', ['course' => $course->id]);
        $anna = $gen->create_and_enrol($course, 'student', ['firstname' => 'Anna', 'lastname' => 'Arndt']);
        $gen->create_and_enrol($course, 'student', ['firstname' => 'Anna', 'lastname' => 'Berg']);
        $gen->create_and_enrol($course, 'student', ['firstname' => 'David']);
        $gen->create_and_enrol($course, 'editingteacher', ['firstname' => 'Tina']);
        $other = $gen->create_course();
        $gen->create_and_enrol($other, 'student', ['firstname' => 'Zoe']);

        $this->setUser($anna);
        $people = json_decode(data::execute($module->cmid, 'people')['result'], true);
        $this->assertSame(['Anna A.', 'Anna B.', 'David'], array_column($people, 'name'));
        $this->assertTrue($people[0]['me']);
    }

    /**
     * A trainer keeps data for one person; only this person reads it, other participants cannot.
     */
    public function test_person(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $module = $gen->create_module('fredkitouring', ['course' => $course->id]);
        $anna = $gen->create_and_enrol($course, 'student', ['firstname' => 'Anna']);
        $ben = $gen->create_and_enrol($course, 'student', ['firstname' => 'Ben']);
        $tina = $gen->create_and_enrol($course, 'editingteacher', ['firstname' => 'Tina']);
        $other = $gen->create_user();

        $this->setUser($tina);
        $people = json_decode(data::execute($module->cmid, 'people')['result'], true);
        $this->assertSame([(int)$anna->id, (int)$ben->id], array_column($people, 'id'));
        data::execute($module->cmid, 'personsave', '{"teacher":[3,2]}', (int)$anna->id);
        $this->assertSame('{"teacher":[3,2]}', data::execute($module->cmid, 'personload', '', (int)$anna->id)['result']);
        $all = json_decode(data::execute($module->cmid, 'personall')['result'], true);
        $this->assertSame([(string)$anna->id], array_map('strval', array_keys($all)));
        try {
            data::execute($module->cmid, 'personsave', '{"x":1}', (int)$other->id);
            $this->fail('Only participants of the course.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertSame(1, count($all));
        }

        $this->setUser($anna);
        $this->assertSame('{"teacher":[3,2]}', data::execute($module->cmid, 'forme')['result']);
        $people = json_decode(data::execute($module->cmid, 'people')['result'], true);
        $this->assertArrayNotHasKey('id', $people[0]);

        $this->setUser($ben);
        $this->assertSame('null', data::execute($module->cmid, 'forme')['result']);
        $this->expectException(\required_capability_exception::class);
        data::execute($module->cmid, 'personload', '', (int)$anna->id);
    }

    /**
     * Points go to the gradebook: by the trainer, and by participants only if allowed.
     */
    public function test_grade(): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $module = $gen->create_module('fredkitouring', ['course' => $course->id, 'grade' => 10]);
        $anna = $gen->create_and_enrol($course, 'student');
        $tina = $gen->create_and_enrol($course, 'editingteacher');

        $this->setUser($tina);
        $this->assertSame('true', data::execute($module->cmid, 'grade', '{"points":6,"max":12}', (int)$anna->id)['result']);
        $grades = grade_get_grades($course->id, 'mod', 'fredkitouring', $module->id, $anna->id);
        $this->assertEquals(5, $grades->items[0]->grades[$anna->id]->grade);

        $this->setUser($anna);
        $this->assertSame('false', data::execute($module->cmid, 'grade', '{"points":12,"max":12}')['result']);
        $grades = grade_get_grades($course->id, 'mod', 'fredkitouring', $module->id, $anna->id);
        $this->assertEquals(5, $grades->items[0]->grades[$anna->id]->grade);

        $selfgraded = $gen->create_module('fredkitouring', ['course' => $course->id, 'grade' => 10, 'gradeself' => 1]);
        $this->assertSame('true', data::execute($selfgraded->cmid, 'grade', '{"points":20,"max":12}')['result']);
        $grades = grade_get_grades($course->id, 'mod', 'fredkitouring', $selfgraded->id, $anna->id);
        $this->assertEquals(10, $grades->items[0]->grades[$anna->id]->grade);

        $ungraded = $gen->create_module('fredkitouring', ['course' => $course->id]);
        $this->assertSame('false', data::execute($ungraded->cmid, 'grade', '{"points":1,"max":2}')['result']);
    }
}
