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
 * User tour filter that applies the feature flag to the onboarding tour (US-E01-005 AK4).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_ltqpresets\local;

use tool_usertours\local\filter\base;
use tool_usertours\tour;

/**
 * Server side filter of tool_usertours: hides the onboarding tour while its feature flag is off.
 *
 * All other tours match. Without the control console there is no flag and the tour is shown. The filter has no
 * settings, so it adds nothing to the tour form.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class onboarding_filter extends base {
    /**
     * Name of the filter.
     *
     * @return string
     */
    public static function get_filter_name() {
        return onboarding_tour::MARKER;
    }

    /**
     * Whether the tour may be shown.
     *
     * @param tour $tour Tour.
     * @param \context $context Context of the page.
     * @return bool
     */
    public static function filter_matches(tour $tour, \context $context) {
        if ($tour->get_config(onboarding_tour::MARKER) === null || !compat::has_console()) {
            return true;
        }
        return \local_ltqconsole\api\features::enabled(onboarding_tour::FEATURE);
    }

    /**
     * No form elements.
     *
     * @param \MoodleQuickForm $mform Form.
     * @return void
     */
    public static function add_filter_to_form(\MoodleQuickForm &$mform) {
    }

    /**
     * No form values.
     *
     * @param tour $tour Tour.
     * @param \stdClass $data Form data.
     * @return \stdClass
     */
    public static function prepare_filter_values_for_form(tour $tour, \stdClass $data) {
        return $data;
    }

    /**
     * Nothing to save.
     *
     * @param tour $tour Tour.
     * @param \stdClass $data Form data.
     * @return void
     */
    public static function save_filter_values_from_form(tour $tour, \stdClass $data) {
    }
}
