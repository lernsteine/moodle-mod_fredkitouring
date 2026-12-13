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

namespace mod_fredkitouring\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_fredkitouring\images;
use mod_fredkitouring\miniapp;

/**
 * FredKI builds a wish (with pictures), changes a built page or repairs it. Nothing is saved here.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class build extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'mode' => new external_value(PARAM_ALPHA, 'create, change, repair or sample'),
            'text' => new external_value(PARAM_TEXT, 'The wish or the change', VALUE_DEFAULT, ''),
            'html' => new external_value(PARAM_RAW, 'Current page for change and repair', VALUE_DEFAULT, ''),
            'errors' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Error message'),
                'Errors from the browser for repair',
                VALUE_DEFAULT,
                []
            ),
            'pictures' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Name of the picture'),
                'alt' => new external_value(PARAM_TEXT, 'What it shows', VALUE_DEFAULT, ''),
                'credit' => new external_value(PARAM_RAW, 'Credit as JSON', VALUE_DEFAULT, ''),
            ]), 'Pictures of the wish (names only)', VALUE_DEFAULT, []),
            'documents' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUM, 'Token from upload.php'),
                'Documents the trainer uploaded in this session',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Build.
     *
     * @param int $courseid Course id.
     * @param string $mode Mode.
     * @param string $text Wish or change.
     * @param string $html Current page.
     * @param array $errors Errors.
     * @param array $pictures Uploaded pictures.
     * @param array $documents Tokens of uploaded documents.
     * @return array
     */
    public static function execute(
        int $courseid,
        string $mode,
        string $text = '',
        string $html = '',
        array $errors = [],
        array $pictures = [],
        array $documents = []
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid, 'mode' => $mode,
            'text' => $text, 'html' => $html, 'errors' => $errors, 'pictures' => $pictures, 'documents' => $documents]);
        $context = \context_course::instance($params['courseid']);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);
        require_capability('mod/fredkitouring:addinstance', $context);
        \core_php_time_limit::raise(600);
        // Building takes minutes. Release the session lock, so the trainer can keep working in Moodle
        // (otherwise every other page of this person waits). Nothing below writes to the session.
        \core\session\manager::write_close();

        $lang = current_language();
        $text = trim($params['text']);
        $mode = $params['mode'];
        if ($mode !== 'sample' && !\mod_fredkitouring\ai::available()) {
            throw new \moodle_exception('error:noai', 'mod_fredkitouring');
        }
        if (($mode === 'create' && $text === '' && !$params['documents']) || ($mode === 'change' && $text === '')) {
            throw new \moodle_exception('error:emptywish', 'mod_fredkitouring');
        }
        if (($mode === 'change' || $mode === 'repair') && trim($params['html']) === '') {
            throw new \invalid_parameter_exception('A page is needed.');
        }
        $pictures = images::check($params['pictures'], false);
        $current = trim($params['html']) !== '' ? miniapp::clean($params['html']) : '';
        if (!$pictures && $current !== '') {
            $pictures = images::check((miniapp::data_of($current)['images'] ?? []), false);
        }
        $withcredits = $pictures;
        $pictures = images::described($pictures);
        $drawn = [];
        $note = '';
        $document = in_array($mode, ['create', 'change'])
            ? \mod_fredkitouring\document::from_tokens($params['documents'], $params['courseid'], $text) : '';
        if ($mode === 'create' && $text === '' && $document !== '') {
            $text = get_string('documentwish', 'mod_fredkitouring');
        }
        switch ($mode) {
            case 'sample':
                $page = miniapp::sample();
                break;
            case 'create':
                $result = miniapp::create_full($text, $lang, $pictures, true, $document);
                $page = $result['html'];
                $drawn = $result['images'];
                $note = $result['note'];
                break;
            case 'change':
                $page = miniapp::change($current, $text, $lang, $document, $pictures);
                break;
            case 'repair':
                $page = miniapp::repair($current, $params['errors'], $pictures);
                break;
            default:
                throw new \invalid_parameter_exception('Unknown mode.');
        }
        $title = miniapp::title($page);
        return [
            'html' => $page,
            'document' => miniapp::document($page),
            'name' => $title !== '' ? $title : get_string('modulename', 'mod_fredkitouring'),
            'pictures' => array_map(function ($p) {
                return ['name' => $p['name'], 'alt' => $p['alt']];
            }, $pictures),
            'images' => array_map(function ($p) {
                return ['name' => $p['name'], 'alt' => $p['alt'], 'data' => $p['data'],
                    'credit' => !empty($p['credit']) ? json_encode($p['credit']) : ''];
            }, $drawn),
            'credits' => images::credits_html(array_merge($withcredits, $drawn)),
            'note' => $note,
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'html' => new external_value(PARAM_RAW, 'The built page as stored'),
            'document' => new external_value(PARAM_RAW, 'The page as shown, with policy, kit and bridge'),
            'name' => new external_value(PARAM_TEXT, 'Suggested name for the course page'),
            'pictures' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Name as used in the page'),
                'alt' => new external_value(PARAM_TEXT, 'What it shows'),
            ]), 'The uploaded pictures with their names in the page, in the order sent'),
            'images' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Name'),
                'alt' => new external_value(PARAM_TEXT, 'What it shows'),
                'data' => new external_value(PARAM_RAW, 'Picture as data URL'),
                'credit' => new external_value(PARAM_RAW, 'Credit as JSON, empty if none is needed'),
            ]), 'Pictures FredKI found or drew'),
            'credits' => new external_value(PARAM_RAW, 'Credit line (HTML) for the preview'),
            'note' => new external_value(PARAM_TEXT, 'Note for the trainer, e.g. how many pictures were found'),
        ]);
    }
}
