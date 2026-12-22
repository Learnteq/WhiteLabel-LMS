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
 * Steps of report_ltqprogress.
 *
 * @package    report_ltqprogress
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Steps of report_ltqprogress: feature flag, direct visit of the report and age of an enrolment.
 *
 * @package    report_ltqprogress
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_report_ltqprogress extends behat_base {
    /**
     * Switch the feature of the plugin on or off for the whole site in the control console.
     *
     * @Given /^the ltq course progress feature is switched (?P<state_string>on|off)$/
     * @param string $state On or off.
     */
    public function the_ltq_course_progress_feature_is_switched(string $state): void {
        \local_ltqconsole\api\features::set_state('report_ltqprogress', \context_system::instance(), $state === 'on');
    }

    /**
     * Open the report of a course by its address, also for persons who have no link to it.
     *
     * @When /^I visit the ltq course progress report of "(?P<shortname_string>(?:[^"]|\\")*)"$/
     * @param string $shortname Short name of the course.
     */
    public function i_visit_the_ltq_course_progress_report_of(string $shortname): void {
        global $DB;
        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/report/ltqprogress/index.php?id=' . $courseid]);
    }

    /**
     * Move the start of the enrolments of a participant in a course into the past, so that the participant counts as
     * inactive without ever opening the course.
     *
     * @Given /^the ltq course progress enrolment of "([^"]*)" in "([^"]*)" started "(\d+)" days ago$/
     * @param string $username User name.
     * @param string $shortname Short name of the course.
     * @param int $days Days before now.
     */
    public function the_ltq_course_progress_enrolment_started(string $username, string $shortname, int $days): void {
        global $DB;
        $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $since = \core\di::get(\core\clock::class)->time() - $days * DAYSECS;
        foreach ($DB->get_records('enrol', ['courseid' => $courseid], '', 'id') as $enrol) {
            $DB->set_field('user_enrolments', 'timestart', $since, ['enrolid' => $enrol->id, 'userid' => $userid]);
            $DB->set_field('user_enrolments', 'timecreated', $since, ['enrolid' => $enrol->id, 'userid' => $userid]);
        }
    }
}
