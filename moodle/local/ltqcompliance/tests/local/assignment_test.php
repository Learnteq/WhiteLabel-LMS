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
 * Tests of deadlines, states, completion, cycles, recertification and history.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(assignment::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(deadlines::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
final class assignment_test extends compliance_testcase {
    /**
     * Course, one person of the laboratory and a rule.
     *
     * @param array $changes Changes of the rule.
     * @return array Course, course module, person and rule.
     */
    private function setup_rule(array $changes = []): array {
        [$course, $cm] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id, $changes);
        return [$course, $cm, $user, $rule];
    }

    /**
     * Current assignment of a person.
     *
     * @param \stdClass $rule Rule.
     * @param \stdClass $user Person.
     * @return \stdClass
     */
    private function current(\stdClass $rule, \stdClass $user): \stdClass {
        return assignment::latest((int) $rule->id, (int) $user->id);
    }

    /**
     * 30 days after an assignment on 1 March is 31 March (US-E11-002 AK1); fixed date and hire date.
     */
    public function test_deadlines(): void {
        [$course, , $user, $rule] = $this->setup_rule();
        sync::sync_rule($rule);
        $this->assertSame('2027-03-31', date('Y-m-d', (int) $this->current($rule, $user)->timedue));

        $fixed = strtotime('2027-06-30 00:00 UTC');
        $rule2 = $this->create_rule((int) $course->id, ['name' => 'Fixed', 'duemode' => 'fixed', 'duedate' => $fixed]);
        sync::sync_rule($rule2);
        // The fixed date is the end of the chosen day (QA-K0.1.0-006).
        $this->assertSame(strtotime('2027-06-30 23:59:59 UTC'), (int) $this->current($rule2, $user)->timedue);

        $this->create_profile_field('hiredate', 'datetime');
        $hire = strtotime('2027-02-01 00:00 UTC');
        $this->set_profile((int) $user->id, 'hiredate', (string) $hire);
        $nohire = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule3 = $this->create_rule((int) $course->id, ['name' => 'Hire', 'duemode' => 'afterhire', 'hirefield' => 'hiredate',
            'dueoffsetdays' => 14]);
        sync::sync_rule($rule3);
        $this->assertSame(strtotime('2027-02-15 23:59:59 UTC'), (int) $this->current($rule3, $user)->timedue);
        $this->assertSame(strtotime('2027-03-15 23:59:59 UTC'), (int) $this->current($rule3, $nohire)->timedue);
    }

    /**
     * Overdue by the scheduled task, shown as overdue before it (US-E11-002 AK2), history with validity.
     */
    public function test_overdue_by_task(): void {
        global $DB;
        [, , $user, $rule] = $this->setup_rule();
        sync::sync_rule($rule);
        $asg = $this->current($rule, $user);
        $after = self::START + 31 * DAYSECS;
        $this->assertSame(assignment::OVERDUE, assignment::effective_status($asg, $after));
        $this->set_time($after);
        $sink = $this->redirectEvents();
        $stats = deadlines::process();
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_ltqcompliance\event\assignment_overdue
        ));
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqcompliance\event\assignment_overdue::class);
        $sink->close();
        $this->assertSame(1, $stats['overdue']);
        $this->assertCount(1, $events);
        $this->assertSame((int) $user->id, (int) $events[0]->relateduserid);
        $this->assertSame(assignment::OVERDUE, $this->current($rule, $user)->status);
        $history = array_values($DB->get_records(assignment::HIST_TABLE, ['asgid' => $asg->id], 'id'));
        $this->assertCount(2, $history);
        $this->assertSame($after, (int) $history[0]->validto);
        $this->assertNull($history[1]->validto);
        $this->assertSame('cron', $history[1]->cause);
        $this->assertSame(0, deadlines::process()['overdue']);
    }

    /**
     * An individual extension applies only to the person and records editor, time and reason (US-E11-002 AK3).
     */
    public function test_extension(): void {
        global $DB, $USER;
        [$course, , $user, $rule] = $this->setup_rule();
        $other = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        sync::sync_rule($rule);
        $this->set_time(self::START + 40 * DAYSECS);
        deadlines::process();
        $asg = $this->current($rule, $user);
        $newdue = self::START + 60 * DAYSECS;
        $asg = assignment::extend($asg, $newdue, 'Long illness', (int) $USER->id);
        $this->assertSame(assignment::ASSIGNED, $asg->status);
        $this->assertSame(assignment::end_of_day($newdue), (int) $asg->timedue);
        $this->assertSame(assignment::OVERDUE, $this->current($rule, $other)->status);
        $hist = $DB->get_record_select(assignment::HIST_TABLE, 'asgid = :asgid AND validto IS NULL', ['asgid' => $asg->id]);
        $this->assertSame('manual', $hist->cause);
        $this->assertSame('Long illness', $hist->note);
        $this->assertSame((int) $USER->id, (int) $hist->usermodified);
        $this->assertSame(self::START + 40 * DAYSECS, (int) $hist->validfrom);
        $this->expectException(\invalid_parameter_exception::class);
        assignment::extend($asg, $newdue, ' ', (int) $USER->id);
    }

    /**
     * The first completed activity starts the assignment (hook after_cm_completion_updated); the course completion
     * completes it (event course_completed) with the certificate as evidence when present.
     */
    public function test_progress_and_completion(): void {
        [$course, $cm, $user, $rule] = $this->setup_rule();
        sync::sync_rule($rule);
        $this->setUser($user);
        $completion = new \completion_info($course);
        $completion->update_state($cm, COMPLETION_COMPLETE, (int) $user->id);
        $this->setAdminUser();
        $this->assertSame(assignment::INPROGRESS, $this->current($rule, $user)->status);

        // Redirected events do not reach observers, so the course completion is passed on by hand.
        $sink = $this->redirectEvents();
        $this->complete_course((int) $user->id, (int) $course->id, self::START + 5 * DAYSECS);
        $coursecompleted = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \core\event\course_completed
        ));
        $sink->clear();
        $this->assertCount(1, $coursecompleted);
        observer::course_completed($coursecompleted[0]);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_ltqcompliance\event\assignment_completed
        ));
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqcompliance\event\assignment_completed::class);
        $sink->close();
        $asg = $this->current($rule, $user);
        $this->assertSame(assignment::COMPLETED, $asg->status);
        $this->assertSame(self::START + 5 * DAYSECS, (int) $asg->timecompleted);
        $this->assertSame('course', $asg->completionsource);
        $this->assertSame(0, (int) $asg->timeexpires);
        $this->assertCount(1, $events);
        $this->assertSame(\core\event\base::LEVEL_PARTICIPATING, $events[0]->edulevel);
    }

    /**
     * Course completion reported only in the table (for example after a restore) is taken over by the task; a
     * person who completed the course before the assignment is completed at once.
     */
    public function test_completion_catch_up_and_existing(): void {
        global $DB;
        [$course, , $user, $rule] = $this->setup_rule();
        $early = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->getDataGenerator()->enrol_user($early->id, $course->id);
        $this->complete_course((int) $early->id, (int) $course->id, self::START - DAYSECS);
        sync::sync_rule($rule);
        $this->assertSame(assignment::COMPLETED, $this->current($rule, $early)->status);

        $DB->insert_record('course_completions', (object) ['userid' => $user->id, 'course' => $course->id,
            'timeenrolled' => 0, 'timestarted' => 0, 'timecompleted' => self::START + 10, 'reaggregate' => 0]);
        $this->assertSame(1, deadlines::process()['completed']);
        $this->assertSame(assignment::COMPLETED, $this->current($rule, $user)->status);
    }

    /**
     * Cycle of 12 months from the completion on 15 January 2027: on 15 January 2028 the assignment expires, the
     * next cycle is due again with a new deadline, the course progress is reset and the previous completion stays
     * (US-E11-003 AK1 and AK2).
     */
    public function test_cycle_and_recertification(): void {
        global $DB;
        $this->set_time(strtotime('2027-01-10 12:00 UTC'));
        [$course, , $user, $rule] = $this->setup_rule(['recurmonths' => 12]);
        sync::sync_rule($rule);
        $completed = strtotime('2027-01-15 12:00 UTC');
        $this->complete_course((int) $user->id, (int) $course->id, $completed);
        $first = $this->current($rule, $user);
        $this->assertSame('2028-01-15', date('Y-m-d', (int) $first->timeexpires));

        $this->set_time(strtotime('2028-01-15 12:00 UTC'));
        $sink = $this->redirectEvents();
        $stats = deadlines::process();
        $names = array_map(fn($e) => $e->eventname, $sink->get_events());
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqcompliance\event\assignment_expired::class);
        $sink->close();
        $this->assertSame(1, $stats['expired']);
        $this->assertContains('\\local_ltqcompliance\\event\\assignment_expired', $names);
        $old = $DB->get_record(assignment::TABLE, ['id' => $first->id]);
        $this->assertSame(assignment::EXPIRED, $old->status);
        $this->assertSame($completed, (int) $old->timecompleted);
        $second = $this->current($rule, $user);
        $this->assertSame(2, (int) $second->cycle);
        $this->assertSame(assignment::ASSIGNED, $second->status);
        $this->assertSame(strtotime('2028-02-14 23:59:59 UTC'), (int) $second->timedue);
        $this->assertSame('Due again', assignment::status_label($second->status, (int) $second->cycle));
        $this->assertFalse($DB->record_exists_select(
            'course_completions',
            'userid = :userid AND course = :course AND timecompleted IS NOT NULL',
            ['userid' => $user->id, 'course' => $course->id]
        ));

        $again = strtotime('2028-01-20 12:00 UTC');
        $this->complete_course((int) $user->id, (int) $course->id, $again);
        $second = $this->current($rule, $user);
        $this->assertSame(assignment::COMPLETED, $second->status);
        $this->assertSame('2029-01-20', date('Y-m-d', (int) $second->timeexpires));
    }

    /**
     * Renewal window of 60 days: the next cycle starts 60 days before the end, is due at the end, and an early
     * completion extends the validity from the regular end (US-E11-003 AK3).
     */
    public function test_renewal_window(): void {
        $this->set_time(strtotime('2027-01-10 12:00 UTC'));
        [$course, , $user, $rule] = $this->setup_rule(['recurmonths' => 12, 'recurwindowdays' => 60]);
        sync::sync_rule($rule);
        $this->complete_course((int) $user->id, (int) $course->id, strtotime('2027-01-15 12:00 UTC'));
        $first = $this->current($rule, $user);

        $this->set_time(strtotime('2027-10-01 12:00 UTC'));
        $this->assertSame(0, deadlines::process()['renewed']);
        $this->set_time(strtotime('2027-11-20 12:00 UTC'));
        $this->assertSame(1, deadlines::process()['renewed']);
        $second = $this->current($rule, $user);
        $this->assertSame(2, (int) $second->cycle);
        $this->assertSame(assignment::end_of_day((int) $first->timeexpires), (int) $second->timedue);
        $this->assertSame(assignment::COMPLETED, assignment::get((int) $first->id)->status);

        $this->complete_course((int) $user->id, (int) $course->id, strtotime('2027-12-01 12:00 UTC'));
        $second = $this->current($rule, $user);
        $this->assertSame(assignment::COMPLETED, $second->status);
        $this->assertSame('2029-01-15', date('Y-m-d', (int) $second->timeexpires));

        $this->set_time(strtotime('2028-01-16 12:00 UTC'));
        $stats = deadlines::process();
        $this->assertSame(1, $stats['expired']);
        $this->assertSame(2, (int) $this->current($rule, $user)->cycle);
    }

    /**
     * The validity counts from the deadline when the rule says so; an old completion of a rule with cycle counts only
     * while it is valid.
     */
    public function test_expiry_base_and_old_completion(): void {
        $rule = (object) ['recurmonths' => 12, 'recurbase' => 'duedate', 'dueoffsetdays' => 30, 'duemode' => 'afterassign'];
        $asg = (object) ['timedue' => strtotime('2027-03-31 00:00 UTC'), 'timeexpires' => 0, 'timecompleted' => 0];
        $this->assertSame('2028-03-31', date('Y-m-d', assignment::compute_expiry(
            $rule,
            $asg,
            strtotime('2027-03-10 00:00 UTC'),
            null
        )));
        $rule->recurbase = 'completion';
        $this->assertFalse(assignment::completion_counts($rule, $asg, self::START - 400 * DAYSECS, null, self::START));
        $this->assertTrue(assignment::completion_counts($rule, $asg, self::START - 100 * DAYSECS, null, self::START));
        $previous = (object) ['timecompleted' => self::START - 10, 'timeexpires' => self::START + 10];
        $this->assertFalse(assignment::completion_counts($rule, $asg, self::START - 20, $previous, self::START));
    }

    /**
     * The interface for certificates returns the validity of the latest completion (prepared for US-E11-007).
     */
    public function test_validity_interface(): void {
        [$course, , $user, $rule] = $this->setup_rule(['recurmonths' => 24]);
        $this->assertNull(\local_ltqcompliance\api::get_validity((int) $user->id, (int) $course->id));
        sync::sync_rule($rule);
        $this->complete_course((int) $user->id, (int) $course->id, self::START + 10);
        $validity = \local_ltqcompliance\api::get_validity((int) $user->id, (int) $course->id);
        $this->assertTrue($validity['valid']);
        $this->assertSame(assignment::add_months(self::START + 10, 24), $validity['validuntil']);
        $this->assertSame('', $validity['evidencecomponent']);
    }
}
