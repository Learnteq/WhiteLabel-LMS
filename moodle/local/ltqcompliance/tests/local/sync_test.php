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

namespace local_ltqcompliance\local;

use local_ltqcompliance\tests\compliance_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/compliance_testcase.php');

/**
 * Tests of the automatic assignment, withdrawal and enrolment, and of the hooks and observers that queue a
 * recalculation.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(sync::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
final class sync_test extends compliance_testcase {
    /**
     * Run the queued adhoc tasks of the plugin.
     *
     * @return void
     */
    private function run_queued(): void {
        ob_start();
        $this->runAdhocTasks(\local_ltqcompliance\task\sync_user::class);
        ob_end_clean();
    }

    /**
     * Matching persons are assigned with rule id and enrolled; a second run changes nothing (US-E11-001 AK1).
     */
    public function test_assign_enrol_and_idempotent(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $generator = $this->getDataGenerator();
        $lab1 = $generator->create_user(['department' => 'Laboratory']);
        $lab2 = $generator->create_user(['department' => 'Laboratory']);
        $other = $generator->create_user(['department' => 'Sales']);
        $rule = $this->create_rule((int) $course->id);

        $sink = $this->redirectEvents();
        $stats = sync::sync_all();
        $events = $sink->get_events();
        $sink->close();
        $this->assertSame(2, $stats['created']);
        $this->assertSame(2, $stats['enrolled']);
        $context = \context_course::instance($course->id);
        $this->assertTrue(is_enrolled($context, $lab1, '', true));
        $this->assertTrue(is_enrolled($context, $lab2, '', true));
        $this->assertFalse(is_enrolled($context, $other));
        $asg = $DB->get_record(assignment::TABLE, ['userid' => $lab1->id]);
        $this->assertSame((int) $rule->id, (int) $asg->ruleid);
        $this->assertSame(assignment::ASSIGNED, $asg->status);
        $this->assertSame(strtotime('2027-03-31 23:59:59 UTC'), (int) $asg->timedue);
        $created = array_filter($events, fn($e) => $e instanceof \local_ltqcompliance\event\assignment_created);
        $this->assertCount(2, $created);
        $this->assert_other_matches_schema($events, \local_ltqcompliance\event\assignment_created::class);
        $event = reset($created);
        $this->assertSame($rule->idnumber, $event->other['ruleidnumber']);
        $this->assertSame(1, $event->other['cycle']);

        $sink = $this->redirectEvents();
        $stats = sync::sync_all();
        $this->assertSame(['rules' => 1, 'created' => 0, 'reactivated' => 0, 'withdrawn' => 0, 'enrolled' => 0,
            'skipped' => 0], $stats);
        $this->assertCount(0, array_filter(
            $sink->get_events(),
            fn($e) => str_starts_with($e->eventname, '\\local_ltqcompliance\\')
        ));
        $sink->close();
        $this->assertSame(2, $DB->count_records(assignment::TABLE));
        $this->assertSame(2, $DB->count_records(assignment::HIST_TABLE));
    }

    /**
     * A person who no longer matches is withdrawn; enrolment and completion stay; matching again starts cycle 2
     * (US-E11-001 AK2).
     */
    public function test_withdraw_and_reactivate(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->create_rule((int) $course->id);
        sync::sync_all();

        $DB->set_field('user', 'department', 'Sales', ['id' => $user->id]);
        $this->set_time(self::START + DAYSECS);
        $sink = $this->redirectEvents();
        $stats = sync::sync_all();
        $withdrawn = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_ltqcompliance\event\assignment_withdrawn
        ));
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqcompliance\event\assignment_withdrawn::class);
        $sink->close();
        $this->assertCount(1, $withdrawn);
        $this->assertSame((int) $user->id, (int) $withdrawn[0]->relateduserid);
        $this->assertSame(1, $stats['withdrawn']);
        $asg = $DB->get_record(assignment::TABLE, ['userid' => $user->id]);
        $this->assertSame(assignment::WITHDRAWN, $asg->status);
        $this->assertSame(self::START + DAYSECS, (int) $asg->timewithdrawn);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user));

        $DB->set_field('user', 'department', 'Laboratory', ['id' => $user->id]);
        $stats = sync::sync_all();
        $this->assertSame(1, $stats['reactivated']);
        $latest = assignment::latest((int) $asg->ruleid, (int) $user->id);
        $this->assertSame(2, (int) $latest->cycle);
        $this->assertSame(assignment::ASSIGNED, $latest->status);
    }

    /**
     * Completed assignments are not withdrawn; disabled rules and the switched off feature assign nothing.
     */
    public function test_completed_kept_disabled_rule_and_flag_off(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_all();
        $this->complete_course((int) $user->id, (int) $course->id, self::START + 100);
        $DB->set_field('user', 'department', 'Sales', ['id' => $user->id]);
        sync::sync_all();
        $this->assertSame(assignment::COMPLETED, $DB->get_field(assignment::TABLE, 'status', ['userid' => $user->id]));

        [$course2] = $this->create_course_with_activity();
        $this->create_rule((int) $course2->id, ['enabled' => 0, 'name' => 'Disabled']);
        compat::override_for_testing(['local_ltqcompliance' => false]);
        $other = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->assertSame(0, sync::sync_all()['created']);
        compat::override_for_testing(null);
        sync::sync_all();
        $this->assertSame(1, $DB->count_records(assignment::TABLE, ['userid' => $other->id]));
        $this->assertSame((int) $rule->id, (int) $DB->get_field(assignment::TABLE, 'ruleid', ['userid' => $other->id]));
    }

    /**
     * A change of the profile queues a recalculation of the person; the adhoc task assigns before the next scheduled
     * run. Own enrolments of the recalculation queue nothing.
     */
    public function test_profile_change_queues_recalculation(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');
        [$course] = $this->create_course_with_activity();
        $this->create_rule((int) $course->id);
        $user = $this->getDataGenerator()->create_user(['department' => 'Sales']);
        $this->run_queued();
        $this->assertSame(0, $DB->count_records(assignment::TABLE));

        $change = (object) ['id' => $user->id, 'department' => 'Laboratory'];
        if (method_exists(\core\user::class, 'update_user')) {
            \core\user::update_user($change, false);
        } else {
            user_update_user($change, false);
        }
        $this->assertSame(1, $DB->count_records('task_adhoc', ['classname' => '\\local_ltqcompliance\\task\\sync_user']));
        $this->run_queued();
        $this->assertSame(1, $DB->count_records(assignment::TABLE, ['userid' => $user->id]));
        $this->assertSame(0, $DB->count_records('task_adhoc', ['classname' => '\\local_ltqcompliance\\task\\sync_user']));
    }

    /**
     * Cohort membership and roles in the system context queue a recalculation; the removal of the enrolment of an
     * open assignment queues one that enrols again while the rule applies.
     */
    public function test_cohort_role_and_unenrol(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $cohort = $this->getDataGenerator()->create_cohort();
        $this->create_rule((int) $course->id, [], [(object) ['groupno' => 1, 'source' => 'cohort', 'operator' => 'eq',
            'cohortid' => $cohort->id]]);
        $user = $this->getDataGenerator()->create_user();
        $this->run_queued();
        cohort_add_member($cohort->id, $user->id);
        $this->run_queued();
        $this->assertSame(1, $DB->count_records(assignment::TABLE, ['userid' => $user->id]));
        $context = \context_course::instance($course->id);
        $this->assertTrue(is_enrolled($context, $user, '', true));

        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        enrol_get_plugin('manual')->unenrol_user($instance, $user->id);
        $this->assertFalse(is_enrolled($context, $user));
        $this->run_queued();
        $this->assertTrue(is_enrolled($context, $user, '', true));

        cohort_remove_member($cohort->id, $user->id);
        $this->run_queued();
        $this->assertSame(assignment::WITHDRAWN, $DB->get_field(assignment::TABLE, 'status', ['userid' => $user->id]));

        $roleid = $this->getDataGenerator()->create_role();
        $this->create_rule((int) $course->id, ['name' => 'Role rule'], [(object) ['groupno' => 1, 'source' => 'role',
            'operator' => 'eq', 'roleid' => $roleid]]);
        $this->run_queued();
        role_assign($roleid, $user->id, \context_system::instance());
        $this->run_queued();
        $this->assertSame(2, $DB->count_records(assignment::TABLE, ['userid' => $user->id]));
    }

    /**
     * Without an enabled manual enrolment method the course is not changed; a missing one is created.
     */
    public function test_enrol_instance(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $DB->delete_records('enrol', ['courseid' => $course->id, 'enrol' => 'manual']);
        $instance = sync::enrol_instance((int) $course->id);
        $this->assertNotNull($instance);
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_DISABLED, ['id' => $instance->id]);
        $this->assertNull(sync::enrol_instance((int) $course->id));
    }
}
