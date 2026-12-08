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

namespace local_ltqteamview\local;

use local_ltqteamview\api\relations;
use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/teamview_testcase.php');

/**
 * Tests of the removal of assignments at suspension (US-E16-014 AK3), the order of auth_oauth2 and the cooperation
 * with local_ltqcompliance.
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(relations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqteamview\task\derive_user::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqteamview\task\sync_relations::class)]
final class suspension_test extends teamview_testcase {
    /**
     * Suspension through the API of the core removes derived and, with revokemanual, manual assignments at once, also
     * with all feature keys off (decision D4). After the reactivation the derived assignment comes back, the manual
     * one does not.
     */
    public function test_suspension_with_event(): void {
        [$manager, [$a, $b]] = $this->create_team(2);
        $other = $this->getDataGenerator()->create_user();
        $this->assign_manually((int) $manager->id, (int) $other->id);
        $this->assertFalse(compat::relations_enabled());

        $this->update_user((object) ['id' => $manager->id, 'suspended' => 1]);
        $this->assertSame([], $this->assignments((int) $a->id));
        $this->assertSame([], $this->assignments((int) $b->id));
        $this->assertSame([], $this->assignments((int) $other->id, false));
        $this->assertSame([], relations::members_of((int) $manager->id));

        $this->update_user((object) ['id' => $manager->id, 'suspended' => 0]);
        relations::derive_all();
        $this->assertSame([(int) $manager->id], $this->assignments((int) $a->id));
        $this->assertSame([], $this->assignments((int) $other->id, false));
    }

    /**
     * Without revokemanual the manual assignments of a suspended line manager stay; they give no team as long as the
     * account is suspended.
     */
    public function test_suspension_keeps_manual_without_setting(): void {
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user();
        $user = $generator->create_user();
        $this->assign_manually((int) $manager->id, (int) $user->id);
        set_config('revokemanual', 0, 'local_ltqteamview');
        $this->update_user((object) ['id' => $manager->id, 'suspended' => 1]);
        $this->assertSame([(int) $manager->id], $this->assignments((int) $user->id, false));
        $this->assertSame([], relations::managers_of((int) $user->id));
        $this->assertSame(1, relations::revoke_manager((int) $manager->id, true));
        $this->assertSame([], $this->assignments((int) $user->id, false));
    }

    /**
     * A suspension without event (direct write of a synchronisation) is caught by the scheduled task, also with the
     * key relations off.
     */
    public function test_sync_task_revokes_without_event(): void {
        global $DB;
        [$manager, [$member]] = $this->create_team(1);
        $DB->set_field('user', 'suspended', 1, ['id' => $manager->id]);
        $this->assertSame([(int) $manager->id], $this->assignments((int) $member->id));
        $this->expectOutputRegex('/relations off, revoked: 1/');
        (new \local_ltqteamview\task\sync_relations())->execute();
        $this->assertSame([], $this->assignments((int) $member->id));
    }

    /**
     * With the key relations on the scheduled task derives all persons; the observers queue one adhoc task per
     * person.
     */
    public function test_sync_task_and_observer_with_relations(): void {
        global $DB;
        $this->enable(compat::FEATURE_RELATIONS);
        $manager = $this->getDataGenerator()->create_user(['username' => 'boss']);
        $user = $this->getDataGenerator()->create_user();
        $DB->delete_records('task_adhoc', ['component' => 'local_ltqteamview']);
        $this->set_manager_value((int) $user->id, 'boss');
        \core\event\user_updated::create_from_userid((int) $user->id)->trigger();
        \core\event\user_updated::create_from_userid((int) $user->id)->trigger();
        $this->assertSame(1, $DB->count_records('task_adhoc', ['classname' => '\\local_ltqteamview\\task\\derive_user']));
        $this->expectOutputRegex('/persons: 1, added: 1, removed: 0, revoked: 0/');
        (new \local_ltqteamview\task\sync_relations())->execute();
        $this->assertSame([(int) $manager->id], $this->assignments((int) $user->id));
    }

    /**
     * auth_oauth2 triggers user_updated before it saves the profile fields (auth/oauth2/classes/auth.php,
     * update_user()). The observer only queues; the adhoc task runs after the profile field is saved and derives the
     * right line manager (US-E16-014 AK1, login).
     */
    public function test_oauth_order(): void {
        $this->enable(compat::FEATURE_RELATIONS);
        $old = $this->getDataGenerator()->create_user(['username' => 'old']);
        $new = $this->getDataGenerator()->create_user(['username' => 'new']);
        $user = $this->getDataGenerator()->create_user();
        $this->set_manager_value((int) $user->id, 'old');
        relations::derive((int) $user->id);

        // Order of auth_oauth2: account updated with event, then the profile fields.
        $this->update_user((object) ['id' => $user->id, 'firstname' => 'Changed']);
        $this->set_manager_value((int) $user->id, 'new');
        $this->assertSame([(int) $old->id], $this->assignments((int) $user->id));
        $this->runAdhocTasks(\local_ltqteamview\task\derive_user::class);
        $this->assertSame([(int) $new->id], $this->assignments((int) $user->id));

        // A login alone queues the derivation too.
        $this->set_manager_value((int) $user->id, 'old');
        \core\event\user_loggedin::create([
            'userid' => $user->id,
            'objectid' => $user->id,
            'other' => ['username' => $user->username],
        ])->trigger();
        $this->runAdhocTasks(\local_ltqteamview\task\derive_user::class);
        $this->assertSame([(int) $old->id], $this->assignments((int) $user->id));
    }

    /**
     * With the key relations off the observers queue nothing and the adhoc task changes nothing (ADR-0013, point 6),
     * without debugging messages.
     */
    public function test_relations_off_does_nothing(): void {
        global $DB, $CFG;
        $CFG->debug = DEBUG_DEVELOPER;
        $this->getDataGenerator()->create_user(['username' => 'boss']);
        $user = $this->getDataGenerator()->create_user();
        $DB->delete_records('task_adhoc', ['component' => 'local_ltqteamview']);
        $this->set_manager_value((int) $user->id, 'boss');
        \core\event\user_updated::create_from_userid((int) $user->id)->trigger();
        $this->assertSame(0, $DB->count_records('task_adhoc', ['component' => 'local_ltqteamview']));
        $task = new \local_ltqteamview\task\derive_user();
        $task->set_custom_data(['userid' => $user->id]);
        $task->execute();
        $this->assertSame([], $this->assignments((int) $user->id));
        $this->assertDebuggingNotCalled();
    }

    /**
     * local_ltqcompliance 0.1.0 with the source role and the role of this plugin reads the same assignments without a
     * change of its code. After the suspension of the line manager the overdue member is escalated without recipient
     * (US-E16-014 AK3, US-E11-005 AK3). Skipped without local_ltqcompliance.
     */
    public function test_compliance_uses_the_role(): void {
        if (!compat::component_installed(compat::COMPLIANCE)) {
            $this->markTestSkipped('local_ltqcompliance is not installed.');
        }
        $this->lock_user_fields(['department']);
        set_config('managersource', 'role', 'local_ltqcompliance');
        set_config('managerroleid', relations::role_id(), 'local_ltqcompliance');
        [$manager, [$member]] = $this->create_team(1);
        $this->update_user((object) ['id' => $member->id, 'department' => 'Laboratory']);
        $team = \local_ltqcompliance\local\team::class;
        $this->assertSame([(int) $manager->id], $team::managers_of((int) $member->id));
        $this->assertSame([(int) $member->id], $team::members_of((int) $manager->id));

        [$course] = $this->create_course_with_activity();
        $rule = \local_ltqcompliance\local\rule::save((object) [
            'id' => 0, 'name' => 'Fire safety', 'idnumber' => '', 'courseid' => $course->id, 'enabled' => 1,
            'matchmode' => 'all', 'duemode' => 'afterassign', 'dueoffsetdays' => 30, 'duedate' => 0, 'recurmonths' => 0,
            'recurbase' => 'completion', 'recurwindowdays' => 0, 'reminderdays' => '', 'escalation1days' => 1,
            'escalation2days' => 0,
            'conditions' => [(object) ['groupno' => 1, 'source' => 'profile', 'field' => 'department', 'operator' => 'eq',
                'value' => 'Laboratory']],
        ], (int) get_admin()->id);
        \local_ltqcompliance\local\sync::sync_rule($rule);
        $this->enable('local_ltqcompliance:escalation', []);

        $this->update_user((object) ['id' => $manager->id, 'suspended' => 1]);
        $this->assertSame([], $team::managers_of((int) $member->id));
        $this->assertSame([], $this->assignments((int) $member->id));

        $sink = $this->redirectMessages();
        \local_ltqcompliance\local\notifier::send_escalations(self::START + 40 * DAYSECS);
        $sink->close();
        [$total] = \local_ltqcompliance\local\report::assignments(['norecipient' => 1], null);
        $this->assertSame(1, (int) $total);
    }

    /**
     * A change during a running or failed derivation of the same person queues a new task; a waiting task is not
     * duplicated (regression of QA-TV0.1.0-012, Review B F-04).
     */
    public function test_change_during_running_task_is_queued(): void {
        global $DB;
        $this->enable(compat::FEATURE_RELATIONS);
        $user = $this->getDataGenerator()->create_user();
        $DB->delete_records('task_adhoc', ['component' => 'local_ltqteamview']);
        $classname = ['classname' => '\\local_ltqteamview\\task\\derive_user'];
        \core\event\user_updated::create_from_userid((int) $user->id)->trigger();
        \core\event\user_updated::create_from_userid((int) $user->id)->trigger();
        $this->assertSame(1, $DB->count_records('task_adhoc', $classname));
        $DB->set_field('task_adhoc', 'timestarted', self::START, $classname);
        \core\event\user_updated::create_from_userid((int) $user->id)->trigger();
        $this->assertSame(2, $DB->count_records('task_adhoc', $classname));
        $DB->set_field('task_adhoc', 'timestarted', null, $classname);
        $DB->set_field('task_adhoc', 'faildelay', 60, $classname);
        \core\event\user_updated::create_from_userid((int) $user->id)->trigger();
        $this->assertSame(3, $DB->count_records('task_adhoc', $classname));
    }

    /**
     * Suspension and reactivation of the only member change "My team" at once, not after the lifetime of the cache
     * (regression of QA-TV0.1.0-015, Review B F-07); so does the deletion.
     */
    public function test_team_cache_follows_member_state(): void {
        [$manager, [$member]] = $this->create_team(1);
        $this->assertTrue(hook_callbacks::has_team((int) $manager->id));
        $this->update_user((object) ['id' => $member->id, 'suspended' => 1]);
        $this->assertFalse(hook_callbacks::has_team((int) $manager->id));
        $this->update_user((object) ['id' => $member->id, 'suspended' => 0]);
        $this->assertTrue(hook_callbacks::has_team((int) $manager->id));
        delete_user(\core_user::get_user((int) $member->id));
        $this->assertFalse(hook_callbacks::has_team((int) $manager->id));
    }

    /**
     * Saving the enrolment methods of duty trainings or the role queues the notice to the persons with a line manager
     * (regression of QA-TV0.1.0-016, Review B F-08).
     */
    public function test_settings_change_queues_notice(): void {
        global $DB;
        $classname = ['classname' => '\\local_ltqteamview\\task\\notify_visibility_change'];
        $DB->delete_records('task_adhoc', $classname);
        $settings = \admin_get_root(true)->locate('local_ltqteamview');
        $found = [];
        $objects = [];
        foreach ($settings->settings as $setting) {
            if (in_array($setting->name, ['dutyenrolmethods', 'managerroleid'], true)) {
                $found[$setting->name] = $setting->updatedcallback;
                $objects[$setting->name] = $setting;
            }
        }
        $callback = '\\local_ltqteamview\\local\\observer::settings_changed';
        $this->assertSame(['managerroleid' => $callback, 'dutyenrolmethods' => $callback], $found);

        $setting = $objects['dutyenrolmethods'];
        $original = $setting->get_setting();
        $this->assertSame('', $setting->write_setting(['manual' => 1, 'cohort' => 1, 'meta' => 1]));
        $this->assertTrue($setting->post_write_settings($original));
        $this->assertSame(1, $DB->count_records('task_adhoc', $classname));

        $this->disable(compat::FEATURE_TRANSPARENCY);
        $DB->delete_records('task_adhoc', $classname);
        observer::settings_changed('local_ltqteamview/dutyenrolmethods');
        $this->assertSame(0, $DB->count_records('task_adhoc', $classname));
    }
}
