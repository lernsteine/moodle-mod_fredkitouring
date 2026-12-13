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

use moodle_exception;

/**
 * Connection to FredKI (any OpenAI compatible chat completions endpoint).
 *
 * All instructions are sent in the user message, so they also arrive when the
 * endpoint (e.g. a MaxKB application) only passes on the last user message.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai {
    /**
     * Whether a FredKI endpoint is configured.
     *
     * @return bool
     */
    public static function available(): bool {
        return trim((string)get_config('mod_fredkitouring', 'endpoint')) !== '';
    }

    /**
     * Send one request and return the answer text.
     *
     * @param string $message Complete request including instructions.
     * @param float $temperature Temperature.
     * @return string
     * @throws moodle_exception On connection errors.
     */
    public static function ask(string $message, float $temperature = 0.4): string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $endpoint = trim((string)get_config('mod_fredkitouring', 'endpoint'));
        if ($endpoint === '') {
            throw new moodle_exception('error:noendpoint', 'mod_fredkitouring');
        }
        $body = [
            'messages' => [['role' => 'user', 'content' => $message]],
            'temperature' => $temperature,
            'stream' => false,
        ];
        $model = trim((string)get_config('mod_fredkitouring', 'model'));
        if ($model !== '') {
            $body['model'] = $model;
        }
        $curl = new \curl();
        $headers = ['Content-Type: application/json'];
        $key = trim((string)get_config('mod_fredkitouring', 'apikey'));
        if ($key !== '') {
            $headers[] = 'Authorization: Bearer ' . $key;
        }
        $curl->setHeader($headers);
        $timeout = max(60, (int)get_config('mod_fredkitouring', 'timeout'));
        \core_php_time_limit::raise($timeout + 60);
        $response = $curl->post($endpoint, json_encode($body), [
            'CURLOPT_TIMEOUT' => $timeout,
            'CURLOPT_CONNECTTIMEOUT' => 15,
        ]);
        $info = $curl->get_info();
        if ($curl->get_errno() || empty($info['http_code']) || $info['http_code'] >= 400) {
            throw new moodle_exception(
                'error:connection',
                'mod_fredkitouring',
                '',
                $curl->get_errno() ? $curl->error : ($info['http_code'] ?? '?')
            );
        }
        $decoded = json_decode($response, true);
        return (string)($decoded['choices'][0]['message']['content'] ?? '');
    }
}
