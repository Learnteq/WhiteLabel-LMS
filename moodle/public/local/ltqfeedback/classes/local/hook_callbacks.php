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

namespace local_ltqfeedback\local;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the plugin (ADR-0013). */
    public const FEATURE = 'local_ltqfeedback';

    /**
     * Declare the feature key in the control console (ADR-0013). On by default, switchable per category and course.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            self::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_feedback',
            description: 'feature_feedback_desc',
        );
    }

    /**
     * Add "My feedback" to the user menu (US-E06-007 AK1). Without the feature on the instance level, for guests and
     * without the capability the entry is missing without an error (AK4). The callback never throws, because the hook
     * manager of the core calls it without catching errors on every page.
     *
     * @param \core_user\hook\extend_user_menu $hook Hook.
     * @return void
     */
    public static function extend_user_menu(\core_user\hook\extend_user_menu $hook): void {
        try {
            if (!access::can_view()) {
                return;
            }
            compat::add_user_menu_link(
                $hook,
                new \moodle_url('/local/ltqfeedback/index.php'),
                get_string('myfeedback', 'local_ltqfeedback')
            );
        } catch (\Throwable $e) {
            debugging('local_ltqfeedback: user menu entry failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
