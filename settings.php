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
 * Admin settings: connection to FredKI.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'mod_fredkitouring/connection',
        get_string('connection', 'mod_fredkitouring'),
        get_string('connection_desc', 'mod_fredkitouring')
    ));
    $settings->add(new admin_setting_configtext(
        'mod_fredkitouring/endpoint',
        get_string('endpoint', 'mod_fredkitouring'),
        get_string('endpoint_desc', 'mod_fredkitouring'),
        '',
        PARAM_URL
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_fredkitouring/apikey',
        get_string('apikey', 'mod_fredkitouring'),
        get_string('apikey_desc', 'mod_fredkitouring'),
        ''
    ));
    $settings->add(new admin_setting_configtext(
        'mod_fredkitouring/model',
        get_string('model', 'mod_fredkitouring'),
        get_string('model_desc', 'mod_fredkitouring'),
        '',
        PARAM_TEXT
    ));
    $settings->add(new admin_setting_configtext(
        'mod_fredkitouring/timeout',
        get_string('timeout', 'mod_fredkitouring'),
        get_string('timeout_desc', 'mod_fredkitouring'),
        300,
        PARAM_INT
    ));

    $settings->add(new admin_setting_heading(
        'mod_fredkitouring/pictures',
        get_string('pictures', 'mod_fredkitouring'),
        get_string('pictures_desc', 'mod_fredkitouring')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_fredkitouring/imagesearch',
        get_string('imagesearch', 'mod_fredkitouring'),
        get_string('imagesearch_desc', 'mod_fredkitouring'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_fredkitouring/imagefreeonly',
        get_string('imagefreeonly', 'mod_fredkitouring'),
        get_string('imagefreeonly_desc', 'mod_fredkitouring'),
        0
    ));
    $settings->add(new admin_setting_configtext(
        'mod_fredkitouring/imageendpoint',
        get_string('imageendpoint', 'mod_fredkitouring'),
        get_string('imageendpoint_desc', 'mod_fredkitouring'),
        '',
        PARAM_URL
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_fredkitouring/imagekey',
        get_string('imagekey', 'mod_fredkitouring'),
        get_string('imagekey_desc', 'mod_fredkitouring'),
        ''
    ));
    $settings->add(new admin_setting_configtext(
        'mod_fredkitouring/imagemodel',
        get_string('imagemodel', 'mod_fredkitouring'),
        get_string('imagemodel_desc', 'mod_fredkitouring'),
        '',
        PARAM_TEXT
    ));
    $settings->add(new admin_setting_configtext(
        'mod_fredkitouring/imagesize',
        get_string('imagesize', 'mod_fredkitouring'),
        get_string('imagesize_desc', 'mod_fredkitouring'),
        '1024x1024',
        PARAM_RAW_TRIMMED
    ));
}
