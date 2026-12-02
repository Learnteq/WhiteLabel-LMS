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
 * Steps of block_ltqnext.
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of block_ltqnext: completion of activities, feature flag and colour mode of theme_ltq.
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_block_ltqnext extends behat_base {
    /**
     * Mark an activity with manual completion as completed for a person.
     *
     * @Given /^the ltq next activity "(?P<idnumber_string>(?:[^"]|\\")*)" is completed by "(?P<username_string>(?:[^"]|\\")*)"$/
     * @param string $idnumber Id number of the activity.
     * @param string $username User name.
     */
    public function the_ltq_next_activity_is_completed_by(string $idnumber, string $username): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/completionlib.php');
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        $cmid = (int) $DB->get_field('course_modules', 'id', ['idnumber' => $idnumber], MUST_EXIST);
        [$course, $cm] = get_course_and_cm_from_cmid($cmid);
        (new \completion_info($course))->update_state($cm, COMPLETION_COMPLETE, (int) $user->id);
    }

    /**
     * Switch the feature of the block on or off for the whole site in the control console.
     *
     * @Given /^the ltq next feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_next_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_system::instance(), $state === 'on');
    }

    /**
     * Use Boost in a colour mode for a person. The scenario is skipped where Boost has no colour modes (before 5.3).
     *
     * @Given /^the ltq next site uses Boost in "(?P<mode_string>light|dark)" mode for "(?P<user_string>(?:[^"]|\\")*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_next_site_uses_boost_in_mode(string $mode, string $username): void {
        $preference = \block_ltqnext\local\compat::boost_colour_preference();
        if ($preference === null) {
            throw new SkippedException('Boost has no colour modes on this version.');
        }
        set_config('enablecolourmodes', 1, 'theme_boost');
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        set_user_preference($preference, $mode, (int) $user->id);
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq next site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<user_string>(?:[^"]|\\")*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_next_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }
}
