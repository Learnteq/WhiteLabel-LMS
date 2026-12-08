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
 * Banner with the warning levels of the package limits and unread notices of the platform, added to the top of the
 * page body through the hook before_standard_top_of_body_html_generation (US-E22-002).
 *
 * The banner appears only for persons with local/ltqplatform:viewlimits (warning levels) or
 * local/ltqplatform:viewnotices (notices), never on login, maintenance, embedded or print pages, and costs no more
 * than a capability check and a cache access per page. Each warning level can be closed; it appears again when a
 * higher level is reached or the level is reached again after it was cleared. A small script moves the banner into
 * the notification area of the page, below the fixed navigation bar.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class banner {
    /** @var string Feature key of the warning levels. */
    public const FEATURE = 'local_ltqplatform:limits';

    /** @var string Preference with the closed warning levels per limit. */
    public const PREFERENCE = 'local_ltqplatform_dismissed';

    /** @var string[] Page layouts without banner. */
    public const EXCLUDED_LAYOUTS = ['login', 'maintenance', 'embedded', 'popup', 'frametop', 'print', 'redirect', 'secure'];

    /**
     * Whether the page may show a banner at all.
     *
     * @param \moodle_page $page Page.
     * @return bool
     */
    public static function is_page_eligible(\moodle_page $page): bool {
        global $CFG;
        if (during_initial_install() || !empty($CFG->upgraderunning) || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)) {
            return false;
        }
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        return !in_array((string) $page->pagelayout, self::EXCLUDED_LAYOUTS, true);
    }

    /**
     * Items of the banner for the current person.
     *
     * @param \moodle_page $page Page.
     * @return array List of template contexts of the items.
     */
    public static function items(\moodle_page $page): array {
        $system = \context_system::instance();
        $items = [];
        if (has_capability('local/ltqplatform:viewlimits', $system) && compat::feature_enabled(self::FEATURE)) {
            $dismissed = self::dismissed();
            $limits = limits::snapshot()['limits'];
            // The most urgent level comes first, so that keyboard and screen reader users reach it first.
            uksort($limits, fn($a, $b) => [$limits[$b]['level'], $a] <=> [$limits[$a]['level'], $b]);
            foreach ($limits as $key => $state) {
                if ($state['level'] <= 0 || ($dismissed[$key] ?? '') === self::dismiss_token($state)) {
                    continue;
                }
                $items[] = self::limit_item((string) $key, $state, $page);
            }
        }
        if (has_capability('local/ltqplatform:viewnotices', $system) && compat::feature_enabled(notices::FEATURE)) {
            $unread = notices::unread_count();
            if ($unread > 0) {
                $items[] = [
                    'id' => 'local-ltqplatform-banner-notices',
                    'alertclass' => 'alert-info',
                    'title' => get_string('banner_notices_title', 'local_ltqplatform'),
                    'text' => get_string('banner_notices', 'local_ltqplatform', $unread),
                    'links' => [[
                        'url' => (new \moodle_url('/local/ltqplatform/notices.php'))->out(false),
                        'text' => get_string('banner_notices_link', 'local_ltqplatform'),
                    ]],
                    'dismiss' => null,
                ];
            }
        }
        return $items;
    }

    /**
     * HTML of the banner, empty if there is nothing to show.
     *
     * @param \renderer_base $renderer Renderer of the page.
     * @param \moodle_page $page Page.
     * @return string
     */
    public static function render(\renderer_base $renderer, \moodle_page $page): string {
        if (!self::is_page_eligible($page)) {
            return '';
        }
        $items = self::items($page);
        if ($items === []) {
            return '';
        }
        $page->requires->js_call_amd('local_ltqplatform/banner', 'init');
        return $renderer->render_from_template('local_ltqplatform/banner', [
            'label' => get_string('banner_label', 'local_ltqplatform'),
            'items' => $items,
        ]);
    }

    /**
     * Close the banner of a limit for the reached level.
     *
     * @param string $key Limit key.
     * @return bool Whether a reached level was closed.
     */
    public static function dismiss(string $key): bool {
        $state = limits::snapshot()['limits'][$key] ?? null;
        if ($state === null || $state['level'] <= 0) {
            return false;
        }
        $dismissed = self::dismissed();
        $dismissed[$key] = self::dismiss_token($state);
        // Only limits that are still configured are kept, so the preference stays small.
        $dismissed = array_intersect_key($dismissed, limits::snapshot()['limits']);
        set_user_preference(self::PREFERENCE, json_encode($dismissed));
        return true;
    }

    /**
     * Closed levels of the current person.
     *
     * @return array Limit key to token.
     */
    public static function dismissed(): array {
        $value = json_decode((string) get_user_preferences(self::PREFERENCE, ''), true);
        return is_array($value) ? array_filter($value, 'is_string') : [];
    }

    /**
     * Token of a reached level: level and time it was reached.
     *
     * @param array $state State of a limit.
     * @return string
     */
    private static function dismiss_token(array $state): string {
        return (int) $state['level'] . ':' . (int) $state['timereached'];
    }

    /**
     * Template context of a limit.
     *
     * @param string $key Limit key.
     * @param array $state State of the limit.
     * @param \moodle_page $page Page.
     * @return array
     */
    private static function limit_item(string $key, array $state, \moodle_page $page): array {
        $full = $state['level'] >= 100;
        $a = (object) [
            'limit' => limits::name($key),
            'level' => (int) $state['level'],
            'value' => self::number($state['value']),
            'max' => self::number($state['max']),
            'percent' => format_float($state['ratio'] * 100, 0),
        ];
        $links = [[
            'url' => (new \moodle_url('/local/ltqplatform/limits.php'))->out(false),
            'text' => get_string('banner_limits_link', 'local_ltqplatform'),
        ]];
        if (platform::portal_url() !== '') {
            $links[] = ['url' => platform::portal_url(), 'text' => get_string('banner_portal_link', 'local_ltqplatform')];
        }
        $returnurl = '/';
        if ($page->has_set_url()) {
            try {
                $returnurl = $page->url->out_as_local_url(false);
            } catch (\coding_exception $e) {
                $returnurl = '/';
            }
        }
        return [
            'id' => 'local-ltqplatform-banner-' . strtolower($key),
            'alertclass' => $full ? 'alert-danger' : 'alert-warning',
            'title' => get_string($full ? 'banner_full_title' : 'banner_warning_title', 'local_ltqplatform', $a),
            'text' => get_string($full ? 'banner_full' : 'banner_warning', 'local_ltqplatform', $a),
            'links' => $links,
            'dismiss' => [
                'action' => (new \moodle_url('/local/ltqplatform/dismiss.php'))->out(false),
                'sesskey' => sesskey(),
                'limit' => $key,
                'returnurl' => $returnurl,
                'label' => get_string('banner_dismiss', 'local_ltqplatform'),
                'detail' => get_string('banner_dismiss_detail', 'local_ltqplatform', $a),
            ],
        ];
    }

    /**
     * Number for display: whole numbers without, others with one decimal.
     *
     * @param float $value Value.
     * @return string
     */
    public static function number(float $value): string {
        return format_float($value, floor($value) === $value ? 0 : 1);
    }
}
