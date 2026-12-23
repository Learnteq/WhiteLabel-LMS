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
 * Tests of reminders, escalations and team reminders over the Messaging API.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(notifier::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(team::class)]
final class notifier_test extends compliance_testcase {
    /**
     * Course, rule and a learner of the laboratory with a line manager in the profile field manager.
     *
     * @param array $changes Changes of the rule.
     * @return array Course, rule, learner and line manager.
     */
    private function setup_team(array $changes = []): array {
        [$course] = $this->create_course_with_activity();
        $this->create_profile_field('manager', 'text');
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'manager', 'local_ltqcompliance');
        set_config('managermatch', 'username', 'local_ltqcompliance');
        $manager = $this->getDataGenerator()->create_user(['username' => 'boss', 'department' => 'Management']);
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory', 'lang' => 'en']);
        $this->set_profile((int) $user->id, 'manager', 'boss');
        $rule = $this->create_rule((int) $course->id, $changes);
        sync::sync_rule($rule);
        return [$course, $rule, $user, $manager];
    }

    /**
     * Reminders 14, 7 and 1 days before the deadline, each exactly once, none after the completion (US-E11-004).
     */
    public function test_reminders_once_each(): void {
        [$course, $rule, $user] = $this->setup_team();
        $sink = $this->redirectMessages();
        // The deadline is the end of 31 March 2027; the reminders follow on 17, 24 and 30 March.
        $due = strtotime('2027-03-31 23:59:59 UTC');
        $this->set_time($due - 15 * DAYSECS);
        $this->assertSame(0, notifier::send_reminders(compat::now()));
        $eventsink = $this->redirectEvents();
        foreach ([14, 7, 1] as $days) {
            $now = $due - ($days + 1) * DAYSECS + HOURSECS;
            $this->assertSame(0, notifier::send_reminders($now - 2 * HOURSECS), "Day before {$days}");
            $this->assertSame(1, notifier::send_reminders($now), "Offset {$days}");
            $this->assertSame(0, notifier::send_reminders($now + HOURSECS), "Repeat {$days}");
        }
        $reminded = array_values(array_filter(
            $eventsink->get_events(),
            fn($e) => $e instanceof \local_ltqcompliance\event\reminder_sent
        ));
        $this->assert_other_matches_schema($eventsink->get_events(), \local_ltqcompliance\event\reminder_sent::class);
        $eventsink->close();
        $this->assertSame([14, 7, 1], array_map(fn($e) => (int) $e->other['offsetdays'], $reminded));
        $messages = $sink->get_messages();
        $this->assertCount(3, $messages);
        $this->assertSame((int) $user->id, (int) $messages[0]->useridto);
        $this->assertSame('reminder', $messages[0]->eventtype);
        $this->assertSame('local_ltqcompliance', $messages[0]->component);
        $this->assertStringContainsString($course->fullname, $messages[0]->subject);
        $this->assertStringContainsString('31 March 2027', $messages[0]->subject);
        $this->assertSame(3, $GLOBALS['DB']->count_records(assignment::NOTICE_TABLE, ['kind' => notifier::KIND_REMINDER]));

        $other = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        sync::sync_rule($rule);
        $this->complete_course((int) $other->id, (int) $course->id, $due - 20 * DAYSECS);
        $sink->clear();
        $this->assertSame(0, notifier::send_reminders(self::START + 16 * DAYSECS + HOURSECS));
        $this->assertCount(0, $sink->get_messages());
        $sink->close();
    }

    /**
     * A late assignment gets only the nearest reminder, not all at once; a disabled main feature sends nothing.
     */
    public function test_late_assignment_and_flag(): void {
        [, , $user] = $this->setup_team(['dueoffsetdays' => 5]);
        $sink = $this->redirectMessages();
        $this->assertSame(1, notifier::send_reminders(self::START + HOURSECS));
        $notice = $GLOBALS['DB']->get_record(assignment::NOTICE_TABLE, ['recipientid' => $user->id]);
        $this->assertSame(7, (int) $notice->offsetdays);
        compat::override_for_testing([compat::FEATURE => false]);
        $this->assertSame(0, notifier::send_reminders(self::START + 4 * DAYSECS + HOURSECS));
        compat::override_for_testing([]);
        $this->assertSame(1, notifier::send_reminders(self::START + 4 * DAYSECS + HOURSECS));
        $this->assertCount(2, $sink->get_messages());
        $sink->close();
    }

    /**
     * Without the approved feature key no escalation is sent; with it the line manager gets one collected message
     * for two learners on level 1, the role on level 2, each once (US-E11-005 AK1, AK2 and AK4).
     */
    public function test_escalation_needs_approval_and_collects(): void {
        global $DB;
        [$course, $rule, $user, $manager] = $this->setup_team(['escalation1days' => 3, 'escalation2days' => 10]);
        $second = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->set_profile((int) $second->id, 'manager', 'boss');
        sync::sync_rule($rule);
        $hr = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'hrcompliance']);
        role_assign($roleid, $hr->id, \context_system::instance()->id);
        set_config('escalationroleid', $roleid, 'local_ltqcompliance');
        $sink = $this->redirectMessages();
        $after = self::START + 34 * DAYSECS;

        try {
            \local_ltqconsole\api\features::set_state(compat::FEATURE_ESCALATION, \context_system::instance(), true);
            $this->fail('The console must refuse the feature without approval');
        } catch (\moodle_exception $e) {
            $this->assertFalse(compat::escalation_enabled());
        }
        $this->assertSame(0, notifier::send_escalations($after));

        $this->enable_with_approval(compat::FEATURE_ESCALATION);
        $this->assertTrue(compat::escalation_enabled());
        $events = $this->redirectEvents();
        $this->assertSame(1, notifier::send_escalations($after));
        $this->assertSame(0, notifier::send_escalations($after + HOURSECS));
        $escalations = array_filter(
            $events->get_events(),
            fn($e) => $e instanceof \local_ltqcompliance\event\escalation_sent
        );
        $this->assert_other_matches_schema($events->get_events(), \local_ltqcompliance\event\escalation_sent::class);
        $events->close();
        $this->assertCount(2, $escalations);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame((int) $manager->id, (int) $messages[0]->useridto);
        $this->assertSame('escalation', $messages[0]->eventtype);
        // Data minimisation: the number and a link, no names (QA-K0.1.0-012).
        $this->assertStringContainsString('2 mandatory training(s)', $messages[0]->fullmessage);
        $this->assertStringContainsString('/local/ltqcompliance/team.php', $messages[0]->fullmessage);
        $this->assertStringNotContainsString(fullname($user), $messages[0]->fullmessage);
        $this->assertStringNotContainsString(fullname($second), $messages[0]->fullmessage);
        $this->assertStringNotContainsString(fullname($user), $messages[0]->fullmessagehtml);

        $sink->clear();
        $this->assertSame(1, notifier::send_escalations(self::START + 41 * DAYSECS));
        $this->assertSame((int) $hr->id, (int) $sink->get_messages()[0]->useridto);
        $this->assertSame(0, $DB->count_records(assignment::NOTICE_TABLE, ['recipientid' => 0]));
        $sink->close();
    }

    /**
     * Without a line manager the escalation is marked as without recipient and goes to the fallback role
     * (US-E11-005 AK3).
     */
    public function test_escalation_without_manager(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id, ['escalation1days' => 1]);
        sync::sync_rule($rule);
        $this->enable_with_approval(compat::FEATURE_ESCALATION);
        $sink = $this->redirectMessages();
        $this->assertSame(0, notifier::send_escalations(self::START + 32 * DAYSECS));
        $this->assertTrue($DB->record_exists(assignment::NOTICE_TABLE, ['recipientid' => 0,
            'kind' => notifier::KIND_ESCALATION1]));

        $admin = get_admin();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($roleid, $admin->id, \context_system::instance()->id);
        set_config('escalationfallbackroleid', $roleid, 'local_ltqcompliance');
        $this->assertSame(1, notifier::send_escalations(self::START + 33 * DAYSECS));
        $this->assertSame((int) $admin->id, (int) $sink->get_messages()[0]->useridto);
        $sink->close();
        [$total, $records] = report::assignments(['norecipient' => 1], null);
        $this->assertSame(1, $total);
        $this->assertSame((int) $user->id, (int) $records[0]->userid);
    }

    /**
     * The line manager reminds the overdue members of the team, once per day; a person outside the team is refused
     * and the attempt is logged (US-E11-006 AK2, AK4 and AK5).
     */
    public function test_team_reminder(): void {
        [, , $user, $manager] = $this->setup_team();
        $stranger = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->assertSame([(int) $user->id], team::members_of((int) $manager->id));
        $this->assertSame([(int) $manager->id], team::managers_of((int) $user->id));
        $this->assertTrue(team::is_member((int) $manager->id, (int) $user->id));
        $this->assertFalse(team::is_member((int) $manager->id, (int) $stranger->id));
        $sink = $this->redirectMessages();
        $eventsink = $this->redirectEvents();
        $now = self::START + 20 * DAYSECS;
        $this->assertSame(1, notifier::remind_team((int) $manager->id, null, $now));
        $this->assertSame(0, notifier::remind_team((int) $manager->id, (int) $user->id, $now + HOURSECS));
        $this->assertSame(1, notifier::remind_team((int) $manager->id, (int) $user->id, $now + DAYSECS));
        $this->assertSame('reminder', $sink->get_messages()[0]->eventtype);
        $sink->close();
        $reminded = array_filter(
            $eventsink->get_events(),
            fn($e) => $e instanceof \local_ltqcompliance\event\team_reminder_sent
        );
        $this->assert_other_matches_schema($eventsink->get_events(), \local_ltqcompliance\event\team_reminder_sent::class);
        $eventsink->close();
        $this->assertCount(2, $reminded);

        $events = $this->redirectEvents();
        try {
            notifier::remind_team((int) $manager->id, (int) $stranger->id, $now);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:notinteam', $e->errorcode);
        }
        $denied = array_values(array_filter(
            $events->get_events(),
            fn($e) => $e instanceof \local_ltqcompliance\event\team_access_denied
        ));
        $this->assert_other_matches_schema($events->get_events(), \local_ltqcompliance\event\team_access_denied::class);
        $events->close();
        $this->assertCount(1, $denied);
        $this->assertSame((int) $stranger->id, (int) $denied[0]->relateduserid);
    }

    /**
     * Line managers by role in the user context and the bounds of the minimum group size.
     */
    public function test_team_by_role(): void {
        $manager = $this->getDataGenerator()->create_user();
        $member = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'linemanager']);
        role_assign($roleid, $manager->id, \context_user::instance($member->id)->id);
        set_config('managersource', 'role', 'local_ltqcompliance');
        set_config('managerroleid', $roleid, 'local_ltqcompliance');
        $this->assertSame([(int) $member->id], team::members_of((int) $manager->id));
        $this->assertSame([(int) $manager->id], team::managers_of((int) $member->id));
        $this->assertSame(5, team::min_group_size());
        set_config('mingroupsize', 7, 'local_ltqcompliance');
        $this->assertSame(7, team::min_group_size());
        set_config('mingroupsize', 1, 'local_ltqcompliance');
        $this->assertSame(5, team::min_group_size());
        set_config('mingroupsize', 50, 'local_ltqcompliance');
        $this->assertSame(5, team::min_group_size());
    }
}
