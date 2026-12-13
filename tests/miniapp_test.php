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
 * Tests for built pages: cleaning, data, pictures and theme colours.
 *
 * @package    mod_fredkitouring
 * @category   test
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_fredkitouring\miniapp
 */
final class miniapp_test extends \basic_testcase {
    /**
     * A small page that renders its content from the data.
     *
     * @return string
     */
    protected function page(): string {
        return '<!DOCTYPE html><html><head><style>.x{color:#ff0000;font-family:Comic Sans MS}</style></head><body>'
            . '<main class="fk-wrap"><h3 id="t"></h3></main><script>var D=window.TOURING_DATA;'
            . 'document.getElementById("t").textContent=D.title;</script></body></html>';
    }

    /**
     * Data is put into the page and read back; the title becomes the name.
     */
    public function test_data_and_title(): void {
        $html = miniapp::with_data(
            miniapp::clean($this->page()),
            ['title' => 'Glücksrad', 'intro' => '', 'items' => [], 'settings' => new \stdClass()]
        );
        $this->assertSame('Glücksrad', miniapp::title($html));
        $this->assertSame('Glücksrad', miniapp::data_of($html)['title']);
    }

    /**
     * The shown document carries the security policy, the bridge and the design kit.
     */
    public function test_document(): void {
        $doc = miniapp::document(miniapp::with_data(
            miniapp::clean($this->page()),
            ['title' => 'A', 'items' => [], 'settings' => new \stdClass()]
        ));
        $this->assertStringContainsString('Content-Security-Policy', $doc);
        $this->assertStringContainsString("connect-src 'none'", $doc);
        $this->assertStringContainsString('window.Touring', $doc);
        $this->assertStringContainsString('.fk-btn', $doc);
        $this->assertStringContainsString('Touring.ui.cards', $doc);
        $this->assertStringContainsString('Touring.ui.checklist', $doc);
        $this->assertStringContainsString('Touring.ui={wheel', $doc);
    }

    /**
     * Own colours and fonts of the model are replaced by the theme.
     */
    public function test_theme_colours(): void {
        $html = miniapp::clean($this->page());
        $this->assertStringNotContainsString('#ff0000', $html);
        $this->assertStringNotContainsString('Comic Sans', $html);
        $this->assertStringContainsString('var(--fk-', $html);
    }

    /**
     * The data lists exactly the given pictures, without credits.
     */
    public function test_set_images(): void {
        $html = miniapp::with_data(miniapp::clean($this->page()), ['title' => 'A', 'items' => [], 'settings' => []]);
        $html = miniapp::set_images($html, [
            ['name' => 'garten', 'alt' => 'Ein Garten', 'credit' => ['license' => 'CC BY 2.0']],
        ]);
        $this->assertSame([['name' => 'garten', 'alt' => 'Ein Garten']], miniapp::data_of($html)['images']);
    }

    /**
     * Wishes that ask for pictures are recognised.
     */
    public function test_wants_pictures(): void {
        $this->assertTrue(miniapp::wants_pictures('Eine Collage mit Bildern vom Frühling'));
        $this->assertTrue(miniapp::wants_pictures('A gallery of photos'));
        $this->assertFalse(miniapp::wants_pictures('Ein Countdown bis Freitag'));
    }

    /**
     * The sample works without FredKI and renders from its data.
     */
    public function test_sample(): void {
        $sample = miniapp::sample();
        $this->assertNotSame('', miniapp::title($sample));
        $this->assertStringContainsString('TOURING_DATA', $sample);
    }
}
