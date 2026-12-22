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
use local_ltqconsole\output\console_page;

/**
 * Search over the settings and pages of the site administration and over the feature keys (US-E14-002).
 *
 * The ranking (fold, tokens, score, rank) is pure: it works on arrays and does not read the site.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_search {
    /** @var int Number of hits shown. */
    public const LIMIT = 10;

    /** @var int Shortest query that is searched. */
    public const MIN_LENGTH = 2;

    /** @var int Longest query; the rest is cut off. */
    public const MAX_LENGTH = 100;

    /** @var string Hit that is one setting on a settings page. */
    public const TYPE_SETTING = 'setting';

    /** @var string Hit that is a page of the site administration. */
    public const TYPE_PAGE = 'page';

    /** @var string Hit that is a feature key of the control console. */
    public const TYPE_FEATURE = 'feature';

    /** @var string[] Folded words that say what to do, not what to find. */
    private const STOPWORDS = [
        'aendern', 'einstellen', 'festlegen', 'setzen', 'anpassen', 'konfigurieren', 'bearbeiten', 'verwalten',
        'der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einen', 'fuer', 'und', 'oder', 'von', 'wo', 'wie',
        'kann', 'ich', 'im', 'in', 'am', 'an', 'auf', 'zu', 'zum', 'zur', 'mit',
        'change', 'set', 'setting', 'settings', 'configure', 'edit', 'manage', 'the', 'a', 'an', 'of', 'for', 'and',
        'or', 'to', 'how', 'where', 'do', 'i', 'on', 'with',
    ];

    /**
     * Fold text for comparison: lower case, umlauts written out, everything but letters and digits is a space.
     *
     * @param string $text Text.
     * @return string
     */
    public static function fold(string $text): string {
        $text = mb_strtolower($text, 'UTF-8');
        $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }

    /**
     * Words of a query that are searched. Words that only say what to do are left out, unless nothing else is left.
     *
     * @param string $query Query as typed.
     * @return string[] Folded words without duplicates.
     */
    public static function tokens(string $query): array {
        $folded = self::fold($query);
        $words = $folded === '' ? [] : array_values(array_unique(explode(' ', $folded)));
        $kept = array_values(array_filter(
            $words,
            static fn(string $word): bool => mb_strlen($word, 'UTF-8') >= 2 && !in_array($word, self::STOPWORDS, true)
        ));
        return $kept ?: $words;
    }

    /**
     * Whether a word of the text starts with the token.
     *
     * @param string $text Folded text.
     * @param string $token Folded word.
     * @return bool
     */
    private static function word_starts(string $text, string $token): bool {
        return $text !== '' && str_contains(' ' . $text, ' ' . $token);
    }

    /**
     * How well one word of the query fits an entry. 0 means it does not fit at all.
     *
     * Everyday terms weigh most, then the short name and the title, then path and description.
     *
     * @param array $entry Entry of the index with the folded fields t, n, p, d and s.
     * @param string $token Folded word.
     * @return int
     */
    public static function token_score(array $entry, string $token): int {
        $best = 0;
        foreach ($entry['s'] as $term) {
            if ($term === $token) {
                $best = max($best, 90);
            } else if (self::word_starts($term, $token)) {
                $best = max($best, 60);
            }
        }
        if ($entry['n'] === $token) {
            $best = max($best, 80);
        } else if ($entry['n'] !== '' && str_contains($entry['n'], $token)) {
            $best = max($best, 30);
        }
        foreach (explode(' ', $entry['t']) as $word) {
            if ($word === $token) {
                $best = max($best, 70);
            } else if (str_starts_with($word, $token)) {
                $best = max($best, 45);
            } else if (strlen($word) >= 5 && str_starts_with($token, $word)) {
                // German compounds: "passwortregeln" fits a title with "passwort".
                $best = max($best, 20);
            }
        }
        if ($best < 25 && str_contains($entry['t'], $token)) {
            $best = 25;
        }
        if ($best < 15 && self::word_starts($entry['p'], $token)) {
            $best = 15;
        }
        if ($best < 10 && self::word_starts($entry['d'], $token)) {
            $best = 10;
        }
        return $best;
    }

    /**
     * Rank entries for a query, best first.
     *
     * An entry is a hit when every word of the query fits it. Only when no entry fits every word, entries that fit
     * some of the words are hits.
     *
     * @param array[] $entries Entries of the index.
     * @param string $query Query as typed.
     * @param int $limit Number of hits wanted.
     * @return array[] Entries, each with the key score.
     */
    public static function rank(array $entries, string $query, int $limit = self::LIMIT): array {
        $tokens = self::tokens($query);
        if (!$tokens) {
            return [];
        }
        $phrase = implode(' ', $tokens);
        $all = [];
        $some = [];
        foreach ($entries as $entry) {
            $sum = 0;
            $matched = 0;
            foreach ($tokens as $token) {
                $score = self::token_score($entry, $token);
                $sum += $score;
                $matched += $score > 0 ? 1 : 0;
            }
            if ($matched === 0) {
                continue;
            }
            // The query lost its filler words, so it is compared with terms and titles that lost theirs.
            $title = $entry['tp'] ?? $entry['t'];
            if (in_array($phrase, $entry['sp'] ?? $entry['s'], true)) {
                $sum += 150;
            }
            if ($title === $phrase) {
                $sum += 60;
            } else if (count($tokens) > 1 && str_contains($title, $phrase)) {
                $sum += 40;
            }
            $entry['score'] = $sum;
            if ($matched === count($tokens)) {
                $all[] = $entry;
            } else {
                $some[] = $entry;
            }
        }
        $hits = $all ?: $some;
        usort($hits, static function (array $a, array $b): int {
            return [$b['score'], strlen($a['t']), $a['key']] <=> [$a['score'], strlen($b['t']), $b['key']];
        });
        return array_slice($hits, 0, max(1, $limit));
    }

    /**
     * Feature keys of the control console as entries.
     *
     * @param array $terms Everyday terms by key, as settings_index::terms() returns them.
     * @return array[]
     */
    public static function feature_entries(array $terms): array {
        $path = get_string('console', 'local_ltqconsole') . ' > ' . get_string('featureflags', 'local_ltqconsole');
        $entries = [];
        foreach (features::get_declarations() as $declaration) {
            $entries[] = settings_index::entry([
                'key' => 'feature|' . $declaration->key,
                'type' => self::TYPE_FEATURE,
                'section' => '',
                'name' => $declaration->key,
                'plugin' => $declaration->component,
                'component' => $declaration->component,
                'title' => settings_index::plain($declaration->get_title()),
                'desc' => settings_index::plain($declaration->get_description(), settings_index::MAX_DESCRIPTION),
                'path' => $path,
                'url' => '',
                'caps' => [],
                'ctx' => 0,
                'hidden' => false,
            ], $terms);
        }
        return $entries;
    }

    /**
     * Modules that are switched off for the site, by declaring component.
     *
     * A module is off when the feature key named like its component is off. A component without such a key is off
     * when all of its keys are off; the link then leads to its first key that needs neither another key nor an
     * approval, so that one switch brings the module back.
     *
     * @return string[] Component => feature key to switch it on again.
     */
    public static function switched_off(): array {
        $keys = [];
        $plain = [];
        foreach (features::get_declarations() as $declaration) {
            $keys[$declaration->component][$declaration->key] = features::enabled($declaration->key);
            if (!$declaration->dependencies && !$declaration->requiresapproval) {
                // A key that can be switched on right away: no other key and no approval is needed first.
                $plain[$declaration->component] ??= $declaration->key;
            }
        }
        $off = [];
        foreach ($keys as $component => $states) {
            if (array_key_exists($component, $states)) {
                if (!$states[$component]) {
                    $off[$component] = $component;
                }
            } else if (!in_array(true, $states, true)) {
                $off[$component] = $plain[$component] ?? (string) array_key_first($states);
            }
        }
        return $off;
    }

    /**
     * Search for the current user.
     *
     * Hits are settings and pages of the site administration that this user may open, and feature keys. A hit that
     * belongs to a module whose feature key is switched off says so and links to the key (AK4).
     *
     * @param string $query Query as typed.
     * @param int $limit Number of hits wanted.
     * @return array[] Hits for the template and the web service.
     */
    public static function search(string $query, int $limit = self::LIMIT): array {
        $query = \core_text::substr(trim($query), 0, self::MAX_LENGTH);
        if (\core_text::strlen($query) < self::MIN_LENGTH) {
            return [];
        }
        $off = self::switched_off();
        $allowed = [];
        $entries = [];
        foreach (settings_index::get() as $entry) {
            // A hidden page is only a hit while its module is switched off: then it explains where to switch it on.
            if ($entry['hidden'] && !isset($off[$entry['component']])) {
                continue;
            }
            // The index is built with the rights of this user. This check covers rights taken away since then.
            $may = !$entry['caps'];
            foreach ($entry['caps'] as $capability) {
                $id = $capability . '@' . $entry['ctx'];
                if (!isset($allowed[$id])) {
                    $context = \context::instance_by_id($entry['ctx'], IGNORE_MISSING);
                    $allowed[$id] = $context && has_capability($capability, $context);
                }
                $may = $may || $allowed[$id];
            }
            if ($may) {
                $entries[] = $entry;
            }
        }
        $entries = array_merge($entries, self::feature_entries(settings_index::terms()));

        $consoleurl = '/local/ltqconsole/index.php';
        $hits = [];
        foreach (self::rank($entries, $query, $limit) as $entry) {
            $flag = $entry['type'] === self::TYPE_FEATURE ? $entry['name'] : ($off[$entry['component']] ?? null);
            $moduleoff = $entry['type'] === self::TYPE_FEATURE ? !features::enabled($entry['name']) : $flag !== null;
            if ($entry['type'] === self::TYPE_FEATURE) {
                $url = new \moodle_url($consoleurl, null, console_page::dom_id($entry['name']));
            } else if ($entry['type'] === self::TYPE_SETTING) {
                $url = new \moodle_url(
                    '/admin/settings.php',
                    ['section' => $entry['section'], 'ltqfocus' => 1],
                    'admin-' . $entry['name']
                );
            } else {
                $url = new \moodle_url($entry['url']);
            }
            $showflag = $moduleoff && $flag !== null && $entry['type'] !== self::TYPE_FEATURE;
            $hits[] = [
                'type' => $entry['type'],
                'typelabel' => get_string('searchtype' . $entry['type'], 'local_ltqconsole'),
                'title' => $entry['title'],
                'path' => $entry['path'],
                'description' => $entry['desc'],
                'shortname' => $entry['type'] === self::TYPE_SETTING
                    ? ($entry['plugin'] === '' ? $entry['name'] : $entry['plugin'] . ' | ' . $entry['name'])
                    : '',
                'url' => $url->out(false),
                'moduleoff' => $moduleoff,
                'flagurl' => $showflag ? (new \moodle_url($consoleurl, null, console_page::dom_id($flag)))->out(false) : '',
            ];
        }
        return $hits;
    }
}
