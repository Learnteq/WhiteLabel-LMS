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

namespace report_ltqprogress\local;

/**
 * Hook callbacks of report_ltqprogress.
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the plugin (ADR-0013). */
    public const FEATURE = 'report_ltqprogress';

    /**
     * Declare the feature key in the control console (ADR-0013). Off by default: the report shows last access and
     * inactivity per person, so the site switches it on deliberately (OP-7.N23-03). The plugin stores no data.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            self::FEATURE,
            default: false,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_progress',
            description: 'feature_progress_desc',
        );
    }
}
