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

namespace tiny_ltqa11yhint\local;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    tiny_ltqa11yhint
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the plugin: check in the editor. */
    public const FEATURE = 'tiny_ltqa11yhint';

    /** @var string Feature key of the automatic hint while writing and after saving (US-E05-006 AK3). */
    public const FEATURE_SAVEHINT = 'tiny_ltqa11yhint:savehint';

    /**
     * Declare the feature keys in the control console (ADR-0013): the check in the editor and, depending on it, the
     * automatic hint. Both are on by default and switchable per category and course; a preset of tool_ltqpresets can
     * switch them through its section "features".
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $levels = [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE];
        $hook->add_feature(
            self::FEATURE,
            default: true,
            levels: $levels,
            title: 'feature_check',
            description: 'feature_check_desc',
        );
        $hook->add_feature(
            self::FEATURE_SAVEHINT,
            default: true,
            levels: $levels,
            dependencies: [self::FEATURE],
            title: 'feature_savehint',
            description: 'feature_savehint_desc',
        );
    }

    /**
     * Turn the number of issues that the editor found while a form was submitted into a notification of the core.
     * The notification appears once on the next page, after saving or with the form again; afterwards the status line
     * of the editor shows the hint when the text is edited again.
     *
     * @param \core\hook\after_config $hook Hook.
     * @return void
     */
    public static function after_config(\core\hook\after_config $hook): void {
        try {
            save_hint::queue_from_request();
        } catch (\Throwable $e) {
            debugging('tiny_ltqa11yhint: hint after saving failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
