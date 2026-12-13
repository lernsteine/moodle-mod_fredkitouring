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
 * Tests for pictures: names, checks, storage and credits.
 *
 * @package    mod_fredkitouring
 * @category   test
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_fredkitouring\images
 */
final class images_test extends \advanced_testcase {

    /**
     * A tiny PNG as data URL.
     *
     * @return string
     */
    protected function png(): string {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQ'
            . 'AAAABJRU5ErkJggg==';
    }

    /**
     * Names are short, lower case and safe.
     */
    public function test_clean_name(): void {
        $this->assertMatchesRegularExpression('~^fr(ue|u)hling-im-park$~', images::clean_name('Frühling im Park.JPG'));
        $this->assertSame('bild', images::clean_name('...'));
    }

    /**
     * Pictures are checked; names stay unique; other data is refused.
     */
    public function test_check(): void {
        $list = images::check([
            ['name' => 'Wiese', 'alt' => 'Eine Wiese', 'data' => $this->png()],
            ['name' => 'wiese', 'alt' => '', 'data' => $this->png()],
        ]);
        $this->assertSame(['wiese', 'wiese-2'], array_column($list, 'name'));
        $this->assertSame('image/png', $list[0]['mime']);

        $this->expectException(\moodle_exception::class);
        images::check([['name' => 'x', 'data' => 'data:text/html;base64,PGI+eDwvYj4=']]);
    }

    /**
     * Stored pictures keep their credit; the credit line is folded.
     */
    public function test_store_and_credits(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('fredkitouring', ['course' => $course->id]);
        $context = \context_module::instance($module->cmid);
        $credit = ['title' => 'Meadow', 'creator' => 'Anna', 'license' => 'CC BY 2.0',
            'licenseurl' => 'https://creativecommons.org/licenses/by/2.0/', 'source' => 'https://example.com/meadow'];
        images::store($context, images::check([['name' => 'wiese', 'alt' => 'Wiese', 'data' => $this->png(),
            'credit' => json_encode($credit)]]));
        $stored = images::stored($context);
        $this->assertCount(1, $stored);
        $this->assertSame('wiese', $stored[0]['name']);
        $this->assertSame('Anna', $stored[0]['credit']['creator']);
        $html = images::credits_html($stored);
        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('Anna', $html);
        $this->assertSame('', images::credits_html([['name' => 'x', 'alt' => '']]));
    }
}
