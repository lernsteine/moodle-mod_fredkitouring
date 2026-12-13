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
 * Data generator for FredKI Touring.
 *
 * @package    mod_fredkitouring
 * @category   test
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_fredkitouring_generator extends testing_module_generator {

    /**
     * Create a wish with the built-in sample page.
     *
     * @param array|stdClass|null $record Data.
     * @param array|null $options Options.
     * @return stdClass
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object)(array)$record;
        if (empty($record->content)) {
            $record->content = \mod_fredkitouring\miniapp::sample();
        }
        $record->buildingblock = 'app';
        return parent::create_instance($record, (array)$options);
    }
}
