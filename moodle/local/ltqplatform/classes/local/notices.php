<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_ltqplatform\local;

/**
 * Notices that the platform delivers to the instance, for example about changes after an update.
 *
 * The platform writes them into the setting notices (JSON, normally a forced setting). Version 0.1.0 shows them to
 * persons with the capability local/ltqplatform:viewnotices. Whether a person has read a notice is stored only as
 * a preference of that person, without a report about single persons (US-E23-016 AK2, ADR-0007). The fields
 * "audience" and the limit of five notices per role are reserved for the notices to all roles after US-E23-016.
 *
 * Format:
 *
 *     {"schemaVersion": "1.0.0", "notices": [{"id": "release-2027-03", "date": "2027-03-01",
 *       "title": {"de": "...", "en": "..."}, "body": {"de": "...", "en": "..."}, "url": "https://..."}]}
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notices {
    /** @var string Feature key. */
    public const FEATURE = 'local_ltqplatform:notices';

    /** @var string Name of the preference with the read notices. */
    public const PREFERENCE = 'local_ltqplatform_noticesread';

    /** @var int Largest number of notices taken from the setting. */
    public const MAX_NOTICES = 20;

    /** @var int Longest title in characters. */
    public const MAX_TITLE = 200;

    /** @var int Longest text in characters. */
    public const MAX_BODY = 2000;

    /** @var string Pattern of a notice id. */
    public const ID_PATTERN = '/^[a-z0-9][a-z0-9._-]{0,39}$/D';

    /** @var string[] Audiences; 0.1.0 shows the notices for the administration only. */
    public const AUDIENCES = ['admins'];

    /** @var string Key in the cache. */
    private const CACHE_KEY = 'notices';

    /**
     * Read and check the setting notices.
     *
     * @param string|null $json JSON text, the setting without one.
     * @return array With keys notices (list of arrays with id, date, title, body, url, all texts as language to text)
     *     and errors (string identifiers, with the affected id as second element).
     */
    public static function parse(?string $json = null): array {
        $json = $json ?? platform::get('notices');
        $result = ['notices' => [], 'errors' => []];
        if ($json === '') {
            return $result;
        }
        $data = json_decode($json, true);
        if (!is_array($data) || !is_array($data['notices'] ?? null) || !array_is_list($data['notices'])) {
            $result['errors'][] = ['error_notices_json', ''];
            return $result;
        }
        if (!preg_match('/^1\.\d+\.\d+$/D', (string) ($data['schemaVersion'] ?? ''))) {
            $result['errors'][] = ['error_notices_schema', (string) ($data['schemaVersion'] ?? '')];
            return $result;
        }
        $seen = [];
        foreach ($data['notices'] as $notice) {
            if (count($result['notices']) >= self::MAX_NOTICES) {
                $result['errors'][] = ['error_notices_toomany', (string) self::MAX_NOTICES];
                break;
            }
            $id = is_array($notice) ? (string) ($notice['id'] ?? '') : '';
            if (!preg_match(self::ID_PATTERN, $id) || isset($seen[$id])) {
                $result['errors'][] = ['error_notice_id', $id];
                continue;
            }
            $title = self::texts($notice['title'] ?? null, self::MAX_TITLE);
            $body = self::texts($notice['body'] ?? '', self::MAX_BODY);
            $url = (string) ($notice['url'] ?? '');
            $date = (string) ($notice['date'] ?? '');
            $audience = (string) ($notice['audience'] ?? 'admins');
            if (
                $title === null || $body === null || ($url !== '' && !preg_match('#^https://[^\s<>"\']+$#iD', $url))
                    || ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date))
                    || !in_array($audience, self::AUDIENCES, true)
            ) {
                $result['errors'][] = ['error_notice_invalid', $id];
                continue;
            }
            $seen[$id] = true;
            $result['notices'][] = ['id' => $id, 'date' => $date, 'title' => $title, 'body' => $body, 'url' => $url];
        }
        return $result;
    }

    /**
     * Texts of a notice field: one text or a map of language codes to texts.
     *
     * @param mixed $value Value from the setting.
     * @param int $max Longest text.
     * @return array|null Language code to plain text ('' for a text without language), null if invalid.
     */
    private static function texts(mixed $value, int $max): ?array {
        $texts = is_string($value) ? ['' => $value] : $value;
        if (!is_array($texts) || $texts === []) {
            return null;
        }
        $result = [];
        foreach ($texts as $lang => $text) {
            $lang = (string) $lang;
            if (
                !is_string($text) || ($lang !== '' && !preg_match('/^[a-z]{2,3}(_[a-z0-9]+)*$/D', $lang))
                    || \core_text::strlen($text) > $max
            ) {
                return null;
            }
            $result[$lang] = trim($text);
        }
        return $result;
    }

    /**
     * Valid notices, from the cache; the setting is parsed again after a change.
     *
     * @return array List of notices, see {@see self::parse()}.
     */
    public static function all(): array {
        $json = platform::get('notices');
        if ($json === '') {
            return [];
        }
        $cache = \cache::make('local_ltqplatform', 'status');
        $entry = $cache->get(self::CACHE_KEY);
        $hash = sha1($json);
        if (is_array($entry) && ($entry['hash'] ?? '') === $hash) {
            return $entry['notices'];
        }
        $notices = self::parse($json)['notices'];
        $cache->set(self::CACHE_KEY, ['hash' => $hash, 'notices' => $notices]);
        return $notices;
    }

    /**
     * Text in the language of the interface, falling back to the parent language, English and the first text.
     *
     * @param array $texts Language code to text.
     * @return string
     */
    public static function localised(array $texts): string {
        $lang = current_language();
        // A variant such as de_du falls back to its base language de.
        $candidates = [$lang, explode('_', $lang)[0], 'en', ''];
        foreach (array_unique($candidates) as $candidate) {
            if (isset($texts[$candidate]) && $texts[$candidate] !== '') {
                return $texts[$candidate];
            }
        }
        return (string) reset($texts);
    }

    /**
     * A notice id from a request, checked against the pattern of the ids.
     *
     * @param string $raw Raw value.
     * @return string|null The id or null if it is not a valid id.
     */
    public static function clean_id(string $raw): ?string {
        $id = trim($raw);
        return preg_match(self::ID_PATTERN, $id) ? $id : null;
    }

    /**
     * Ids of the notices a person has read.
     *
     * @param int|null $userid Person, the current one without.
     * @return string[]
     */
    public static function read_ids(?int $userid = null): array {
        $value = (string) get_user_preferences(self::PREFERENCE, '', $userid);
        return array_values(array_filter(explode(',', $value), fn($id) => preg_match(self::ID_PATTERN, $id)));
    }

    /**
     * Number of notices the current person has not read.
     *
     * @return int
     */
    public static function unread_count(): int {
        $read = array_flip(self::read_ids());
        return count(array_filter(self::all(), fn($notice) => !isset($read[$notice['id']])));
    }

    /**
     * Mark notices as read for a person. Ids of notices that no longer exist are removed from the preference.
     *
     * @param string[]|null $ids Notice ids, null for all current notices.
     * @param int|null $userid Person, the current one without.
     * @return void
     */
    public static function mark_read(?array $ids = null, ?int $userid = null): void {
        $current = array_column(self::all(), 'id');
        $ids = $ids === null ? $current : array_intersect($ids, $current);
        $read = array_values(array_intersect(array_unique(array_merge(self::read_ids($userid), $ids)), $current));
        if ($read === []) {
            unset_user_preference(self::PREFERENCE, $userid);
            return;
        }
        set_user_preference(self::PREFERENCE, implode(',', $read), $userid);
    }
}
