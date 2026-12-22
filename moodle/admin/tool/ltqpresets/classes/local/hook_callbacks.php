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

/**
 * Hook callbacks of tool_ltqpresets.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_ltqpresets\local;

/**
 * Callbacks of the hooks of the control console and of tool_usertours.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Declare the feature keys of the plugin (ADR-0013).
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            onboarding_tour::FEATURE,
            default: true,
            title: 'feature_onboardingtour',
            description: 'feature_onboardingtour_desc',
        );
    }

    /**
     * Add the filter of the onboarding tour.
     *
     * @param \tool_usertours\hook\before_serverside_filter_fetch $hook Hook.
     * @return void
     */
    public static function add_tour_filter(\tool_usertours\hook\before_serverside_filter_fetch $hook): void {
        $hook->add_filter_by_classname(onboarding_filter::class);
    }
}
