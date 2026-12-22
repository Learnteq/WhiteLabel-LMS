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

namespace local_ltqconsole\local;

use local_ltqconsole\api\features;

/**
 * Index of the settings and pages of the site administration for the search (US-E14-002).
 *
 * The core builds the administration tree for the person who looks at it, so the index is built and cached per
 * person and language. It holds names, titles and descriptions as the core shows them on the
 * settings page (a few descriptions name a directory of the server), never the stored value of a setting.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_index {
    /** @var string Cache area. */
    public const CACHE = 'settingsindex';

    /** @var int Longest description kept, in characters. */
    public const MAX_DESCRIPTION = 240;

    /** @var array|null Everyday terms by key, read once per request. */
    private static ?array $terms = null;

    /**
     * Key of the cache entry of the current user.
     *
     * @return string
     */
    private static function cache_key(): string {
        global $USER;
        return 'u' . (int) $USER->id . '_' . preg_replace('/[^a-z0-9_]/', '', strtolower(current_language()));
    }

    /**
     * The index of the current user, from the cache or built now.
     *
     * @return array[]
     */
    public static function get(): array {
        $cache = \cache::make('local_ltqconsole', self::CACHE);
        $key = self::cache_key();
        $entries = $cache->get($key);
        if (!is_array($entries)) {
            $entries = self::build();
            $cache->set($key, $entries);
        }
        return $entries;
    }

    /**
     * Forget every cached index.
     *
     * @return void
     */
    public static function reset(): void {
        \cache::make('local_ltqconsole', self::CACHE)->purge();
        self::$terms = null;
    }

    /**
     * Everyday terms by key from the files in settingsterms/, folded for comparison.
     *
     * The files of all languages count together: a German word finds a setting on a site shown in English too.
     * Keys are plugin|name for a setting (core for the main configuration), page|name for a page and
     * feature|key for a feature key.
     *
     * @return array[] Key => folded terms.
     */
    public static function terms(): array {
        global $CFG;
        if (self::$terms !== null) {
            return self::$terms;
        }
        $terms = [];
        foreach (glob($CFG->dirroot . '/local/ltqconsole/settingsterms/*.json') ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (!is_array($data)) {
                debugging('Unreadable terms file ' . basename($file), DEBUG_DEVELOPER);
                continue;
            }
            foreach ($data as $key => $list) {
                foreach ((array) $list as $term) {
                    $folded = is_string($term) ? settings_search::fold($term) : '';
                    if ($folded !== '') {
                        $terms[(string) $key][$folded] = $folded;
                    }
                }
            }
        }
        self::$terms = array_map('array_values', $terms);
        return self::$terms;
    }

    /**
     * Plain text of a title or description of the administration.
     *
     * Texts of the core name elements in words ("the &lt;video&gt; element"). Angle brackets become single
     * guillemets, so that the text stays the same when the web service cleans it as plain text.
     *
     * @param mixed $text Text, markup or lang_string.
     * @param int $max Longest result in characters, 0 for no limit.
     * @return string
     */
    public static function plain($text, int $max = 0): string {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = strtr($text, ['<' => '‹', '>' => '›']);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($max > 0 && \core_text::strlen($text) > $max) {
            $text = \core_text::substr($text, 0, $max - 1) . '…';
        }
        return $text;
    }

    /**
     * Complete an entry with the folded fields the ranking compares.
     *
     * @param array $entry Entry with key, type, section, name, plugin, component, title, desc, path, url, caps, ctx
     *     (context the capabilities are checked in, 0 for none) and hidden.
     * @param array $terms Everyday terms by key.
     * @return array
     */
    public static function entry(array $entry, array $terms): array {
        $entry['t'] = settings_search::fold($entry['title']);
        $entry['n'] = settings_search::fold($entry['name']);
        $entry['p'] = settings_search::fold($entry['path']);
        $entry['d'] = settings_search::fold($entry['desc']);
        $entry['s'] = $terms[$entry['key']] ?? [];
        // The same without filler words, for the comparison with a whole query.
        $entry['tp'] = implode(' ', settings_search::tokens($entry['t']));
        $entry['sp'] = array_map(static fn(string $term): string => implode(' ', settings_search::tokens($term)), $entry['s']);
        return $entry;
    }

    /**
     * Build the index from the administration tree as the current user sees it.
     *
     * @return array[]
     */
    public static function build(): array {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $components = [];
        foreach (features::get_declarations() as $declaration) {
            $components[$declaration->component] = true;
        }
        $entries = [];
        self::walk(admin_get_root(false, true), [], false, array_keys($components), self::terms(), $entries, true);
        return $entries;
    }

    /**
     * The declaring component a page belongs to, from the start of its name.
     *
     * @param string $name Name of the page, for example local_ltqaudit_changes.
     * @param string[] $components Components that declare a feature key.
     * @return string Component or an empty string.
     */
    public static function component_of(string $name, array $components): string {
        $found = '';
        foreach ($components as $component) {
            if (($name === $component || str_starts_with($name, $component . '_')) && strlen($component) > strlen($found)) {
                $found = $component;
            }
        }
        return $found;
    }

    /**
     * Add a node of the administration tree and everything below it.
     *
     * The classes of the tree have other names in Moodle 5.3 than in 5.1, so nodes are told apart by what they
     * have: children, settings or an address.
     *
     * @param object $node Node of the tree.
     * @param string[] $path Visible names of the categories above.
     * @param bool $hidden Whether a category above is hidden.
     * @param string[] $components Components that declare a feature key.
     * @param array $terms Everyday terms by key.
     * @param array $entries Entries so far.
     * @param bool $isroot Whether the node is the root, which has no place in the path.
     * @return void
     */
    private static function walk(
        object $node,
        array $path,
        bool $hidden,
        array $components,
        array $terms,
        array &$entries,
        bool $isroot = false
    ): void {
        if (!$node->check_access()) {
            return;
        }
        $hidden = $hidden || $node->is_hidden();
        $title = self::plain($node->visiblename ?? '');
        if (method_exists($node, 'get_children')) {
            $below = $isroot ? $path : array_merge($path, [$title]);
            foreach ($node->get_children() as $child) {
                self::walk($child, $below, $hidden, $components, $terms, $entries);
            }
            return;
        }
        $name = (string) $node->name;
        $component = self::component_of($name, $components);
        if ($hidden && $component === '') {
            // Hidden pages are reached from other pages, not from a search. Pages of the suite stay in: the search
            // shows them while their module is switched off.
            return;
        }
        $caps = array_values(array_map('strval', (array) ($node->req_capability ?? [])));
        $ctx = empty($node->context) ? (int) \context_system::instance()->id : (int) $node->context->id;
        $pathtext = implode(' > ', $path);
        $issettingpage = property_exists($node, 'settings');
        if ($issettingpage) {
            $url = '/admin/settings.php?section=' . rawurlencode($name);
        } else if (!empty($node->url)) {
            try {
                $url = (new \moodle_url($node->url))->out_as_local_url(false);
            } catch (\Throwable $e) {
                // A page outside this site is not a place where something is set.
                return;
            }
        } else {
            return;
        }
        $entries[] = self::entry([
            'key' => 'page|' . $name,
            'type' => settings_search::TYPE_PAGE,
            'section' => $name,
            'name' => $name,
            'plugin' => '',
            'component' => $component,
            'title' => $title,
            'desc' => '',
            'path' => $pathtext,
            'url' => $url,
            'caps' => $caps,
            'ctx' => $ctx,
            'hidden' => $hidden,
        ], $terms);
        if (!$issettingpage) {
            return;
        }
        $pagepath = $pathtext === '' ? $title : $pathtext . ' > ' . $title;
        foreach ((array) $node->settings as $setting) {
            if (!is_object($setting) || !empty($setting->nosave) || !isset($setting->name)) {
                // Headings and descriptions between settings are not settings.
                continue;
            }
            $plugin = (string) ($setting->plugin ?? '');
            $settingname = (string) $setting->name;
            $entries[] = self::entry([
                'key' => ($plugin === '' ? 'core' : $plugin) . '|' . $settingname,
                'type' => settings_search::TYPE_SETTING,
                'section' => $name,
                'name' => $settingname,
                'plugin' => $plugin,
                'component' => $component !== '' ? $component : self::component_of($plugin, $components),
                'title' => self::plain($setting->visiblename ?? $settingname),
                'desc' => self::plain($setting->description ?? '', self::MAX_DESCRIPTION),
                'path' => $pagepath,
                'url' => '',
                'caps' => $caps,
                'ctx' => $ctx,
                'hidden' => $hidden,
            ], $terms);
        }
    }
}
