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

use core_external\external_api;
use local_ltqcompliance\api;
use local_ltqcompliance\external\remind_team;
use local_ltqcompliance\tests\compliance_testcase;
use local_ltqcompliance\tests\relations_fixture;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/compliance_testcase.php');
require_once(__DIR__ . '/../fixtures/relations_fixture.php');

/**
 * Tests of local_ltqcompliance 0.1.1 (OP-7.Z02, OP-7.Z12): team assignments for local_ltqteamview, delegation of the
 * line managers, the fields of the approval in the team matrix, the entry "Team compliance" next to the team view and
 * the profile branch with deleted line managers and self registration.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(api::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(team::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(report::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class team_test extends compliance_testcase {
    /**
     * Reset the stand-in of local_ltqteamview.
     */
    protected function tearDown(): void {
        relations_fixture::$teams = [];
        relations_fixture::$hidden = [];
        parent::tearDown();
    }

    /**
     * Line manager with members from the profile field (user name), source profile.
     *
     * @param int $size Number of members.
     * @return array Line manager and members.
     */
    private function create_profile_team(int $size): array {
        $this->create_profile_field('manager', 'text');
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'manager', 'local_ltqcompliance');
        set_config('managermatch', 'username', 'local_ltqcompliance');
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user(['username' => 'boss']);
        $members = [];
        for ($i = 1; $i <= $size; $i++) {
            $members[$i] = $generator->create_user(['department' => 'Laboratory', 'firstname' => 'Member',
                'lastname' => (string) $i]);
            $this->set_profile((int) $members[$i]->id, 'manager', 'boss');
        }
        return [$manager, $members];
    }

    /**
     * get_team_assignments() reports the current cycle per rule with the state as shown and the deadline; withdrawn
     * assignments, persons without assignments and a switched off plugin give nothing.
     */
    public function test_get_team_assignments(): void {
        [$course] = $this->create_course_with_activity();
        [$other] = $this->create_course_with_activity();
        [, $members] = $this->create_profile_team(3);
        $outsider = $this->getDataGenerator()->create_user(['department' => 'Sales']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $fixed = $this->create_rule((int) $other->id, ['name' => 'Fire safety', 'duemode' => 'fixed',
            'duedate' => self::START + 100 * DAYSECS]);
        sync::sync_rule($fixed);
        $this->complete_course((int) $members[1]->id, (int) $course->id, self::START + DAYSECS);
        $asg = assignment::latest((int) $fixed->id, (int) $members[3]->id);
        assignment::withdraw($asg, $fixed);
        $due = (int) assignment::latest((int) $rule->id, (int) $members[2]->id)->timedue;
        $this->assertGreaterThan(self::START, $due);

        $ids = [(int) $members[1]->id, (int) $members[2]->id, (int) $members[3]->id, (int) $outsider->id];
        $now = $due + 1;
        $rows = api::get_team_assignments(array_merge($ids, [0, (int) $members[1]->id]), $now);
        $states = [];
        foreach ($rows as $row) {
            // Only the fields the team view needs (QA-K0.1.1-004).
            $this->assertSame(['userid', 'courseid', 'ruleid', 'status', 'timedue'], array_keys($row));
            $states[$row['userid'] . '/' . $row['courseid']] = [$row['status'], $row['timedue'] > 0];
        }
        $this->assertSame([
            $members[1]->id . '/' . $course->id => [assignment::COMPLETED, true],
            $members[1]->id . '/' . $other->id => [assignment::ASSIGNED, true],
            $members[2]->id . '/' . $course->id => [assignment::OVERDUE, true],
            $members[2]->id . '/' . $other->id => [assignment::ASSIGNED, true],
            $members[3]->id . '/' . $course->id => [assignment::OVERDUE, true],
        ], $states);
        $this->assertSame([], api::get_team_assignments([], $now));
        $this->assertSame([], api::get_team_assignments([(int) $outsider->id], $now));

        compat::override_for_testing([compat::FEATURE => false]);
        $this->assertSame([], api::get_team_assignments($ids, $now));
    }

    /**
     * Expired evidence without a new cycle is reported as overdue with the end of validity as deadline, before and
     * after the scheduled task marked it expired (QA-K0.1.1-005); a new cycle replaces the old one.
     */
    public function test_get_team_assignments_expired_and_cycles(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        [, $members] = $this->create_profile_team(1);
        $rule = $this->create_rule((int) $course->id, ['recurmonths' => 12]);
        sync::sync_rule($rule);
        $this->complete_course((int) $members[1]->id, (int) $course->id, self::START + DAYSECS);
        $asg = assignment::latest((int) $rule->id, (int) $members[1]->id);
        $this->assertSame(assignment::COMPLETED, $asg->status);
        $expires = (int) $asg->timeexpires;
        $this->assertGreaterThan(0, $expires);
        $userid = (int) $members[1]->id;
        $rows = api::get_team_assignments([$userid], self::START + 2 * DAYSECS);
        $this->assertCount(1, $rows);
        $this->assertSame(assignment::COMPLETED, $rows[0]['status']);

        // End of validity passed, the scheduled task has not run yet.
        $rows = api::get_team_assignments([$userid], $expires);
        $this->assertCount(1, $rows);
        $this->assertSame([assignment::OVERDUE, $expires], [$rows[0]['status'], $rows[0]['timedue']]);

        // Marked expired (for example under a deactivated rule without a new cycle).
        $DB->set_field(assignment::TABLE, 'status', assignment::EXPIRED, ['id' => $asg->id]);
        $rows = api::get_team_assignments([$userid], $expires + DAYSECS);
        $this->assertSame([assignment::OVERDUE, $expires], [$rows[0]['status'], $rows[0]['timedue']]);

        $DB->insert_record(assignment::TABLE, (object) ['ruleid' => $rule->id, 'userid' => $userid,
            'courseid' => $course->id, 'cycle' => 2, 'status' => assignment::ASSIGNED,
            'timeassigned' => self::START + 2 * DAYSECS, 'timedue' => $expires + 30 * DAYSECS,
            'timemodified' => self::START]);
        $rows = api::get_team_assignments([$userid], $expires + DAYSECS);
        $this->assertCount(1, $rows);
        $this->assertSame([assignment::ASSIGNED, $expires + 30 * DAYSECS], [$rows[0]['status'], $rows[0]['timedue']]);
    }

    /**
     * With local_ltqteamview as safe source the team follows its role assignments and the own settings are ignored;
     * without it the own source applies again.
     */
    public function test_delegation_to_teamview(): void {
        [$manager, $members] = $this->create_profile_team(2);
        $other = $this->getDataGenerator()->create_user();
        $this->assertSame('profile', team::source());
        $this->assertSame([(int) $manager->id], team::managers_of((int) $members[1]->id));

        relations_fixture::$teams = [(int) $other->id => [(int) $members[2]->id]];
        compat::override_for_testing(['teamviewrelations' => relations_fixture::class]);
        $this->assertSame('teamview', team::source());
        $this->assertSame([], team::members_of((int) $manager->id));
        $this->assertSame([(int) $members[2]->id], team::members_of((int) $other->id));
        $this->assertSame([(int) $other->id], team::managers_of((int) $members[2]->id));
        $this->assertTrue(team::is_member((int) $other->id, (int) $members[2]->id));
        $this->assertFalse(team::is_member((int) $manager->id, (int) $members[1]->id));

        // A member hidden from the manager in the team view (viewmember prohibited) is hidden here too (QA-K0.1.1-001).
        relations_fixture::$hidden = [(int) $other->id => [(int) $members[2]->id]];
        $this->assertSame([], team::members_of((int) $other->id));
        $this->assertSame([], team::managers_of((int) $members[2]->id));
        $this->assertFalse(team::is_member((int) $other->id, (int) $members[2]->id));
        relations_fixture::$hidden = [];

        compat::override_for_testing(['teamviewrelations' => null]);
        $this->assertSame('profile', team::source());
        $this->assertSame([(int) $members[1]->id, (int) $members[2]->id], self::sorted(team::members_of((int) $manager->id)));
    }

    /**
     * Integration with the installed local_ltqteamview: delegation only with its key relations, a safe source (role
     * with a locked field, or the role alone without a field) and at least one assignment of the role; a person
     * hidden by viewmember is hidden in team, matrix and reminder (QA-K0.1.1-001, -002, -003). Skipped where
     * local_ltqteamview 0.1.1 is not installed (feature detection).
     */
    public function test_delegation_with_installed_teamview(): void {
        global $DB;
        $relations = '\\local_ltqteamview\\api\\relations';
        if (
            !compat::component_installed(compat::TEAMVIEW) || !class_exists($relations)
                || !method_exists($relations, 'visible_members_of')
        ) {
            $this->markTestSkipped('local_ltqteamview 0.1.1 is not installed.');
        }
        $relations = \local_ltqteamview\api\relations::class;
        $field = $this->create_profile_field('linemanager', 'text');
        set_config('managerfield', 'linemanager', 'local_ltqteamview');
        set_config('managermatch', 'username', 'local_ltqteamview');
        set_config('managersource', '', 'local_ltqcompliance');
        $system = \context_system::instance();
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user(['username' => 'chief']);
        $member = $generator->create_user(['firstname' => 'Visible']);
        $hidden = $generator->create_user(['firstname' => 'Hidden']);

        // Key relations on, but no assignment of the role yet: no team without recipients.
        \local_ltqconsole\api\features::set_state(compat::TEAMVIEW_RELATIONS, $system, true);
        $this->assertSame(0, $relations::count_assignments(true) + $relations::count_assignments(false));
        $this->assertNull(compat::teamview_relations());
        \local_ltqconsole\api\features::set_state(compat::TEAMVIEW_RELATIONS, $system, false);

        foreach ([$member, $hidden] as $user) {
            $this->set_profile((int) $user->id, 'linemanager', 'chief');
            $relations::derive((int) $user->id);
        }
        $this->assertSame([(int) $manager->id], $relations::managers_of((int) $member->id));

        // Key relations off: own source (none).
        $this->assertNull(compat::teamview_relations());
        $this->assertSame([], team::members_of((int) $manager->id));

        \local_ltqconsole\api\features::set_state(compat::TEAMVIEW_RELATIONS, $system, true);
        $this->assertSame($relations, compat::teamview_relations());
        $this->assertSame('teamview', team::source());
        $this->assertSame(self::sorted([(int) $member->id, (int) $hidden->id]), self::sorted(team::members_of((int) $manager->id)));
        $this->assertSame([(int) $manager->id], team::managers_of((int) $member->id));

        // The capability viewmember prohibited for one member: hidden as in the team view (QA-K0.1.1-001).
        $roleid = $relations::role_id();
        assign_capability('local/ltqteamview:viewmember', CAP_PROHIBIT, $roleid, \context_user::instance($hidden->id), true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertSame([(int) $member->id], team::members_of((int) $manager->id));
        $this->assertSame([], team::managers_of((int) $hidden->id));
        $this->assertFalse(team::is_member((int) $manager->id, (int) $hidden->id));
        compat::override_for_testing(['teamfields' => ['completionstate', 'duedate']]);
        $matrix = report::team_matrix((int) $manager->id, self::START);
        $this->assertSame(1, $matrix['size']);
        $this->assertSame([(int) $member->id], array_column($matrix['rows'], 'userid'));
        compat::override_for_testing(null);
        $sink = $this->redirectEvents();
        try {
            notifier::remind_team((int) $manager->id, (int) $hidden->id, self::START);
            $this->fail('A hidden person is not in the team');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:notinteam', $e->errorcode);
        }
        $events = $sink->get_events();
        $sink->close();
        $this->assertInstanceOf(\local_ltqcompliance\event\team_access_denied::class, end($events));

        // Unlocked profile field of local_ltqteamview: unsafe, no delegation.
        $DB->set_field('user_info_field', 'locked', 0, ['id' => $field->id]);
        $this->assertSame('fieldunlocked', $relations::source_problem());
        $this->assertNull(compat::teamview_relations());
        $this->assertSame('', team::source());

        // The role alone without a profile field (manual assignments and import) is safe (QA-K0.1.1-002).
        set_config('managerfield', '', 'local_ltqteamview');
        $this->assertSame('nofield', $relations::source_problem());
        $this->assertSame($relations, compat::teamview_relations());
        $this->assertSame('teamview', team::source());
    }

    /**
     * The team matrix shows only the fields of the approval (US-E19-015 AK4): state and deadline, state without
     * deadline, or the persons only without states, quota and reminders.
     */
    public function test_team_matrix_follows_scope(): void {
        [$course] = $this->create_course_with_activity();
        [$manager, $members] = $this->create_profile_team(3);
        set_config('mingroupsize', 3, 'local_ltqcompliance');
        sync::sync_rule($this->create_rule((int) $course->id));
        $now = self::START + 40 * DAYSECS;

        compat::override_for_testing(['teamfields' => ['completionstate', 'duedate', 'grade']]);
        $matrix = report::team_matrix((int) $manager->id, $now);
        $this->assertTrue($matrix['showstate']);
        $this->assertTrue($matrix['showdue']);
        $this->assertTrue($matrix['showquota']);
        $this->assertNotSame('', $matrix['rows'][0]['cells'][0]['due']);

        compat::override_for_testing(['teamfields' => ['completionstate']]);
        $matrix = report::team_matrix((int) $manager->id, $now);
        $this->assertFalse($matrix['showdue']);
        $this->assertSame(assignment::OVERDUE, $matrix['rows'][0]['cells'][0]['status']);
        $this->assertSame('', $matrix['rows'][0]['cells'][0]['due']);

        compat::override_for_testing(['teamfields' => ['duedate']]);
        $matrix = report::team_matrix((int) $manager->id, $now);
        $this->assertTrue($matrix['nostate']);
        $this->assertFalse($matrix['hascolumns']);
        $this->assertFalse($matrix['showquota']);
        $this->assertSame(3, $matrix['size']);
        foreach ($matrix['rows'] as $row) {
            $this->assertSame([], $row['cells']);
            $this->assertFalse($row['canremind']);
        }
        global $OUTPUT;
        $html = $OUTPUT->render_from_template('local_ltqcompliance/team', $matrix + ['actionurl' => '', 'sesskey' => '']);
        $this->assertStringContainsString(get_string('teamnostate', 'local_ltqcompliance'), $html);
        $this->assertStringContainsString('Member 1', $html);
        // The list is named for what it holds (QA-K0.1.1-006).
        $this->assertStringContainsString(get_string('teammembers', 'local_ltqcompliance', 3), $html);
        $this->assertStringNotContainsString(get_string('teamcaption', 'local_ltqcompliance', 3), $html);
        $this->assertStringNotContainsString(get_string('status:overdue', 'local_ltqcompliance'), $html);
        $this->assertStringNotContainsString('name="action"', $html);
    }

    /**
     * The approval of the console decides the fields; an approval without scope shows no state, and the web service
     * refuses reminders without the field completionstate.
     */
    public function test_scope_from_approval_and_reminder(): void {
        [$course] = $this->create_course_with_activity();
        [$manager] = $this->create_profile_team(1);
        sync::sync_rule($this->create_rule((int) $course->id));
        $this->enable_with_approval(compat::FEATURE_TEAM, ['duedate', 'completionstate']);
        $this->assertSame(['completionstate', 'duedate'], compat::team_fields());
        $context = \context_system::instance();
        foreach (\local_ltqconsole\api\features::get_approvals(compat::FEATURE_TEAM) as $approval) {
            \local_ltqconsole\api\features::revoke_approval((int) $approval->get('id'));
        }
        \local_ltqconsole\api\features::record_approval(compat::FEATURE_TEAM, $context, 'Works agreement 2026/5', 'Works council');
        $this->assertSame([], compat::team_fields());
        $this->assertTrue(compat::team_enabled());
        $this->assertTrue(report::team_matrix((int) $manager->id, self::START)['nostate']);

        $this->setUser($manager);
        try {
            remind_team::execute();
            $this->fail('Reminders need the state');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:scopenostate', $e->errorcode);
        }
        compat::override_for_testing(['teamfields' => ['completionstate']]);
        $this->set_time(self::START + 20 * DAYSECS);
        $sink = $this->redirectMessages();
        $result = external_api::clean_returnvalue(remind_team::execute_returns(), remind_team::execute());
        $sink->close();
        $this->assertSame(1, $result['sent']);
    }

    /**
     * Decision D10 (OP-7.Z12): with an effective team view of local_ltqteamview the entry "Team compliance" is
     * missing in the primary navigation; the page stays reachable.
     */
    public function test_entry_hidden_with_teamview(): void {
        [$manager] = $this->create_profile_team(1);
        $this->enable_with_approval(compat::FEATURE_TEAM);
        $this->setUser($manager);
        \cache::make('local_ltqcompliance', 'navigation')->purge();
        compat::override_for_testing(['teamvieweffective' => false]);
        $this->assertTrue(hook_callbacks::navigation_state((int) $manager->id)['team']);

        \cache::make('local_ltqcompliance', 'navigation')->purge();
        compat::override_for_testing(['teamvieweffective' => true]);
        $this->assertFalse(hook_callbacks::navigation_state((int) $manager->id)['team']);
        $this->assertTrue(compat::team_enabled());
        $this->assertNotEmpty(team::members_of((int) $manager->id));
    }

    /**
     * Without local_ltqteamview, with its key off or without delegation the team view is never effective.
     */
    public function test_teamview_effective_detection(): void {
        $user = $this->getDataGenerator()->create_user();
        compat::override_for_testing(['component:' . compat::TEAMVIEW => false]);
        $this->assertFalse(compat::teamview_effective((int) $user->id));
        $this->assertNull(compat::teamview_relations());
        compat::override_for_testing([compat::TEAMVIEW_FEATURE => false]);
        $this->assertFalse(compat::teamview_effective((int) $user->id));
        compat::override_for_testing(['teamviewrelations' => null]);
        $this->assertFalse(compat::teamview_effective((int) $user->id));
    }

    /**
     * Decision D10 with the installed local_ltqteamview (QA-K0.1.1-002): the entry is hidden only while this plugin
     * delegates to the team view and the person has members there; with the key relations off and an own profile
     * source the team view knows another team and the entry stays. Skipped without local_ltqteamview 0.1.1.
     */
    public function test_teamview_effective_with_installed_teamview(): void {
        $relations = '\\local_ltqteamview\\api\\relations';
        if (
            !compat::component_installed(compat::TEAMVIEW) || !class_exists($relations)
                || !method_exists($relations, 'visible_members_of')
        ) {
            $this->markTestSkipped('local_ltqteamview 0.1.1 is not installed.');
        }
        $relations = \local_ltqteamview\api\relations::class;
        [$manager, $members] = $this->create_profile_team(1);
        $this->create_profile_field('linemanager', 'text');
        set_config('managerfield', 'linemanager', 'local_ltqteamview');
        set_config('managermatch', 'username', 'local_ltqteamview');
        $this->set_profile((int) $members[1]->id, 'linemanager', 'boss');
        $relations::derive((int) $members[1]->id);
        $system = \context_system::instance();
        $this->enable_with_approval(compat::FEATURE_TEAM);
        \local_ltqconsole\api\features::record_approval(
            compat::TEAMVIEW_FEATURE,
            $system,
            'Works agreement 2026/4',
            'Works council',
            '',
            0,
            ['completionstate', 'duedate']
        );
        \local_ltqconsole\api\features::set_state(compat::TEAMVIEW_FEATURE, $system, true);
        $roleid = $relations::role_id();
        $this->setUser($manager);

        // Team view on, relations off: own profile source, no delegation, the entry stays.
        $this->assertSame('profile', team::source());
        $this->assertFalse(compat::teamview_effective((int) $manager->id));
        \cache::make('local_ltqcompliance', 'navigation')->purge();
        $this->assertTrue(hook_callbacks::navigation_state((int) $manager->id)['team']);

        // Relations on: delegation, the team view shows the same team, the entry is hidden.
        \local_ltqconsole\api\features::set_state(compat::TEAMVIEW_RELATIONS, $system, true);
        $this->assertSame('teamview', team::source());
        $this->assertTrue(compat::teamview_effective((int) $manager->id));
        \cache::make('local_ltqcompliance', 'navigation')->purge();
        $this->assertFalse(hook_callbacks::navigation_state((int) $manager->id)['team']);

        // The only member hidden by viewmember: no team in either view, so nothing to hide.
        assign_capability(
            'local/ltqteamview:viewmember',
            CAP_PROHIBIT,
            $roleid,
            \context_user::instance($members[1]->id),
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertFalse(compat::teamview_effective((int) $manager->id));
        $this->assertSame([], team::members_of((int) $manager->id));
    }

    /**
     * Profile branch: the value of a deleted line manager is not bound to an account created later with the same user
     * name; when no profile field names it any more, the value is forgotten (as QA-TV0.1.0-001).
     */
    public function test_deleted_manager_is_not_inherited(): void {
        global $DB;
        [$manager, $members] = $this->create_profile_team(2);
        $this->assertSame([(int) $manager->id], team::managers_of((int) $members[1]->id));
        delete_user($manager);
        $retired = team::retired_values();
        $this->assertSame(['username:boss' => self::START], $retired);

        // The generator stamps the account with the real time; the frozen clock of the test decides.
        $newcomer = $this->getDataGenerator()->create_user(['username' => 'boss']);
        $DB->set_field('user', 'timecreated', self::START + DAYSECS, ['id' => $newcomer->id]);
        $this->assertSame([], team::managers_of((int) $members[1]->id));
        $this->assertSame([], team::members_of((int) $newcomer->id));
        $this->assertSame(0, team::prune_retired());

        // An account that is not named by the profile field is not remembered.
        $this->assertFalse(team::retire_account((int) $this->getDataGenerator()->create_user()->id, self::START));

        // Release: the profile fields no longer name the value.
        $this->set_profile((int) $members[1]->id, 'manager', '');
        $this->set_profile((int) $members[2]->id, 'manager', 'someone');
        $this->assertSame(1, team::prune_retired());
        $this->assertSame([], team::retired_values());
        $this->set_profile((int) $members[1]->id, 'manager', 'boss');
        $this->assertSame([(int) $newcomer->id], team::managers_of((int) $members[1]->id));
    }

    /**
     * Profile branch with the user name: with self registration a person could create an account with the value of a
     * line manager, so the source is unsafe (as local_ltqteamview).
     */
    public function test_username_unsafe_with_self_registration(): void {
        global $CFG;
        [$manager, $members] = $this->create_profile_team(1);
        $this->assertTrue(team::match_column_safe('username'));
        $CFG->registerauth = 'email';
        $this->assertFalse(team::match_column_safe('username'));
        $this->assertSame('', team::source());
        $this->assertSame([], team::managers_of((int) $members[1]->id));
        $this->assertSame([], team::members_of((int) $manager->id));
        $CFG->registerauth = '';
        $this->assertSame('profile', team::source());
    }

    /**
     * Profile values with spaces (for example from an import) are compared trimmed everywhere: members, managers and
     * the value of a deleted line manager (QA-K0.1.1-007).
     */
    public function test_profile_values_with_spaces(): void {
        [$manager, $members] = $this->create_profile_team(2);
        $this->set_profile((int) $members[2]->id, 'manager', ' BOSS ');
        $this->assertSame([(int) $manager->id], team::managers_of((int) $members[2]->id));
        $this->assertSame([(int) $members[1]->id, (int) $members[2]->id], self::sorted(team::members_of((int) $manager->id)));

        $this->set_profile((int) $members[1]->id, 'manager', '');
        delete_user($manager);
        $this->assertSame(['username:boss' => self::START], team::retired_values());
        $this->assertSame(0, team::prune_retired());
        $newcomer = $this->getDataGenerator()->create_user(['username' => 'boss']);
        global $DB;
        $DB->set_field('user', 'timecreated', self::START + DAYSECS, ['id' => $newcomer->id]);
        $this->assertSame([], team::managers_of((int) $members[2]->id));
    }

    /**
     * Matching over the e-mail address: the address of a deleted line manager is remembered and not bound to a new
     * account with the same address (QA-K0.1.1-010).
     */
    public function test_deleted_manager_matched_by_email(): void {
        global $DB;
        $this->create_profile_field('manager', 'text');
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'manager', 'local_ltqcompliance');
        set_config('managermatch', 'email', 'local_ltqcompliance');
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user(['email' => 'boss@example.com']);
        $member = $generator->create_user();
        $this->set_profile((int) $member->id, 'manager', 'Boss@Example.com');
        $this->assertSame('profile', team::source());
        $this->assertSame([(int) $manager->id], team::managers_of((int) $member->id));

        delete_user($manager);
        $this->assertSame(['email:boss@example.com' => self::START], team::retired_values());
        $newcomer = $generator->create_user(['email' => 'boss@example.com']);
        $DB->set_field('user', 'timecreated', self::START + DAYSECS, ['id' => $newcomer->id]);
        $this->assertSame([], team::managers_of((int) $member->id));
        $this->assertSame([], team::members_of((int) $newcomer->id));
    }

    /**
     * The settings page names the effective source and warns about an approval of the team compliance without the
     * state (QA-K0.1.1-003, QA-K0.1.1-009).
     */
    public function test_settings_notice(): void {
        $this->create_profile_team(1);
        $this->enable_with_approval(compat::FEATURE_TEAM, ['completionstate']);
        $html = team::settings_notice();
        $this->assertStringContainsString(get_string('effectivesource:profile', 'local_ltqcompliance'), $html);
        $this->assertStringNotContainsString(get_string('scopewarning', 'local_ltqcompliance'), $html);

        compat::override_for_testing(['teamviewrelations' => relations_fixture::class, 'teamfields' => ['duedate']]);
        $html = team::settings_notice();
        $this->assertStringContainsString(get_string('effectivesource:teamview', 'local_ltqcompliance'), $html);
        $this->assertStringContainsString(get_string('scopewarning', 'local_ltqcompliance'), $html);

        compat::override_for_testing(['teamviewrelations' => null]);
        set_config('managersource', '', 'local_ltqcompliance');
        $this->assertStringContainsString(get_string('effectivesource:none', 'local_ltqcompliance'), team::settings_notice());
    }

    /**
     * Sorted list of ids.
     *
     * @param int[] $ids Ids.
     * @return int[]
     */
    private static function sorted(array $ids): array {
        sort($ids);
        return $ids;
    }
}
