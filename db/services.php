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
 * Web service functions for mod_fredkitouring.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_fredkitouring_build' => [
        'classname' => \mod_fredkitouring\external\build::class,
        'description' => 'FredKI builds, changes or repairs a wish (nothing is saved).',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'mod/fredkitouring:addinstance',
    ],
    'mod_fredkitouring_insert' => [
        'classname' => \mod_fredkitouring\external\insert::class,
        'description' => 'Put a built wish into a course section or replace the page of an existing one.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/fredkitouring:addinstance',
    ],
    'mod_fredkitouring_data' => [
        'classname' => \mod_fredkitouring\external\data::class,
        'description' => 'Own data and shared entries of a built wish.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/fredkitouring:view',
    ],
    'mod_fredkitouring_people' => [
        'classname' => \mod_fredkitouring\external\people::class,
        'description' => 'First names of the course participants for the preview of a wish.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/course:manageactivities',
    ],
];
