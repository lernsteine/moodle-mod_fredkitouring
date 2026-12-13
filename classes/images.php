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
 * Pictures in built wishes: uploaded by the trainer, found in free picture databases or drawn by an image model.
 *
 * A picture has a short name and a description (alt). The page shows it with
 * <img data-touring-image="name"> or Touring.img(name); the picture itself reaches the
 * sandboxed page as a data URL, because the page has no network.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class images {
    /** @var int Most pictures per wish. */
    const MAX = 8;

    /** @var int Largest picture in bytes. */
    const MAXBYTES = 1572864;

    /** @var int Most pictures the image model draws per wish. */
    const MAXGENERATED = 8;

    /** @var string Openverse API (free licensed pictures, no account needed). */
    const OPENVERSE = 'https://api.openverse.org/v1/images/';

    /** @var string Wikimedia Commons API (used if Openverse refuses or cannot be reached). */
    const WIKIMEDIA = 'https://commons.wikimedia.org/w/api.php';

    /** @var string[] Licences that need no credit. */
    const FREE_LICENSES = ['cc0', 'pdm'];

    /** @var string Why the last picture search or drawing failed (for the trainer). */
    public static $lasterror = '';

    /** @var string[] Addresses already used in this request (no picture twice). */
    protected static $used = [];

    /** @var bool Whether Openverse failed in this request (then Wikimedia Commons is asked directly). */
    protected static $openversefailed = false;

    /** @var string[] Allowed picture types and their file endings. */
    const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /**
     * Whether an image model is set up.
     *
     * @return bool
     */
    public static function can_generate(): bool {
        return trim((string)get_config('mod_fredkitouring', 'imageendpoint')) !== '';
    }

    /**
     * Whether pictures may be searched in free picture databases (Openverse, Wikimedia Commons).
     *
     * @return bool
     */
    public static function can_search(): bool {
        return (bool)get_config('mod_fredkitouring', 'imagesearch');
    }

    /**
     * Find one free licensed picture: Openverse first, Wikimedia Commons if Openverse refuses.
     * Only the search words are sent.
     *
     * @param string $query 1-3 English words.
     * @return array|null [mime, bytes, credit] or null.
     */
    public static function search(string $query): ?array {
        $query = trim(\core_text::substr(clean_param($query, PARAM_TEXT), 0, 100));
        if ($query === '') {
            return null;
        }
        $candidates = [];
        if (!self::$openversefailed) {
            try {
                $candidates = self::search_openverse($query);
            } catch (\Exception $e) {
                self::$openversefailed = true;
            }
        }
        if (!$candidates) {
            try {
                $candidates = self::search_wikimedia($query);
            } catch (\Exception $e) {
                self::$lasterror = $e->getMessage();
                debugging('FredKI Touring picture search: ' . $e->getMessage(), DEBUG_DEVELOPER);
                return null;
            }
        }
        $candidates = self::rank($candidates);
        $candidates = array_values(array_filter($candidates, function ($c) {
            return !in_array($c['url'], self::$used, true);
        }));
        foreach (array_slice($candidates, 0, 4) as $candidate) {
            $bytes = self::download($candidate['url']);
            if ($bytes === null) {
                continue;
            }
            $info = @getimagesizefromstring($bytes);
            if (!$info || !isset(self::TYPES[$info['mime']])) {
                continue;
            }
            $shrunk = self::shrink($info['mime'], $bytes);
            if (!$shrunk) {
                continue;
            }
            $credit = $candidate['needscredit'] ? [
                'title' => $candidate['title'], 'creator' => $candidate['creator'], 'license' => $candidate['license'],
                'licenseurl' => $candidate['licenseurl'], 'source' => $candidate['source'],
            ] : null;
            self::$used[] = $candidate['url'];
            return [$shrunk[0], $shrunk[1], $credit];
        }
        if ($candidates) {
            self::$lasterror = get_string('picturesdownload', 'mod_fredkitouring');
        }
        return null;
    }

    /**
     * Whether only pictures without a credit duty (CC0, public domain) may be used.
     *
     * @return bool
     */
    public static function free_only(): bool {
        return (bool)get_config('mod_fredkitouring', 'imagefreeonly');
    }

    /**
     * Search Openverse (licences that allow commercial use and changes).
     *
     * @param string $query Words.
     * @return array Candidates.
     */
    protected static function search_openverse(string $query): array {
        $params = ['q' => $query, 'page_size' => 20, 'mature' => 'false', 'category' => 'photograph',
            'size' => 'medium,large'];
        if (self::free_only()) {
            $params['license'] = implode(',', self::FREE_LICENSES);
        } else {
            $params['license_type'] = 'commercial,modification';
        }
        $data = self::get_json(self::OPENVERSE, $params);
        $out = [];
        foreach ((array)($data['results'] ?? []) as $item) {
            if (empty($item['url'])) {
                continue;
            }
            $license = strtolower((string)($item['license'] ?? ''));
            $out[] = [
                'url' => (string)$item['url'],
                'title' => shorten_text(clean_param((string)($item['title'] ?? ''), PARAM_TEXT), 120),
                'creator' => shorten_text(clean_param((string)($item['creator'] ?? ''), PARAM_TEXT), 80),
                'license' => trim(strtoupper($license) . ' ' . clean_param((string)($item['license_version'] ?? ''), PARAM_TEXT)),
                'licenseurl' => clean_param((string)($item['license_url'] ?? ''), PARAM_URL),
                'source' => clean_param((string)($item['foreign_landing_url'] ?? ''), PARAM_URL),
                'needscredit' => !in_array($license, self::FREE_LICENSES, true),
                'width' => (int)($item['width'] ?? 0),
                'height' => (int)($item['height'] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * Order candidates: big landscape photos first, then those without credit duty.
     *
     * @param array $candidates Candidates.
     * @return array
     */
    protected static function rank(array $candidates): array {
        foreach ($candidates as $i => &$c) {
            $w = (int)($c['width'] ?? 0);
            $h = (int)($c['height'] ?? 0);
            $score = 0;
            if ($w && $h) {
                $ratio = $w / $h;
                $score += ($w >= 1000 ? 3 : ($w >= 640 ? 1 : -5));
                $score += ($ratio >= 1.2 && $ratio <= 1.8) ? 2 : (($ratio >= 0.9 && $ratio < 1.2) ? 1 : -1);
            }
            $score += empty($c['needscredit']) ? 1 : 0;
            // Keep the order of the search a little: it reflects how well a picture fits.
            $c['score'] = $score - $i * 0.15;
        }
        unset($c);
        usort($candidates, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        return $candidates;
    }

    /**
     * Search Wikimedia Commons (public domain, CC0, CC BY, CC BY-SA only).
     *
     * @param string $query Words.
     * @return array Candidates.
     */
    protected static function search_wikimedia(string $query): array {
        $data = self::get_json(self::WIKIMEDIA, [
            'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'generator' => 'search',
            'gsrsearch' => $query . ' filemime:image/jpeg', 'gsrnamespace' => 6, 'gsrlimit' => 20,
            'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1280,
            'iiextmetadatafilter' => 'License|LicenseShortName|LicenseUrl|Artist|ObjectName',
        ]);
        $pages = (array)($data['query']['pages'] ?? []);
        usort($pages, function ($a, $b) {
            return ($a['index'] ?? 0) <=> ($b['index'] ?? 0);
        });
        $out = [];
        foreach ($pages as $page) {
            $info = $page['imageinfo'][0] ?? null;
            if (!$info || !in_array($info['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
                continue;
            }
            $meta = $info['extmetadata'] ?? [];
            $value = function ($key) use ($meta) {
                return trim(html_entity_decode(strip_tags((string)($meta[$key]['value'] ?? '')), ENT_QUOTES, 'UTF-8'));
            };
            $license = strtolower($value('License'));
            $free = $license === 'cc0' || strpos($license, 'pd') === 0;
            if (!$free && (self::free_only() || !preg_match('~^cc-by(-sa)?-[0-9.]+~', $license))) {
                continue;
            }
            $title = $value('ObjectName') ?: preg_replace('~^File:|\.[a-z0-9]+$~i', '', (string)($page['title'] ?? ''));
            $out[] = [
                'url' => (string)($info['thumburl'] ?? $info['url'] ?? ''),
                'title' => shorten_text(clean_param($title, PARAM_TEXT), 120),
                'creator' => shorten_text(clean_param($value('Artist'), PARAM_TEXT), 80),
                'license' => clean_param($value('LicenseShortName') ?: strtoupper($license), PARAM_TEXT),
                'licenseurl' => clean_param($value('LicenseUrl'), PARAM_URL),
                'source' => clean_param((string)($info['descriptionurl'] ?? ''), PARAM_URL),
                'needscredit' => !$free,
                'width' => (int)($info['width'] ?? 0),
                'height' => (int)($info['height'] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * GET request for JSON through Moodle's curl (with its security checks).
     *
     * @param string $url Address.
     * @param array $params Parameters.
     * @return array
     */
    protected static function get_json(string $url, array $params): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setHeader(['Accept: application/json']);
        $curl->setopt(['CURLOPT_USERAGENT' => self::useragent(), 'CURLOPT_TIMEOUT' => 20, 'CURLOPT_CONNECTTIMEOUT' => 10]);
        $body = $curl->get($url, $params);
        $info = $curl->get_info();
        if ($curl->get_errno() || (int)($info['http_code'] ?? 0) !== 200) {
            throw new moodle_exception(
                'error:imagesearch',
                'mod_fredkitouring',
                '',
                trim((string)$curl->error) ?: 'HTTP ' . (int)($info['http_code'] ?? 0)
            );
        }
        $data = json_decode((string)$body, true);
        return is_array($data) ? $data : [];
    }

    /**
     * Download a found picture.
     *
     * @param string $url Address.
     * @return string|null
     */
    protected static function download(string $url): ?string {
        global $CFG;
        if ($url === '') {
            return null;
        }
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setopt(['CURLOPT_USERAGENT' => self::useragent(), 'CURLOPT_TIMEOUT' => 30, 'CURLOPT_CONNECTTIMEOUT' => 10,
            'CURLOPT_MAXFILESIZE' => 10 * 1024 * 1024]);
        $content = $curl->get($url);
        $info = $curl->get_info();
        if ($curl->get_errno() || (int)($info['http_code'] ?? 0) !== 200 || (string)$content === '') {
            return null;
        }
        return (string)$content;
    }

    /**
     * User agent for the picture services (Wikimedia asks for a name and an address).
     *
     * @return string
     */
    protected static function useragent(): string {
        return 'Moodle-mod_fredkitouring (https://fredki.com)';
    }

    /**
     * Credit line (HTML) for pictures that need one.
     *
     * @param array $pictures [{name, alt, credit}]
     * @return string Empty if no picture needs a credit.
     */
    public static function credits_html(array $pictures): string {
        $lines = [];
        foreach ($pictures as $picture) {
            $c = $picture['credit'] ?? null;
            if (!is_array($c)) {
                continue;
            }
            $title = s($c['title'] ?? '') ?: '?';
            if (!empty($c['source'])) {
                $title = \html_writer::link(
                    clean_param($c['source'], PARAM_URL),
                    $title,
                    ['target' => '_blank', 'rel' => 'noopener']
                );
            }
            $license = s($c['license'] ?? '');
            if (!empty($c['licenseurl'])) {
                $license = \html_writer::link(
                    clean_param($c['licenseurl'], PARAM_URL),
                    $license,
                    ['target' => '_blank', 'rel' => 'noopener']
                );
            }
            $lines[] = get_string(
                'imagecredit',
                'mod_fredkitouring',
                (object)['title' => $title, 'creator' => s($c['creator'] ?? '') ?: '?', 'license' => $license]
            );
        }
        if (!$lines) {
            return '';
        }
        // Small and folded, so the wish itself stays clean.
        return \html_writer::tag('details', \html_writer::tag('summary', get_string('imagecredits', 'mod_fredkitouring'))
            . \html_writer::div(implode(' · ', $lines)));
    }

    /**
     * A safe short name for a picture.
     *
     * @param string $name Name or file name.
     * @return string
     */
    public static function clean_name(string $name): string {
        $name = preg_replace('~\.[a-z0-9]{2,4}$~i', '', trim($name));
        $name = \core_text::strtolower(\core_text::specialtoascii($name));
        $name = trim(preg_replace('~[^a-z0-9]+~', '-', $name), '-');
        return \core_text::substr($name !== '' ? $name : 'bild', 0, 40);
    }

    /**
     * Check a list of pictures from the browser: [{name, alt, data}] with data as data URL.
     *
     * @param array $list Pictures.
     * @param bool $needdata Whether the picture data must be there.
     * @return array Checked list [{name, alt, data, mime, bytes}], names unique.
     */
    public static function check(array $list, bool $needdata = true): array {
        $out = [];
        foreach (array_slice($list, 0, self::MAX) as $image) {
            $name = self::clean_name((string)($image['name'] ?? ''));
            $base = $name;
            for ($i = 2; isset($out[$name]); $i++) {
                $name = \core_text::substr($base, 0, 36) . '-' . $i;
            }
            $alt = \core_text::substr(trim(strip_tags((string)($image['alt'] ?? ''))), 0, 300);
            $entry = ['name' => $name, 'alt' => $alt];
            $credit = self::clean_credit($image['credit'] ?? null);
            if ($credit) {
                $entry['credit'] = $credit;
            }
            $data = (string)($image['data'] ?? '');
            if ($data !== '') {
                if (!preg_match('~^data:(image/(?:jpeg|png|webp|gif));base64,([A-Za-z0-9+/=\s]+)$~', $data, $m)) {
                    throw new moodle_exception('error:image', 'mod_fredkitouring');
                }
                $bytes = base64_decode($m[2], true);
                if ($bytes === false || strlen($bytes) > self::MAXBYTES || !@getimagesizefromstring($bytes)) {
                    throw new moodle_exception('error:image', 'mod_fredkitouring');
                }
                $entry['mime'] = $m[1];
                $entry['bytes'] = $bytes;
                $entry['data'] = 'data:' . $m[1] . ';base64,' . base64_encode($bytes);
            } else if ($needdata) {
                continue;
            }
            $out[$name] = $entry;
        }
        return array_values($out);
    }

    /**
     * Only names and descriptions, for the model and for the page data.
     *
     * @param array $list Pictures.
     * @return array [{name, alt}]
     */
    public static function described(array $list): array {
        // Credits are kept with the files and shown by Touring itself, never by the built page.
        return array_values(array_map(function ($image) {
            return ['name' => $image['name'], 'alt' => $image['alt']];
        }, $list));
    }

    /**
     * Check a credit (as array or JSON string).
     *
     * @param mixed $credit Credit.
     * @return array|null
     */
    public static function clean_credit($credit): ?array {
        if (is_string($credit) && $credit !== '') {
            $credit = json_decode($credit, true);
        }
        if (!is_array($credit) || empty($credit['license'])) {
            return null;
        }
        return [
            'title' => \core_text::substr(clean_param((string)($credit['title'] ?? ''), PARAM_TEXT), 0, 120),
            'creator' => \core_text::substr(clean_param((string)($credit['creator'] ?? ''), PARAM_TEXT), 0, 80),
            'license' => \core_text::substr(clean_param((string)$credit['license'], PARAM_TEXT), 0, 40),
            'licenseurl' => clean_param((string)($credit['licenseurl'] ?? ''), PARAM_URL),
            'source' => clean_param((string)($credit['source'] ?? ''), PARAM_URL),
        ];
    }

    /**
     * Draw a picture with the image model.
     *
     * @param string $prompt What the picture shows.
     * @return array|null [mime, bytes] or null if it failed.
     */
    public static function generate(string $prompt): ?array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $endpoint = trim((string)get_config('mod_fredkitouring', 'imageendpoint'));
        if ($endpoint === '' || trim($prompt) === '') {
            return null;
        }
        $body = ['prompt' => \core_text::substr($prompt, 0, 1000), 'n' => 1];
        $size = trim((string)get_config('mod_fredkitouring', 'imagesize'));
        $body['size'] = $size !== '' ? $size : '1024x1024';
        $model = trim((string)get_config('mod_fredkitouring', 'imagemodel'));
        if ($model !== '') {
            $body['model'] = $model;
        }
        $headers = ['Content-Type: application/json'];
        $key = trim((string)get_config('mod_fredkitouring', 'imagekey'));
        if ($key !== '') {
            $headers[] = 'Authorization: Bearer ' . $key;
        }
        $curl = new \curl();
        $curl->setHeader($headers);
        $timeout = max(60, (int)get_config('mod_fredkitouring', 'timeout'));
        \core_php_time_limit::raise($timeout + 60);
        $response = $curl->post($endpoint, json_encode($body), ['CURLOPT_TIMEOUT' => $timeout, 'CURLOPT_CONNECTTIMEOUT' => 15]);
        $info = $curl->get_info();
        if ($curl->get_errno() || empty($info['http_code']) || $info['http_code'] >= 400) {
            self::$lasterror = 'Bildmodell: ' . ($curl->get_errno() ? $curl->error : 'HTTP ' . $info['http_code']);
            debugging('FredKI Touring image model: ' . self::$lasterror, DEBUG_DEVELOPER);
            return null;
        }
        $decoded = json_decode($response, true);
        $bytes = null;
        if (!empty($decoded['data'][0]['b64_json'])) {
            $bytes = base64_decode($decoded['data'][0]['b64_json'], true);
        } else if (!empty($decoded['data'][0]['url'])) {
            $download = new \curl();
            $bytes = $download->get($decoded['data'][0]['url'], [], ['CURLOPT_TIMEOUT' => 60]);
        }
        if (!$bytes || strlen($bytes) > 8 * self::MAXBYTES) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if (!$info || !isset(self::TYPES[$info['mime']])) {
            return null;
        }
        return self::shrink($info['mime'], $bytes);
    }

    /**
     * Make a picture smaller than the limit (JPEG, at most 1280 px), if GD is there.
     *
     * @param string $mime Type.
     * @param string $bytes Data.
     * @return array|null [mime, bytes]
     */
    protected static function shrink(string $mime, string $bytes): ?array {
        if (strlen($bytes) <= self::MAXBYTES / 2) {
            return [$mime, $bytes];
        }
        if (!function_exists('imagecreatefromstring')) {
            return strlen($bytes) <= self::MAXBYTES ? [$mime, $bytes] : null;
        }
        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            return null;
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, 1600 / max($w, $h));
        $out = imagecreatetruecolor(max(1, (int)round($w * $scale)), max(1, (int)round($h * $scale)));
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $image, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
        ob_start();
        imagejpeg($out, null, 85);
        $jpeg = ob_get_clean();
        return strlen($jpeg) <= self::MAXBYTES ? ['image/jpeg', $jpeg] : null;
    }

    /**
     * Draw the pictures the content asks for: [{name, alt, prompt}].
     *
     * @param array $wanted Pictures from the content step.
     * @param array $taken Names already used.
     * @return array [{name, alt, data}]
     */
    public static function generate_all(array $wanted, array $taken = []): array {
        $out = [];
        foreach (array_slice($wanted, 0, self::MAXGENERATED) as $image) {
            if (!is_array($image) || (empty($image['prompt']) && empty($image['search']))) {
                continue;
            }
            $name = self::clean_name((string)($image['name'] ?? 'bild'));
            for ($i = 2; in_array($name, $taken); $i++) {
                $name = self::clean_name((string)($image['name'] ?? 'bild')) . '-' . $i;
            }
            $result = null;
            if (self::can_generate() && !empty($image['prompt'])) {
                $result = self::generate((string)$image['prompt']);
            }
            if (!$result && self::can_search()) {
                $result = self::search((string)($image['search'] ?? '') ?: (string)($image['prompt'] ?? ''));
            }
            if (!$result) {
                continue;
            }
            $taken[] = $name;
            $entry = [
                'name' => $name,
                'alt' => \core_text::substr(trim(strip_tags((string)($image['alt'] ?? ''))), 0, 300),
                'data' => 'data:' . $result[0] . ';base64,' . base64_encode($result[1]),
            ];
            if (!empty($result[2])) {
                $entry['credit'] = $result[2];
            }
            $out[] = $entry;
        }
        return $out;
    }

    /**
     * Store pictures of a wish as files (existing pictures with the same name are replaced).
     *
     * @param \context_module $context Context.
     * @param array $list Checked pictures with bytes.
     */
    public static function store(\context_module $context, array $list): void {
        $fs = get_file_storage();
        foreach ($list as $image) {
            if (empty($image['bytes'])) {
                continue;
            }
            $filename = $image['name'] . '.' . self::TYPES[$image['mime']];
            foreach ($fs->get_area_files($context->id, 'mod_fredkitouring', 'image', 0, 'id', false) as $file) {
                if (pathinfo($file->get_filename(), PATHINFO_FILENAME) === $image['name']) {
                    $file->delete();
                }
            }
            $record = [
                'contextid' => $context->id, 'component' => 'mod_fredkitouring', 'filearea' => 'image',
                'itemid' => 0, 'filepath' => '/', 'filename' => $filename, 'mimetype' => $image['mime'],
            ];
            if (!empty($image['credit'])) {
                $record['source'] = json_encode($image['credit']);
                $record['author'] = \core_text::substr($image['credit']['creator'], 0, 255);
            }
            $fs->create_file_from_string($record, $image['bytes']);
        }
    }

    /**
     * The stored pictures of a wish with their addresses: [{name, url}].
     *
     * @param \context_module $context Context.
     * @return array
     */
    public static function stored(\context_module $context): array {
        $fs = get_file_storage();
        $out = [];
        foreach ($fs->get_area_files($context->id, 'mod_fredkitouring', 'image', 0, 'filename', false) as $file) {
            $out[] = [
                'name' => pathinfo($file->get_filename(), PATHINFO_FILENAME),
                'url' => \moodle_url::make_pluginfile_url(
                    $context->id,
                    'mod_fredkitouring',
                    'image',
                    0,
                    '/',
                    $file->get_filename()
                )->out(false),
                'credit' => self::clean_credit((string)$file->get_source()),
            ];
        }
        return $out;
    }
}
