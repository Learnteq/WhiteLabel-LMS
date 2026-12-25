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

namespace report_ltqprogress\tests;

use report_ltqprogress\local\compat;

/**
 * Common set-up of the tests of report_ltqprogress: a frozen clock and helpers that write the data of the core the
 * report reads. Every time the report compares is set by the tests, so no test depends on the real time.
 *
 * @package    report_ltqprogress
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class progress_testcase extends \advanced_testcase {
    /** @var int Frozen time of the tests (Monday, 7 December 2026, 08:00 UTC). */
    protected const NOW = 1796630400;

    /**
     * Reset the database and freeze the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(self::NOW);
        compat::override_for_testing(null);
        // The feature is off by default; the tests work on a site that switched it on.
        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state('report_ltqprogress', \context_system::instance(), true);
        $this->setUser(null);
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Enrol a new student whose enrolment started at a given time.
     *
     * @param \stdClass $course Course.
     * @param int $since Start of the enrolment.
     * @param array $record Fields of the user.
     * @return \stdClass User.
     */
    protected function student(\stdClass $course, int $since, array $record = []): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student', $record);
        $DB->set_field('user_enrolments', 'timecreated', $since, ['userid' => $user->id]);
        $DB->set_field('user_enrolments', 'timestart', 0, ['userid' => $user->id]);
        return $user;
    }

    /**
     * Store the last access of a participant to a course.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $user Participant.
     * @param int $time Time of the access.
     * @return void
     */
    protected function accessed(\stdClass $course, \stdClass $user, int $time): void {
        global $DB;
        $DB->insert_record('user_lastaccess', ['userid' => $user->id, 'courseid' => $course->id, 'timeaccess' => $time]);
    }

    /**
     * Mark an activity as completed by a participant.
     *
     * @param \stdClass $module Module record of the generator (with cmid).
     * @param \stdClass $user Participant.
     * @param int $state Completion state of the core.
     * @return void
     */
    protected function completed(\stdClass $module, \stdClass $user, int $state = COMPLETION_COMPLETE): void {
        global $DB;
        $DB->insert_record('course_modules_completion', [
            'coursemoduleid' => $module->cmid,
            'userid' => $user->id,
            'completionstate' => $state,
            'timemodified' => self::NOW,
        ]);
    }

    /**
     * Create an assignment with online text that is open for submission.
     *
     * @param \stdClass $course Course.
     * @param array $record Further fields; nosubmissions = 1 for an assignment without submission.
     * @return \stdClass Module record.
     */
    protected function assignment(\stdClass $course, array $record = []): \stdClass {
        global $DB;
        $nosubmissions = (int) ($record['nosubmissions'] ?? 0);
        unset($record['nosubmissions']);
        $assign = $this->getDataGenerator()->create_module('assign', $record + [
            'course' => $course->id,
            'allowsubmissionsfromdate' => 0,
            'duedate' => 0,
            'assignsubmission_onlinetext_enabled' => 1,
        ]);
        // The core derives the field from the submission plugins; the tests set it directly.
        $DB->set_field('assign', 'nosubmissions', $nosubmissions, ['id' => $assign->id]);
        return $assign;
    }

    /**
     * Store the latest submission of a participant or of a team.
     *
     * @param \stdClass $assign Module record of the assignment.
     * @param int $userid Participant, 0 for a team.
     * @param int $groupid Team, 0 for the default team or a submission of a participant.
     * @param string $status Status of mod_assign.
     * @return void
     */
    protected function submission(\stdClass $assign, int $userid, int $groupid = 0, string $status = 'submitted'): void {
        global $DB;
        $DB->insert_record('assign_submission', [
            'assignment' => $assign->id,
            'userid' => $userid,
            'groupid' => $groupid,
            'timecreated' => self::NOW,
            'timemodified' => self::NOW,
            'status' => $status,
            'attemptnumber' => 0,
            'latest' => 1,
        ]);
    }
}
