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

namespace block_ltqnext\tests;

use block_ltqnext\local\compat;
use block_ltqnext\local\store;

/**
 * Common set-up of the tests of block_ltqnext: courses with activity completion, completion states and visits.
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class next_testcase extends \advanced_testcase {
    /** @var int Frozen time of the tests (Monday, 7 December 2026, 08:00 UTC). */
    protected const NOW = 1796630400;

    /**
     * Reset the database, freeze the clock and start without cached entries.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->libdir . '/completionlib.php');
        set_config('enablecompletion', 1);
        set_config('enableavailability', 1);
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        get_log_manager(true);
        $this->mock_clock_with_frozen(self::NOW);
        compat::override_for_testing(null);
        store::purge();
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Course with activity completion.
     *
     * @param array $record Further fields.
     * @return \stdClass
     */
    protected function create_course(array $record = []): \stdClass {
        return $this->getDataGenerator()->create_course($record + ['enablecompletion' => 1, 'numsections' => 3]);
    }

    /**
     * Page with manual completion.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param array $record Further fields.
     * @return \stdClass Module record with cmid.
     */
    protected function create_page(\stdClass $course, string $name, array $record = []): \stdClass {
        return $this->getDataGenerator()->create_module('page', $record + [
            'course' => $course->id,
            'name' => $name,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ]);
    }

    /**
     * Assignment with a deadline and manual completion.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param int $duedate Deadline.
     * @param array $record Further fields.
     * @return \stdClass Module record with cmid.
     */
    protected function create_assign(\stdClass $course, string $name, int $duedate, array $record = []): \stdClass {
        return $this->getDataGenerator()->create_module('assign', $record + [
            'course' => $course->id,
            'name' => $name,
            'duedate' => $duedate,
            'allowsubmissionsfromdate' => 0,
            'cutoffdate' => 0,
            'gradingduedate' => 0,
            'assignsubmission_onlinetext_enabled' => 1,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ]);
    }

    /**
     * Student enrolled in courses.
     *
     * @param \stdClass[] $courses Courses.
     * @param string $role Role short name.
     * @return \stdClass
     */
    protected function create_learner(array $courses, string $role = 'student'): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        foreach ($courses as $course) {
            $this->getDataGenerator()->enrol_user($user->id, $course->id, $role);
        }
        return $user;
    }

    /**
     * Mark an activity as completed (manual completion of the core) for a person.
     *
     * @param \stdClass $module Module record with cmid.
     * @param \stdClass $user Person.
     * @return void
     */
    protected function complete(\stdClass $module, \stdClass $user): void {
        [$course, $cm] = get_course_and_cm_from_cmid($module->cmid);
        $completion = new \completion_info($course);
        $completion->update_state($cm, COMPLETION_COMPLETE, $user->id);
    }

    /**
     * Record a visit of an activity in the standard log store, as the view event of the activity would.
     *
     * @param \stdClass $module Module record with cmid.
     * @param \stdClass $user Person.
     * @param int $time Time of the visit.
     * @return void
     */
    protected function visit(\stdClass $module, \stdClass $user, int $time = 0): void {
        global $DB;
        [$course, $cm] = get_course_and_cm_from_cmid($module->cmid);
        $context = \context_module::instance($cm->id);
        $DB->insert_record('logstore_standard_log', (object) [
            'eventname' => '\\mod_' . $cm->modname . '\\event\\course_module_viewed',
            'component' => 'mod_' . $cm->modname,
            'action' => 'viewed',
            'target' => 'course_module',
            'objecttable' => $cm->modname,
            'objectid' => $cm->instance,
            'crud' => 'r',
            'edulevel' => 2,
            'contextid' => $context->id,
            'contextlevel' => CONTEXT_MODULE,
            'contextinstanceid' => $cm->id,
            'userid' => $user->id,
            'courseid' => $course->id,
            'relateduserid' => null,
            'anonymous' => 0,
            'other' => 'N;',
            'timecreated' => $time ?: self::NOW,
            'origin' => 'web',
            'ip' => '127.0.0.1',
            'realuserid' => null,
        ]);
        store::invalidate((int) $user->id);
    }

    /**
     * Course module ids of entries.
     *
     * @param array $items Entries.
     * @return int[]
     */
    protected function cmids(array $items): array {
        return array_map(fn(array $item): int => $item['cmid'], $items);
    }

    /**
     * Reset the course caches of the request so that a changed structure or completion is read again.
     *
     * @return void
     */
    protected function reset_request_caches(): void {
        get_fast_modinfo(0, 0, true);
        \cache::make('core', 'completion')->purge();
        store::purge();
    }
}
