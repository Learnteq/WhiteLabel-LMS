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

namespace local_ltqcalendar\local;

/**
 * Hook callbacks of local_ltqcalendar.
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the plugin (ADR-0013). */
    public const FEATURE = 'local_ltqcalendar';

    /** @var string Page type of the calendar of the core. */
    public const CALENDAR_PAGETYPE = 'calendar-view';

    /**
     * Declare the feature key in the control console (ADR-0013). On by default. A subscription belongs to a person
     * and covers all of their courses, so the key is switched on the instance level only.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            self::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_calendar',
            description: 'feature_calendar_desc',
            datacounter: [self::class, 'count_data'],
        );
    }

    /**
     * Number of stored subscriptions for the control console. Subscriptions belong to the instance level.
     *
     * @param \context $context Context.
     * @return int
     */
    public static function count_data(\context $context): int {
        return $context->contextlevel == CONTEXT_SYSTEM ? token::count() : 0;
    }

    /**
     * Add "Subscribe" to the header of the calendar of the core (US-E09-003 AK1). With the feature switched off, for
     * guests and without the capability the link is missing without an error. The callback never throws, because the
     * hook manager of the core calls it without catching errors on every page.
     *
     * @param \core\hook\output\before_http_headers $hook Hook.
     * @return void
     */
    public static function add_calendar_action(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        try {
            if ($PAGE->pagetype !== self::CALENDAR_PAGETYPE || !access::can_view()) {
                return;
            }
            $PAGE->add_header_action(\html_writer::link(
                new \moodle_url('/local/ltqcalendar/index.php'),
                get_string('subscribe', 'local_ltqcalendar'),
                ['class' => 'btn btn-secondary', 'data-region' => 'local-ltqcalendar-subscribe']
            ));
        } catch (\Throwable $e) {
            debugging('local_ltqcalendar: calendar action failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
