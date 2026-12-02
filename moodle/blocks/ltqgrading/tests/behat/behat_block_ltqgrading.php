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
 * Steps of block_ltqgrading.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of block_ltqgrading: time of submissions, feature flag and colour mode of theme_ltq.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_block_ltqgrading extends behat_base {
    /**
     * Move the latest submission of a person in an assignment into the past.
     *
     * @Given /^the ltq grading submission of "(?P<user>[^"]*)" in "(?P<idnumber>[^"]*)" was made "(?P<hours>\d+)" hours ago$/
     * @param string $username User name.
     * @param string $idnumber Id number of the assignment.
     * @param int $hours Hours.
     */
    public function the_ltq_grading_submission_was_made_hours_ago(string $username, string $idnumber, int $hours): void {
        global $DB;
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        $cm = $DB->get_record('course_modules', ['idnumber' => $idnumber], '*', MUST_EXIST);
        $DB->set_field('assign_submission', 'timemodified', time() - $hours * HOURSECS, [
            'assignment' => $cm->instance,
            'userid' => $user->id,
            'latest' => 1,
        ]);
        \block_ltqgrading\local\store::course_changed((int) $cm->course);
    }

    /**
     * Switch the feature of the block on or off for the whole site in the control console.
     *
     * @Given /^the ltq grading feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_grading_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('block_ltqgrading', \context_system::instance(), $state === 'on');
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq grading site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<user_string>(?:[^"]|\\")*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_ltq_grading_site_uses_the_ltq_theme(string $mode, string $username): void {
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Check whether the list of further activities is open or closed.
     *
     * The open attribute of the details element is read, because browsers differ in what they report as visible
     * inside a closed details element.
     *
     * @Then /^the further activities of the ltq grading block are (?P<state_string>open|closed)$/
     * @param string $state Open or closed.
     */
    public function the_further_activities_of_the_ltq_grading_block_are(string $state): void {
        $expected = $state === 'open';
        $this->wait_for_pending_js();
        $actual = (bool) $this->evaluate_script(
            "(function() { var d = document.querySelector('.block-ltqgrading-more'); return d !== null && d.open === true; })()"
        );
        if ($actual !== $expected) {
            throw new \Behat\Mink\Exception\ExpectationException(
                "The further activities are not {$state}.",
                $this->getSession()
            );
        }
    }
}
