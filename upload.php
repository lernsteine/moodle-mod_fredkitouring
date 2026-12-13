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
 * Upload of a document in the wish bar: the text is read and kept for this session, the file is not stored.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require(__DIR__ . '/../../config.php');

use mod_fredkitouring\document;

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);
require_login($course, false);
require_sesskey();
$context = context_course::instance($course->id);
require_capability('moodle/course:manageactivities', $context);
require_capability('mod/fredkitouring:addinstance', $context);

header('Content-Type: application/json; charset=utf-8');
try {
    $file = $_FILES['document'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new moodle_exception('documentupload', 'mod_fredkitouring');
    }
    \core_php_time_limit::raise(300);
    raise_memory_limit(MEMORY_EXTRA);
    $filename = clean_param($file['name'], PARAM_FILE);
    [$text, $shortened] = document::limit(document::extract($file['tmp_name'], $filename));
    $token = random_string(20);
    cache::make('mod_fredkitouring', 'documents')->set($token, [
        'name' => $filename,
        'text' => $text,
        'courseid' => $course->id,
    ]);
    echo json_encode([
        'token' => $token,
        'name' => $filename,
        'chars' => core_text::strlen($text),
        'shortened' => $shortened,
    ]);
} catch (moodle_exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
