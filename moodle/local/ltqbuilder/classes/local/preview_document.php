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

namespace local_ltqbuilder\local;

use local_ltqbuilder\persistent\page;

/**
 * Unsaved documents of the editor for the live preview (US-E13-010 AK1).
 *
 * The editor shows changes in the preview before they are saved as revision. The prepared document (validated and
 * cleaned like on saving) is kept in the application cache for the lifetime of a preview token, bound to page and
 * person. There is one cache entry per page and person with the newest KEEP versions, so the number of entries does
 * not grow with every keystroke; the preview token names the version. Nothing is written to the revisions.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preview_document {
    /** @var int Versions kept per page and person, so a frame that is still loading finds its version. */
    public const KEEP = 3;

    /** @var string Pattern of the viewer a preview shows the page for. */
    public const VIEWAS_PATTERN = '/^(guest|loggedin|role:[a-z0-9_]{1,100})?$/D';

    /**
     * HTTP headers of the preview document. The sandbox directive of the Content Security Policy gives the document
     * an opaque origin also when the address is opened directly, outside the sandboxed frame of the editor, so its
     * scripts can never act with the session of the site.
     *
     * @return string[] Header lines.
     */
    public static function http_headers(): array {
        return [
            "Content-Security-Policy: sandbox allow-scripts; frame-ancestors 'self'",
            'X-Robots-Tag: noindex, nofollow',
            'Referrer-Policy: no-referrer',
        ];
    }

    /**
     * Cache key of the entry of a page and a person.
     *
     * @param int $pageid Page id.
     * @param int $userid Person.
     * @return string
     */
    public static function cache_key(int $pageid, int $userid): string {
        return 'p' . $pageid . '_u' . $userid;
    }

    /**
     * Store a prepared document as the newest version of the entry of page and person.
     *
     * @param page $page Page.
     * @param int $userid Person who asked for the preview.
     * @param \stdClass $doc Document after page_manager::prepare().
     * @return string Version for the preview token.
     */
    public static function store(page $page, int $userid, \stdClass $doc): string {
        $cache = \cache::make('local_ltqbuilder', 'previewdocs');
        $key = self::cache_key((int) $page->get('id'), $userid);
        $entry = $cache->get($key);
        $versions = is_array($entry) && is_array($entry['versions'] ?? null) ? $entry['versions'] : [];
        $now = time();
        $versions = array_filter(
            $versions,
            fn($version): bool => (int) ($version['time'] ?? 0) + preview_token::LIFETIME >= $now
        );
        $version = random_string(24);
        $versions[$version] = ['time' => $now, 'document' => document\document::encode($doc)];
        $versions = array_slice($versions, -self::KEEP, null, true);
        $cache->set($key, ['page' => (int) $page->get('id'), 'user' => $userid, 'versions' => $versions]);
        return $version;
    }

    /**
     * Load a stored document for a verified preview token.
     *
     * @param array $payload Result of preview_token::verify() with the key draft.
     * @return \stdClass|null Document, or null if it expired, was replaced by newer versions or belongs to another
     *     page or person.
     */
    public static function load(array $payload): ?\stdClass {
        $version = (string) ($payload['draft'] ?? '');
        if (!preg_match('/^[A-Za-z0-9]{24}$/D', $version)) {
            return null;
        }
        $cache = \cache::make('local_ltqbuilder', 'previewdocs');
        $entry = $cache->get(self::cache_key((int) $payload['page'], (int) $payload['user']));
        $stored = is_array($entry) && is_array($entry['versions'] ?? null) ? ($entry['versions'][$version] ?? null) : null;
        if (
            !is_array($stored) || (int) $entry['page'] !== (int) $payload['page'] || (int) $entry['user'] !== (int) $payload['user']
                || (int) $stored['time'] + preview_token::LIFETIME < time()
        ) {
            return null;
        }
        try {
            return document\document::decode((string) $stored['document']);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Viewer of a preview token as audience and roles (US-E13-010 AK3).
     *
     * @param array $payload Result of preview_token::verify().
     * @return array Keys loggedin (bool) and roles (short names).
     */
    public static function viewer(array $payload): array {
        $viewas = (string) ($payload['viewas'] ?? '');
        if ($viewas === 'loggedin') {
            return ['loggedin' => true, 'roles' => []];
        }
        if (str_starts_with($viewas, 'role:') && preg_match(self::VIEWAS_PATTERN, $viewas)) {
            return ['loggedin' => true, 'roles' => [substr($viewas, 5)]];
        }
        return ['loggedin' => false, 'roles' => []];
    }

    /**
     * Viewers the editor offers for a document: guests, logged in people and every role named in the visibility of
     * a block.
     *
     * @param \stdClass $doc Document.
     * @return array[] Entries with value and name.
     */
    public static function viewers(\stdClass $doc): array {
        $result = [
            ['value' => 'guest', 'name' => get_string('viewas:guest', 'local_ltqbuilder')],
            ['value' => 'loggedin', 'name' => get_string('viewas:loggedin', 'local_ltqbuilder')],
        ];
        $named = [];
        foreach (document\document::blocks($doc) as $entry) {
            foreach ($entry['block']->visibility->roles ?? [] as $role) {
                $named[(string) $role] = true;
            }
        }
        if (!$named) {
            return $result;
        }
        $names = role_fix_names(get_all_roles(), \context_system::instance(), ROLENAME_ORIGINAL);
        foreach ($names as $role) {
            if (isset($named[$role->shortname])) {
                $result[] = ['value' => 'role:' . $role->shortname, 'name' => $role->localname];
                unset($named[$role->shortname]);
            }
        }
        foreach (array_keys($named) as $shortname) {
            $result[] = ['value' => 'role:' . $shortname, 'name' => $shortname];
        }
        return $result;
    }
}
