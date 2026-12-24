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
 * The onboarding tour of the dashboard (US-E01-005).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_ltqpresets\local;

use tool_usertours\helper;
use tool_usertours\manager;
use tool_usertours\tour;

/**
 * Installs and removes the onboarding tour, which is a tour of the core tool tool_usertours.
 *
 * The tour is imported once. After that it belongs to the site: administrators can change or disable it in the user
 * tour administration.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class onboarding_tour {
    /** @var string Feature key of the control console that shows or hides the tour. */
    public const FEATURE = 'tool_ltqpresets:onboardingtour';

    /** @var string Key in the tour configuration that marks the tour of this plugin. */
    public const MARKER = 'tool_ltqpresets_onboarding';

    /**
     * Queue the installation of the tour.
     *
     * On a new site tool_usertours is installed after this plugin and adds its own tours in front of the existing
     * ones, so the tour can only be imported after the installation or upgrade has finished. Test sites get no tour,
     * as the core does with its own tours, because a tour on the dashboard gets in the way of other tests.
     *
     * @return void
     */
    public static function queue(): void {
        if (defined('BEHAT_SITE_RUNNING') || (defined('PHPUNIT_TEST') && PHPUNIT_TEST)) {
            return;
        }
        \core\task\manager::queue_adhoc_task(new \tool_ltqpresets\task\install_onboarding_tour(), true);
    }

    /**
     * Import the tour and put it in front of all other tours, unless it exists already.
     *
     * Only one tour is shown per page, so the tour has to be the first one that matches the dashboard.
     *
     * @return void
     */
    public static function install(): void {
        if (self::find()) {
            return;
        }
        $tour = manager::import_tour_from_json(file_get_contents(__DIR__ . '/../../tours/onboarding.json'));
        // Without this time the core would start a completed tour again (tour::should_show_for_user()).
        $tour->set_config('majorupdatetime', time());
        $tour->set_sortorder(-1)->persist(true);
        helper::reset_tour_sortorder();
    }

    /**
     * Remove the tour including the completion state of all users.
     *
     * @return void
     */
    public static function remove(): void {
        foreach (self::find() as $tour) {
            $tour->remove();
        }
    }

    /**
     * Tours that carry the marker of this plugin.
     *
     * @return tour[]
     */
    public static function find(): array {
        global $DB;
        $tours = array_map(fn($record) => tour::load_from_record($record), $DB->get_records('tool_usertours_tours'));
        return array_values(array_filter($tours, fn(tour $tour) => $tour->get_config(self::MARKER) !== null));
    }
}
