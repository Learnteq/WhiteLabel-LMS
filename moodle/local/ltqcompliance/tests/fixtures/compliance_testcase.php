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

namespace local_ltqcompliance\tests;

use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\rule;

/**
 * Common set-up of the tests of local_ltqcompliance: courses with completion, profile fields, rules and a frozen
 * clock.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class compliance_testcase extends \advanced_testcase {
    /** @var int Frozen start time of the tests: 1 March 2027, 12:00 UTC. */
    protected const START = 1803902400;

    /** @var \core\clock|null Frozen clock. */
    protected $clock = null;

    /**
     * Reset the database, freeze the clock, switch the feature on and act as administrator.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(null);
        $CFG->enablecompletion = 1;
        $this->setTimezone('UTC', 'UTC');
        $this->clock = $this->mock_clock_with_frozen(self::START);
        $this->setAdminUser();
        $this->lock_user_fields(rule::USER_FIELDS);
    }

    /**
     * Lock fields of the account for all enabled authentication methods, as rules and teams need it.
     *
     * @param string[] $fields Columns of the table user.
     * @param string $value Lock value, locked or unlocked.
     * @return void
     */
    protected function lock_user_fields(array $fields, string $value = 'locked'): void {
        foreach (get_enabled_auth_plugins() as $auth) {
            foreach ($fields as $field) {
                set_config('field_lock_' . $field, $value, 'auth_' . $auth);
            }
        }
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        $this->clock = null;
        parent::tearDown();
    }

    /**
     * Move the frozen clock.
     *
     * @param int $time New time.
     * @return void
     */
    protected function set_time(int $time): void {
        $this->clock = $this->mock_clock_with_frozen($time);
    }

    /**
     * Course with completion tracking and one activity with manual completion.
     *
     * @param array $record Fields of the course.
     * @return array Course and course module.
     */
    protected function create_course_with_activity(array $record = []): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1] + $record);
        $page = $generator->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        return [$course, get_coursemodule_from_instance('page', $page->id)];
    }

    /**
     * Custom profile field, locked unless stated otherwise.
     *
     * @param string $shortname Short name.
     * @param string $datatype Data type.
     * @param bool $locked Whether persons cannot change the field.
     * @return \stdClass
     */
    protected function create_profile_field(string $shortname, string $datatype = 'text', bool $locked = true): \stdClass {
        return $this->getDataGenerator()->create_custom_profile_field([
            'shortname' => $shortname,
            'name' => ucfirst($shortname),
            'datatype' => $datatype,
            'categoryid' => 1,
            'locked' => $locked ? 1 : 0,
        ]);
    }

    /**
     * Set a custom profile field of a person.
     *
     * @param int $userid Person.
     * @param string $shortname Short name.
     * @param string $value Value.
     * @return void
     */
    protected function set_profile(int $userid, string $shortname, string $value): void {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        profile_save_custom_fields($userid, [$shortname => $value]);
    }

    /**
     * Data of a rule with one condition department = value.
     *
     * @param int $courseid Course.
     * @param array $changes Changes of fields.
     * @param array|null $conditions Conditions, null for department = Laboratory.
     * @return \stdClass
     */
    protected function rule_data(int $courseid, array $changes = [], ?array $conditions = null): \stdClass {
        $data = (object) array_merge([
            'id' => 0,
            'name' => 'Hazardous substances',
            'idnumber' => '',
            'courseid' => $courseid,
            'enabled' => 1,
            'matchmode' => 'all',
            'duemode' => 'afterassign',
            'dueoffsetdays' => 30,
            'duedate' => 0,
            'recurmonths' => 0,
            'recurbase' => 'completion',
            'recurwindowdays' => 0,
            'reminderdays' => '14,7,1',
            'escalation1days' => 0,
            'escalation2days' => 0,
        ], $changes);
        $data->conditions = $conditions ?? [
            (object) ['groupno' => 1, 'source' => 'profile', 'field' => 'department', 'operator' => 'eq',
                'value' => 'Laboratory'],
        ];
        return $data;
    }

    /**
     * Save a rule.
     *
     * @param int $courseid Course.
     * @param array $changes Changes of fields.
     * @param array|null $conditions Conditions.
     * @return \stdClass
     */
    protected function create_rule(int $courseid, array $changes = [], ?array $conditions = null): \stdClass {
        global $USER;
        return rule::save($this->rule_data($courseid, $changes, $conditions), (int) $USER->id);
    }

    /**
     * Mark the course as completed by a person at a time.
     *
     * @param int $userid Person.
     * @param int $courseid Course.
     * @param int $time Time of the completion.
     * @return void
     */
    protected function complete_course(int $userid, int $courseid, int $time): void {
        global $CFG;
        require_once($CFG->dirroot . '/completion/completion_completion.php');
        $completion = new \completion_completion(['userid' => $userid, 'course' => $courseid]);
        $completion->mark_complete($time);
    }

    /**
     * Enable a feature key with approval in the control console (ADR-0007). The approval of the team view makes state
     * and deadline visible unless stated otherwise (US-E19-015 AK4).
     *
     * @param string $key Feature key.
     * @param string[]|null $scope Visible fields of the approval, null for the default of the key.
     * @return void
     */
    protected function enable_with_approval(string $key, ?array $scope = null): void {
        $context = \context_system::instance();
        $scope ??= $key === compat::FEATURE_TEAM ? compat::FIELDS : [];
        \local_ltqconsole\api\features::record_approval(
            $key,
            $context,
            'Works agreement 2026/4',
            'Works council',
            '',
            0,
            $scope
        );
        \local_ltqconsole\api\features::set_state($key, $context, true);
    }

    /**
     * Assert that other of every captured event of a class has only keys of its JSON schema and all required ones.
     *
     * @param \core\event\base[] $events Captured events.
     * @param string $class Event class.
     * @return void
     */
    protected function assert_other_matches_schema(array $events, string $class): void {
        $events = array_filter($events, fn($event) => $event instanceof $class);
        $this->assertNotEmpty($events, $class);
        $schema = $class::get_other_schema();
        foreach ($events as $event) {
            $keys = array_keys($event->other ?? []);
            $this->assertSame([], array_values(array_diff($keys, array_keys($schema['properties']))), "Undeclared in {$class}");
            $this->assertSame([], array_values(array_diff($schema['required'], $keys)), "Missing in {$class}");
        }
    }
}
