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
 * Regression tests of the findings of the quality assurance of version 0.1.0: sources of the line manager and
 * fields of rules that persons cannot change, locks, retention, delivery, export, deadlines as whole days, course
 * changes, course deletion and recertification by the recalculation.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(team::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(fieldlock::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(sync::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(deadlines::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(assignment::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(retention::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(notifier::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(report::class)]
final class regression_test extends compliance_testcase {
    /**
     * Time of a local date and time in a time zone.
     *
     * @param string $datetime Local date and time.
     * @param string $timezone Time zone.
     * @return int
     */
    private static function local(string $datetime, string $timezone): int {
        return (new \DateTime($datetime, new \DateTimeZone($timezone)))->getTimestamp();
    }

    /**
     * Local date and time of a time in a time zone.
     *
     * @param int $time Time.
     * @param string $timezone Time zone.
     * @return string
     */
    private static function format(int $time, string $timezone): string {
        return (new \DateTime('@' . $time))->setTimezone(new \DateTimeZone($timezone))->format('Y-m-d H:i:s');
    }

    /**
     * A person who sets the own ID number to the one of a line manager takes over no team; the ID number counts only
     * when it is locked and unique, the e-mail address only when accounts must not share it, and the profile field
     * only when it is locked (QA-K0.1.0-001).
     */
    public function test_team_needs_sources_that_persons_cannot_change(): void {
        global $CFG, $DB;
        $this->create_profile_field('managerid');
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'managerid', 'local_ltqcompliance');
        set_config('managermatch', 'idnumber', 'local_ltqcompliance');
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user(['idnumber' => 'E100', 'email' => 'boss@example.com']);
        $employee = $generator->create_user();
        $attacker = $generator->create_user(['idnumber' => 'E200']);
        $this->set_profile((int) $employee->id, 'managerid', 'E100');

        $this->assertSame('profile', team::source());
        $this->assertSame([(int) $employee->id], team::members_of((int) $manager->id));
        $this->assertSame([(int) $manager->id], team::managers_of((int) $employee->id));

        // Unlocked ID number: nobody has a team.
        $this->lock_user_fields(['idnumber'], 'unlocked');
        $this->assertSame('', team::source());
        $this->assertSame([], team::members_of((int) $manager->id));
        $this->assertSame([], team::managers_of((int) $employee->id));
        $this->lock_user_fields(['idnumber']);

        // The same ID number on a second account names nobody for sure.
        $DB->set_field('user', 'idnumber', 'E100', ['id' => $attacker->id]);
        $this->assertSame([], team::members_of((int) $attacker->id));
        $this->assertSame([], team::members_of((int) $manager->id));
        $this->assertSame([], team::managers_of((int) $employee->id));
        $DB->set_field('user', 'idnumber', 'E200', ['id' => $attacker->id]);
        $this->assertSame([(int) $employee->id], team::members_of((int) $manager->id));

        // E-mail address only when accounts must not share it.
        set_config('managermatch', 'email', 'local_ltqcompliance');
        $this->set_profile((int) $employee->id, 'managerid', 'boss@example.com');
        $CFG->allowaccountssameemail = 1;
        $this->assertSame('', team::source());
        $CFG->allowaccountssameemail = 0;
        $this->assertSame([(int) $employee->id], team::members_of((int) $manager->id));

        // A profile field that the employee can change is never a source.
        $this->create_profile_field('openmanager', 'text', false);
        set_config('managerfield', 'openmanager', 'local_ltqcompliance');
        set_config('managermatch', 'username', 'local_ltqcompliance');
        $this->set_profile((int) $employee->id, 'openmanager', $attacker->username);
        $this->assertSame('', team::source());
        $this->assertSame([], team::managers_of((int) $employee->id));
        $this->assertSame([], team::members_of((int) $attacker->id));
    }

    /**
     * Rules refuse conditions and hire dates on fields that persons can change, unless the setting allows it
     * (QA-K0.1.0-002).
     */
    public function test_rules_refuse_fields_that_persons_can_change(): void {
        [$course] = $this->create_course_with_activity();
        $this->lock_user_fields(['department'], 'unlocked');
        $data = $this->rule_data((int) $course->id);
        $this->assertArrayHasKey('conditions', rule::validate($data));
        $this->assertNotNull(rule::validate_condition($data->conditions[0]));

        $this->create_profile_field('site', 'text', false);
        $this->create_profile_field('hired', 'datetime', false);
        $data = $this->rule_data((int) $course->id, ['duemode' => 'afterhire', 'hirefield' => 'hired'], [
            (object) ['groupno' => 1, 'source' => 'profile', 'field' => 'profile_field_site', 'operator' => 'eq',
                'value' => 'North'],
        ]);
        $errors = rule::validate($data);
        $this->assertArrayHasKey('conditions', $errors);
        $this->assertArrayHasKey('hirefield', $errors);

        set_config('allowunlockedfields', 1, 'local_ltqcompliance');
        $this->assertSame([], rule::validate($data));
        $this->assertSame([], rule::validate($this->rule_data((int) $course->id)));
    }

    /**
     * A withdrawal after a change of a field of an active person is marked with the cause profile; a suspended account
     * is withdrawn with the cause withdraw (QA-K0.1.0-002).
     */
    public function test_withdrawal_after_profile_change_is_marked(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $mover = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $leaver = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $DB->set_field('user', 'department', 'Sales', ['id' => $mover->id]);
        $DB->set_field('user', 'suspended', 1, ['id' => $leaver->id]);
        $this->assertSame(2, sync::sync_rule($rule)['withdrawn']);

        $cause = fn(\stdClass $user) => $DB->get_field_select(
            assignment::HIST_TABLE,
            'cause',
            'userid = :userid AND validto IS NULL',
            ['userid' => $user->id]
        );
        $this->assertSame('profile', $cause($mover));
        $this->assertSame('withdraw', $cause($leaver));
        [$total] = report::assignments(['status' => assignment::WITHDRAWN], null);
        $this->assertSame(2, $total);
    }

    /**
     * A locked rule is skipped and the recalculation of the person is queued again; creating an existing cycle
     * returns it instead of failing (QA-K0.1.0-003).
     */
    public function test_lock_and_idempotent_creation(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);

        compat::override_for_testing(['lock' => false]);
        $stats = sync::sync_rule($rule);
        $this->assertSame(1, $stats['skipped']);
        $this->assertSame(0, $DB->count_records(assignment::TABLE));
        $this->assertFalse(deadlines::start_next_cycle($rule, (object) ['ruleid' => $rule->id, 'userid' => $user->id,
            'cycle' => 1, 'courseid' => $course->id]));
        $task = new \local_ltqcompliance\task\sync_user();
        $task->set_custom_data(['userid' => (int) $user->id]);
        $task->execute();
        $queued = \core\task\manager::get_adhoc_tasks(\local_ltqcompliance\task\sync_user::class);
        $this->assertNotEmpty($queued);
        $this->assertGreaterThan(time(), (int) reset($queued)->get_next_run_time());
        compat::override_for_testing(null);

        sync::sync_rule($rule);
        $asg = assignment::latest((int) $rule->id, (int) $user->id);
        $again = assignment::create($rule, (int) $user->id, null);
        $this->assertSame((int) $asg->id, (int) $again->id);
        $this->assertSame(1, $DB->count_records(assignment::TABLE));
        $this->assertSame(1, $DB->count_records(assignment::HIST_TABLE, ['asgid' => $asg->id]));
    }

    /**
     * A completion without validity of a person to whom the rule no longer applies is deleted after the retention
     * period; it is kept while the rule applies again; completions of suspended accounts end also under a disabled
     * rule (QA-K0.1.0-004).
     */
    public function test_retention_of_completions_without_validity(): void {
        global $DB, $USER;
        [$course] = $this->create_course_with_activity();
        $leaver = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $returner = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        foreach ([$leaver, $returner] as $user) {
            $this->complete_course((int) $user->id, (int) $course->id, self::START + HOURSECS);
        }
        $DB->set_field('user', 'suspended', 1, ['id' => $leaver->id]);
        $DB->set_field('user', 'department', 'Sales', ['id' => $returner->id]);
        sync::sync_rule($rule);
        $leaverasg = assignment::latest((int) $rule->id, (int) $leaver->id);
        $this->assertSame(assignment::COMPLETED, $leaverasg->status);
        $this->assertSame(self::START, (int) $leaverasg->timewithdrawn);

        $DB->set_field('user', 'department', 'Laboratory', ['id' => $returner->id]);
        sync::sync_rule($rule);
        $this->assertSame(0, (int) assignment::latest((int) $rule->id, (int) $returner->id)->timewithdrawn);

        $this->set_time(self::START + retention::period() - DAYSECS);
        $this->assertSame(0, retention::purge());
        $this->set_time(self::START + retention::period() + DAYSECS);
        $this->assertSame(1, retention::purge());
        $this->assertFalse($DB->record_exists(assignment::TABLE, ['userid' => $leaver->id]));
        $this->assertFalse($DB->record_exists(assignment::HIST_TABLE, ['userid' => $leaver->id]));
        $this->assertTrue($DB->record_exists(assignment::TABLE, ['userid' => $returner->id]));

        // Disabled rule: the completion of a suspended account ends with the retention period after the completion.
        $this->set_time(self::START);
        $other = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        sync::sync_rule($rule);
        $this->complete_course((int) $other->id, (int) $course->id, self::START + HOURSECS);
        $disabled = (object) (['enabled' => 0, 'conditions' => $rule->conditions] + (array) rule::get((int) $rule->id));
        rule::save($disabled, (int) $USER->id);
        $DB->set_field('user', 'suspended', 1, ['id' => $other->id]);
        $this->set_time(self::START + retention::period() + DAYSECS);
        $this->assertSame(1, retention::purge());
        $this->assertFalse($DB->record_exists(assignment::TABLE, ['userid' => $other->id]));
    }

    /**
     * A reminder that the Messaging API does not accept is released and sent by a later run (QA-K0.1.0-011).
     */
    public function test_failed_delivery_releases_the_claim(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $sink = $this->redirectMessages();
        $now = self::START + 17 * DAYSECS;
        $DB->set_field('user', 'suspended', 1, ['id' => $user->id]);
        \core_user::reset_internal_users();
        $this->assertSame(0, notifier::send_reminders($now));
        $this->assertSame(0, $DB->count_records(assignment::NOTICE_TABLE));
        $DB->set_field('user', 'suspended', 0, ['id' => $user->id]);
        $this->assertSame(1, notifier::send_reminders($now + HOURSECS));
        $this->assertSame(1, $DB->count_records(assignment::NOTICE_TABLE));
        $this->assertCount(1, $sink->get_messages());
        $sink->close();
    }

    /**
     * Values of the export that start like a formula get a leading apostrophe (QA-K0.1.0-013).
     */
    public function test_csv_values_are_not_formulas(): void {
        foreach (['=1+1', '+cmd', '-2', '@SUM(A1)', "\tx", "\rx"] as $value) {
            $this->assertSame("'" . $value, report::csv_safe($value));
        }
        $this->assertSame('Laboratory', report::csv_safe('Laboratory'));
        $this->assertSame('', report::csv_safe(''));
        $this->assertSame("Lab = 1", report::csv_safe('Lab = 1'));
    }

    /**
     * Time zones with and without daylight saving time.
     *
     * @return array
     */
    public static function timezone_provider(): array {
        return [
            'UTC' => ['UTC'],
            'Europe/Berlin' => ['Europe/Berlin'],
            'Australia/Sydney' => ['Australia/Sydney'],
        ];
    }

    /**
     * Deadlines are whole days: 30 days after an assignment late on 1 March are due at the end of 31 March over the
     * change of the daylight saving time; open on the day of the deadline, overdue the day after; a fixed date is due
     * at the end of the chosen day; months end at the last day of a shorter month (QA-K0.1.0-006, QA-K0.1.0-015).
     *
     * @param string $timezone Time zone of the server and the persons.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('timezone_provider')]
    public function test_deadlines_are_whole_days(string $timezone): void {
        $this->setTimezone($timezone, $timezone);
        $this->set_time(self::local('2027-03-01 23:30:00', $timezone));
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $asg = assignment::latest((int) $rule->id, (int) $user->id);
        $this->assertSame('2027-03-31 23:59:59', self::format((int) $asg->timedue, $timezone));
        $this->assertSame(assignment::ASSIGNED, assignment::effective_status($asg, self::local('2027-03-31 12:00', $timezone)));
        $this->assertSame(assignment::OVERDUE, assignment::effective_status($asg, self::local('2027-04-01 00:00:30', $timezone)));

        $fixed = $this->create_rule((int) $course->id, ['name' => 'Fixed', 'duemode' => 'fixed',
            'duedate' => self::local('2027-04-04 00:00', $timezone)]);
        sync::sync_rule($fixed);
        $asg = assignment::latest((int) $fixed->id, (int) $user->id);
        $this->assertSame('2027-04-04 23:59:59', self::format((int) $asg->timedue, $timezone));

        $this->assertSame('2027-02-28', date('Y-m-d', assignment::add_months(self::local('2027-01-31 12:00', $timezone), 1)));
        $this->assertSame('2028-02-29', date('Y-m-d', assignment::add_months(self::local('2027-12-31 12:00', $timezone), 2)));
        $this->assertSame(
            '2028-10-04 12:00:00',
            self::format(assignment::add_months(self::local('2027-10-04 12:00', $timezone), 12), $timezone)
        );

        // Key date at the end of 31 December: an assignment due that day is not yet overdue.
        $this->set_time(self::local('2027-12-01 10:00', $timezone));
        $late = $this->create_rule((int) $course->id, ['name' => 'Year end', 'duemode' => 'fixed',
            'duedate' => self::local('2027-12-31 00:00', $timezone)]);
        sync::sync_rule($late);
        $states = report::states_asof(self::local('2027-12-31 23:59:59', $timezone));
        $this->assertFalse($states[(int) $late->id][(int) $user->id]['overdue']);
        $states = report::states_asof(self::local('2028-01-01 00:00:01', $timezone));
        $this->assertTrue($states[(int) $late->id][(int) $user->id]['overdue']);
    }

    /**
     * An extension to today lifts the state overdue; a day before today is refused (QA-K0.1.0-006).
     */
    public function test_extension_to_today(): void {
        global $USER;
        $this->setTimezone('Europe/Berlin', 'Europe/Berlin');
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $this->set_time(self::local('2027-04-05 10:00', 'Europe/Berlin'));
        deadlines::process();
        $asg = assignment::latest((int) $rule->id, (int) $user->id);
        $this->assertSame(assignment::OVERDUE, $asg->status);
        $asg = assignment::extend($asg, self::local('2027-04-05 00:00', 'Europe/Berlin'), 'Illness', (int) $USER->id);
        $this->assertSame(assignment::ASSIGNED, $asg->status);
        $this->assertSame('2027-04-05 23:59:59', self::format((int) $asg->timedue, 'Europe/Berlin'));
        $this->assertSame(assignment::ASSIGNED, assignment::effective_status($asg, compat::now()));
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error:pastdeadline', 'local_ltqcompliance'));
        assignment::extend($asg, self::local('2027-04-04 00:00', 'Europe/Berlin'), 'Illness', (int) $USER->id);
    }

    /**
     * The course of a rule with assignments cannot be changed; a rule without assignments can (QA-K0.1.0-007).
     */
    public function test_course_of_rule_with_assignments_is_fixed(): void {
        global $USER;
        [$course1] = $this->create_course_with_activity();
        [$course2] = $this->create_course_with_activity();
        $rule = $this->create_rule((int) $course1->id);
        $data = (object) (rule::export($rule) + ['conditions' => []]);
        $data->conditions = array_map(fn($cond) => (object) $cond, rule::export($rule)['conditions']);
        $data->courseid = (int) $course2->id;
        $this->assertSame([], rule::validate($data));

        $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        sync::sync_rule($rule);
        $errors = rule::validate($data);
        $this->assertSame(get_string('error:courseinuse', 'local_ltqcompliance'), $errors['courseid']);
        $this->expectException(\invalid_parameter_exception::class);
        rule::save($data, (int) $USER->id);
    }

    /**
     * Deleting the course disables its rules and withdraws open assignments; completed evidence stays and nobody is
     * assigned or escalated for the deleted course (QA-K0.1.0-008).
     */
    public function test_course_deletion_disables_rules(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $open = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $done = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id, ['escalation1days' => 1]);
        sync::sync_rule($rule);
        $this->complete_course((int) $done->id, (int) $course->id, self::START + HOURSECS);

        ob_start();
        delete_course($course, false);
        ob_end_clean();

        $this->assertSame(0, (int) $DB->get_field(rule::TABLE, 'enabled', ['id' => $rule->id]));
        $this->assertSame(assignment::WITHDRAWN, assignment::latest((int) $rule->id, (int) $open->id)->status);
        $this->assertSame(assignment::COMPLETED, assignment::latest((int) $rule->id, (int) $done->id)->status);
        $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->assertSame(0, sync::sync_all()['created']);
        $this->enable_with_approval(compat::FEATURE_ESCALATION);
        $this->set_time(self::START + 40 * DAYSECS);
        $this->assertSame(0, deadlines::process()['overdue']);
        $this->assertSame(0, notifier::send_escalations(compat::now()));

        // The recalculation skips a rule whose course is missing, also when it is switched on again.
        $DB->set_field(rule::TABLE, 'enabled', 1, ['id' => $rule->id]);
        $this->assertSame(0, sync::sync_rule(rule::get((int) $rule->id))['created']);
    }

    /**
     * A rule enabled again after the end of a validity starts a new cycle by the recalculation, resets the old
     * course completion and lets the person complete the course again (QA-K0.1.0-009).
     */
    public function test_recertification_by_recalculation(): void {
        global $DB, $USER;
        $this->set_time(strtotime('2027-01-10 12:00 UTC'));
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id, ['recurmonths' => 12]);
        sync::sync_rule($rule);
        $this->complete_course((int) $user->id, (int) $course->id, strtotime('2027-01-15 12:00 UTC'));
        $save = fn(int $enabled) => rule::save(
            (object) (['enabled' => $enabled, 'conditions' => $rule->conditions] + (array) rule::get((int) $rule->id)),
            (int) $USER->id
        );
        $save(0);

        $this->set_time(strtotime('2028-02-20 12:00 UTC'));
        deadlines::process();
        $this->assertSame(assignment::EXPIRED, assignment::latest((int) $rule->id, (int) $user->id)->status);
        $rule = $save(1);
        sync::sync_rule($rule);
        $second = assignment::latest((int) $rule->id, (int) $user->id);
        $this->assertSame(2, (int) $second->cycle);
        $this->assertSame(assignment::ASSIGNED, $second->status);
        $this->assertFalse($DB->record_exists_select(
            'course_completions',
            'userid = :userid AND course = :course AND timecompleted IS NOT NULL',
            ['userid' => $user->id, 'course' => $course->id]
        ));
        $this->complete_course((int) $user->id, (int) $course->id, strtotime('2028-02-25 12:00 UTC'));
        $this->assertSame(assignment::COMPLETED, assignment::latest((int) $rule->id, (int) $user->id)->status);
    }

    /**
     * The filter overdue finds an assignment whose deadline passed before the scheduled task marked it; the filter
     * assigned no longer finds it (QA-K0.1.0-017).
     */
    public function test_overdue_filter_without_task(): void {
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $this->set_time(self::START + 31 * DAYSECS);
        [$overdue, $records] = report::assignments(['status' => assignment::OVERDUE], null);
        $this->assertSame(1, $overdue);
        $this->assertSame((int) $user->id, (int) $records[0]->userid);
        [$assigned] = report::assignments(['status' => assignment::ASSIGNED], null);
        $this->assertSame(0, $assigned);
        [$asof] = report::assignments(['status' => assignment::OVERDUE], self::START + 31 * DAYSECS);
        $this->assertSame(1, $asof);
    }
}
