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

namespace local_ltqaudit\local;

use local_ltqaudit\tests\audit_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/audit_testcase.php');

/**
 * Tests of the observers: one entry per security relevant event, the right category, actor, affected person,
 * context, time and IP address, and no names in the payload or the forwarded line.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(catalogue::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(seclog::class)]
final class observer_test extends audit_testcase {
    /**
     * US-E19-010 AK1: a role assignment as manager appears at once with actor, target, time and IP address.
     */
    public function test_role_assignment_as_manager(): void {
        global $USER;
        $user = $this->getDataGenerator()->create_user();
        $this->clear_log();
        $managerroleid = $this->get_manager_roleid();
        $before = time();
        role_assign($managerroleid, $user->id, \context_system::instance()->id);

        $entries = $this->entries('\core\event\role_assigned');
        $this->assertCount(1, $entries);
        $entry = $entries[0];
        $this->assertSame(catalogue::ROLE, $entry->category);
        $this->assertEquals($USER->id, $entry->actorid);
        $this->assertEquals($user->id, $entry->relateduserid);
        $this->assertEquals(\context_system::instance()->id, $entry->contextid);
        $this->assertSame(self::IP, $entry->ip);
        $this->assertGreaterThanOrEqual($before, (int) $entry->timecreated);
        $this->assertLessThanOrEqual(time(), (int) $entry->timecreated);
        $payload = seclog::decode_payload($entry->payload);
        $this->assertSame('1.0.0', $payload['schemaVersion']);
        $this->assertSame('role', $payload['objecttable']);
        $this->assertSame($managerroleid, $payload['objectid']);
        $this->assertNull($entry->prevhash);

        role_unassign($managerroleid, $user->id, \context_system::instance()->id);
        $this->assertCount(1, $this->entries('\core\event\role_unassigned'));
    }

    /**
     * Id of the manager role.
     *
     * @return int
     */
    private function get_manager_roleid(): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
    }

    /**
     * Sign-in, failed sign-in, sign-out and "log in as" are category login; the user name of a failed attempt never
     * enters the log, also not when a password was typed into the user name field.
     */
    public function test_login_events_without_names(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user(['username' => 'zquellmann', 'firstname' => 'Zacharias',
            'lastname' => 'Quellmann', 'email' => 'zacharias.quellmann@example.com']);
        $this->clear_log();
        $this->setUser(null);

        \core\event\user_login_failed::create(['userid' => $user->id,
            'other' => ['username' => 'zquellmann', 'reason' => AUTH_LOGIN_FAILED]])->trigger();
        \core\event\user_login_failed::create(['other' => ['username' => 'Secret-Passw0rd typed here',
            'reason' => AUTH_LOGIN_NOUSER]])->trigger();
        \core\event\user_loggedin::create(['userid' => $user->id, 'objectid' => $user->id,
            'other' => ['username' => 'zquellmann']])->trigger();
        \core\event\user_loggedout::create(['userid' => $user->id, 'objectid' => $user->id,
            'other' => ['sessionid' => 'abcdef0123456789']])->trigger();

        $failed = $this->entries('\core\event\user_login_failed');
        $this->assertCount(2, $failed);
        $this->assertSame(catalogue::LOGIN, $failed[0]->category);
        // QA-AU0.1.0-004: the attacked account is the affected person, nobody acted as a signed-in person.
        $this->assertEquals(0, $failed[0]->actorid);
        $this->assertEquals($user->id, $failed[0]->relateduserid);
        $line = json_decode(explode(' ', forwarder::get_captured()[0], 2)[1], true);
        $this->assertSame(0, $line['actor']);
        $this->assertSame((int) $user->id, $line['related']);
        $this->assertSame(AUTH_LOGIN_FAILED, seclog::decode_payload($failed[0]->payload)['other']['reason']);
        $this->assertEquals(0, $failed[1]->actorid);
        $this->assertEquals(0, $failed[1]->relateduserid);
        $this->assertCount(1, $this->entries('\core\event\user_loggedin'));
        $this->assertCount(1, $this->entries('\core\event\user_loggedout'));

        $stored = json_encode(array_values($DB->get_records(seclog::TABLE)));
        $lines = implode("\n", forwarder::get_captured());
        foreach (['zquellmann', 'Zacharias', 'Quellmann', 'example.com', 'Secret-Passw0rd', 'abcdef0123456789'] as $text) {
            $this->assertStringNotContainsString($text, $stored);
            $this->assertStringNotContainsString($text, $lines);
        }
    }

    /**
     * In a "log in as" session the real person is the actor and the entry is marked.
     */
    public function test_login_as_records_real_person(): void {
        global $USER;
        $admin = $USER;
        $user = $this->getDataGenerator()->create_user();
        $this->clear_log();
        \core\event\user_loggedinas::create([
            'objectid' => $user->id,
            'userid' => $admin->id,
            'relateduserid' => $user->id,
            'context' => \context_user::instance($user->id),
            'other' => ['originalusername' => 'Admin User', 'loggedinasusername' => fullname($user)],
        ])->trigger();
        $entries = $this->entries('\core\event\user_loggedinas');
        $this->assertCount(1, $entries);
        $this->assertEquals($admin->id, $entries[0]->actorid);
        $this->assertEquals($user->id, $entries[0]->relateduserid);
        $this->assertStringNotContainsString(fullname($user), $entries[0]->payload);

        // A role assignment done while logged in as the person names the administrator as actor.
        \core\session\manager::loginas($user->id, \context_system::instance());
        $this->clear_log();
        $other = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        role_assign($roleid, $other->id, \context_system::instance()->id);
        $entries = $this->entries('\core\event\role_assigned');
        $this->assertCount(1, $entries);
        $this->assertEquals($admin->id, $entries[0]->actorid);
        $this->assertTrue(seclog::decode_payload($entries[0]->payload)['loginas']);
    }

    /**
     * QA-AU0.1.0-006: changes of the own settings retention and forward keep the old and the new value, so that a
     * shortened retention or a switched off forwarding is traceable; other settings of the plugin keep no value.
     */
    public function test_own_setting_change_with_values(): void {
        $this->clear_log();
        add_to_config_log('retention', (string) (1095 * DAYSECS), (string) (1200 * DAYSECS), 'local_ltqaudit');
        add_to_config_log('forward', 'stderr', 'none', 'local_ltqaudit');
        add_to_config_log('retention', 'a', 'b', 'otherplugin');
        $entries = $this->entries('\core\event\config_log_created');
        $this->assertCount(3, $entries);
        $other = seclog::decode_payload($entries[0]->payload)['other'];
        $this->assertSame((string) (1095 * DAYSECS), $other['oldvalue']);
        $this->assertSame((string) (1200 * DAYSECS), $other['value']);
        $other = seclog::decode_payload($entries[1]->payload)['other'];
        $this->assertEquals(
            ['plugin' => 'local_ltqaudit', 'name' => 'forward', 'oldvalue' => 'stderr', 'value' => 'none'],
            $other
        );
        $other = seclog::decode_payload($entries[2]->payload)['other'];
        $this->assertArrayNotHasKey('value', $other);
        $this->assertArrayNotHasKey('oldvalue', $other);
    }

    /**
     * Configuration changes record plugin and name, never the values (they can be secrets).
     */
    public function test_config_change_without_values(): void {
        $this->clear_log();
        add_to_config_log('smtppass', 'old-secret-value', 'new-secret-value', null);
        add_to_config_log('forward', 'stderr', 'none', 'local_ltqaudit');
        $entries = $this->entries('\core\event\config_log_created');
        $this->assertCount(2, $entries);
        $payload = seclog::decode_payload($entries[0]->payload);
        $this->assertSame(catalogue::CONFIG, $entries[0]->category);
        $this->assertSame('smtppass', $payload['other']['name']);
        $this->assertArrayNotHasKey('value', $payload['other']);
        $this->assertArrayNotHasKey('oldvalue', $payload['other']);
        $this->assertStringNotContainsString('secret-value', $entries[0]->payload);
        $this->assertSame('local_ltqaudit', seclog::decode_payload($entries[1]->payload)['other']['plugin']);
    }

    /**
     * Defaults written on the command line (installation, upgrade) are not logged; changes of existing values are.
     */
    public function test_cli_defaults_are_skipped(): void {
        compat::override_for_testing(['feature' => true, 'ip' => self::IP, 'origin' => 'cli']);
        $this->clear_log();
        add_to_config_log('newsetting', null, '1', 'local_ltqaudit');
        $this->assertCount(0, $this->entries('\core\event\config_log_created'));
        add_to_config_log('newsetting', '1', '0', 'local_ltqaudit');
        $this->assertCount(1, $this->entries('\core\event\config_log_created'));
        compat::override_for_testing(['feature' => true, 'ip' => self::IP, 'origin' => 'web']);
        add_to_config_log('othersetting', null, '1', 'local_ltqaudit');
        $this->assertCount(2, $this->entries('\core\event\config_log_created'));
    }

    /**
     * Capabilities, roles and the permissions between roles are category role.
     */
    public function test_role_and_capability_changes(): void {
        $this->clear_log();
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'auditee']);
        $context = \context_system::instance();
        assign_capability('moodle/site:config', CAP_ALLOW, $roleid, $context->id, true);
        unassign_capability('moodle/site:config', $roleid, $context->id);
        $this->assertCount(1, $this->entries('\core\event\role_created'));
        $assigned = $this->entries('\core\event\capability_assigned');
        $this->assertCount(1, $assigned);
        $this->assertSame(catalogue::ROLE, $assigned[0]->category);
        $other = seclog::decode_payload($assigned[0]->payload)['other'];
        $this->assertSame('moodle/site:config', $other['capability']);
        $this->assertSame(CAP_ALLOW, $other['permission']);
        $this->assertCount(1, $this->entries('\core\event\capability_unassigned'));
        delete_role($roleid);
        $this->assertCount(1, $this->entries('\core\event\role_deleted'));
    }

    /**
     * Accounts, passwords and tokens are category auth; the e-mail address of a deleted account is not stored.
     */
    public function test_account_events(): void {
        global $DB;
        $this->clear_log();
        $user = $this->getDataGenerator()->create_user(['email' => 'erika.beispiel@example.com']);
        $created = $this->entries('\core\event\user_created');
        $this->assertCount(1, $created);
        $this->assertSame(catalogue::AUTH, $created[0]->category);
        $this->assertEquals($user->id, $created[0]->relateduserid);

        \core\event\user_password_updated::create_from_user($user, true)->trigger();
        $password = $this->entries('\core\event\user_password_updated');
        $this->assertCount(1, $password);
        $this->assertTrue(seclog::decode_payload($password[0]->payload)['other']['forgottenreset']);

        \core\event\webservice_token_created::create([
            'objectid' => 99,
            'relateduserid' => $user->id,
            'other' => ['auto' => false],
        ])->trigger();
        $this->assertCount(1, $this->entries('\core\event\webservice_token_created'));

        delete_user($DB->get_record('user', ['id' => $user->id]));
        $deleted = $this->entries('\core\event\user_deleted');
        $this->assertCount(1, $deleted);
        $this->assertStringNotContainsString('erika.beispiel', $deleted[0]->payload);
    }

    /**
     * A suspension and its end are logged from the hook before_user_updated and the event user_updated; an ordinary
     * profile change is not logged.
     */
    public function test_suspension(): void {
        global $USER;
        $user = $this->getDataGenerator()->create_user();
        $this->clear_log();

        // QA-AU0.1.0-003: the helper uses \core\user::update_user() in Moodle 5.3, without a deprecation notice.
        $this->update_user((object) ['id' => $user->id, 'city' => 'Leipzig']);
        $this->assertCount(0, $this->entries(catalogue::USER_SUSPENDED));

        $this->update_user((object) ['id' => $user->id, 'suspended' => 1]);
        $suspended = $this->entries(catalogue::USER_SUSPENDED);
        $this->assertCount(1, $suspended);
        $this->assertSame(catalogue::AUTH, $suspended[0]->category);
        $this->assertEquals($USER->id, $suspended[0]->actorid);
        $this->assertEquals($user->id, $suspended[0]->relateduserid);

        $this->update_user((object) ['id' => $user->id, 'suspended' => 1]);
        $this->assertCount(1, $this->entries(catalogue::USER_SUSPENDED));

        $this->update_user((object) ['id' => $user->id, 'suspended' => 0]);
        $this->assertCount(1, $this->entries(catalogue::USER_UNSUSPENDED));
    }

    /**
     * QA-AU0.1.0-013: a suspension announced to the hook but never stored (error after the hook, rolled back
     * transaction) is not logged with a later update of the same account.
     */
    public function test_suspension_not_stored_is_not_logged(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->clear_log();
        $current = \core_user::get_user($user->id);
        observer::before_user_updated(new \core_user\hook\before_user_updated(
            user: (object) ['id' => $user->id, 'suspended' => 1],
            currentuserdata: $current,
        ));
        // The change was not stored; the next ordinary update of the account triggers user_updated.
        $this->update_user((object) ['id' => $user->id, 'city' => 'Halle']);
        $this->assertCount(0, $this->entries(catalogue::USER_SUSPENDED));
        // A later real suspension is logged once.
        $this->update_user((object) ['id' => $user->id, 'suspended' => 1]);
        $this->assertCount(1, $this->entries(catalogue::USER_SUSPENDED));
    }

    /**
     * QA-AU0.1.0-008: the "this was not me" link of factor_email (which suspends the account by a direct database
     * write, without hook) is logged with the affected account, without the IP address and browser of the event.
     */
    public function test_unauthorised_email_login(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->clear_log();
        $this->setUser(null);
        \factor_email\event\unauth_email::unauth_email_event($user, '203.0.113.99', 'Agent/1.0 (Secret Browser)')
            ->trigger();
        $entries = $this->entries('\factor_email\event\unauth_email');
        $this->assertCount(1, $entries);
        $this->assertSame(catalogue::AUTH, $entries[0]->category);
        $this->assertEquals(0, $entries[0]->actorid);
        $this->assertEquals($user->id, $entries[0]->relateduserid);
        $this->assertStringNotContainsString('203.0.113.99', $entries[0]->payload);
        $this->assertStringNotContainsString('Secret Browser', $entries[0]->payload);
    }

    /**
     * QA-AU0.1.0-017: question exports and changes of web service users and services are logged.
     */
    public function test_question_export_and_web_service_changes(): void {
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->clear_log();
        \core\event\questions_exported::create(['context' => \context_course::instance($course->id),
            'other' => ['format' => 'xml', 'categoryid' => 4]])->trigger();
        $exports = $this->entries('\core\event\questions_exported');
        $this->assertCount(1, $exports);
        $this->assertSame(catalogue::EXPORT, $exports[0]->category);
        $this->assertSame(['format' => 'xml', 'categoryid' => 4], seclog::decode_payload($exports[0]->payload)['other']);

        \core\event\webservice_service_user_added::create(['objectid' => 7, 'relateduserid' => $user->id])->trigger();
        \core\event\webservice_service_user_removed::create(['objectid' => 7, 'relateduserid' => $user->id])->trigger();
        $added = $this->entries('\core\event\webservice_service_user_added');
        $this->assertCount(1, $added);
        $this->assertSame(catalogue::ROLE, $added[0]->category);
        $this->assertEquals($user->id, $added[0]->relateduserid);
        $this->assertCount(1, $this->entries('\core\event\webservice_service_user_removed'));
    }

    /**
     * Backups for a person and course restores are logged; automated backups are not.
     */
    public function test_backup_and_restore(): void {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $this->clear_log();
        foreach ([10, 50, 70] as $mode) {
            \core\event\course_backup_created::create(['objectid' => $course->id, 'context' => $context,
                'other' => ['format' => 'moodle2', 'mode' => $mode, 'interactive' => 1, 'type' => 'course']])->trigger();
        }
        $backups = $this->entries('\core\event\course_backup_created');
        $this->assertCount(2, $backups);
        $this->assertSame(catalogue::EXPORT, $backups[0]->category);

        \core\event\course_restored::create(['objectid' => $course->id, 'context' => $context,
            'other' => ['type' => 'course', 'target' => 2, 'mode' => 10, 'operation' => 'restore', 'samesite' => true,
                'originalcourseid' => 5]])->trigger();
        $restored = $this->entries('\core\event\course_restored');
        $this->assertCount(1, $restored);
        $this->assertSame(catalogue::CONFIG, $restored[0]->category);
        $this->assertSame(5, seclog::decode_payload($restored[0]->payload)['other']['originalcourseid']);
    }

    /**
     * Grade exports of every export plugin are found through the abstract parent class.
     */
    public function test_grade_export_by_parent_class(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->clear_log();
        \gradeexport_txt\event\grade_exported::create(['context' => \context_course::instance($course->id)])->trigger();
        $entries = $this->entries('\gradeexport_txt\event\grade_exported');
        $this->assertCount(1, $entries);
        $this->assertSame(catalogue::EXPORT, $entries[0]->category);
    }

    /**
     * Multi-factor steps: passing and failing are category login, the setup of a factor is category auth.
     */
    public function test_mfa_events(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->clear_log();
        // During the sign-in the person is the current user while the factors are checked.
        $this->setUser($user);
        \tool_mfa\event\user_failed_mfa::user_failed_mfa_event($user)->trigger();
        $entries = $this->entries('\tool_mfa\event\user_failed_mfa');
        $this->assertCount(1, $entries);
        $this->assertSame(catalogue::LOGIN, $entries[0]->category);
        $this->assertEquals($user->id, $entries[0]->actorid);
        $this->assertEquals($user->id, $entries[0]->relateduserid);
        // QA-AU0.1.0-010: the localised reason becomes a code; the debug text of the core never enters the log.
        $other = seclog::decode_payload($entries[0]->payload)['other'];
        $this->assertSame(['failurereason' => 'notenoughfactors'], $other);

        $this->assertSame('lockout', catalogue::mfa_failure_code(get_string('event:faillockout', 'tool_mfa')));
        $this->assertSame('factor', catalogue::mfa_failure_code(get_string('event:failfactor', 'tool_mfa')));
        $this->assertSame('other', catalogue::mfa_failure_code('Something else'));
        $this->assertSame('other', catalogue::mfa_failure_code(null));
    }

    /**
     * With the feature key off nothing is logged, except the switching of the key of the security log itself.
     */
    public function test_feature_off(): void {
        compat::override_for_testing(['feature' => false, 'ip' => self::IP]);
        $user = $this->getDataGenerator()->create_user();
        $this->clear_log();
        role_assign($this->getDataGenerator()->create_role(), $user->id, \context_system::instance()->id);
        $this->assertCount(0, $this->entries('\core\event\role_assigned'));

        foreach (['local_ltqcompliance', compat::FEATURE] as $feature) {
            \local_ltqconsole\event\feature_state_updated::create([
                'context' => \context_system::instance(),
                'objectid' => 1,
                'other' => ['feature' => $feature, 'oldstate' => true, 'newstate' => false, 'level' => 'system'],
            ])->trigger();
        }
        $entries = $this->entries('\local_ltqconsole\event\feature_state_updated');
        $this->assertCount(1, $entries);
        $this->assertSame(compat::FEATURE, seclog::decode_payload($entries[0]->payload)['other']['feature']);
    }

    /**
     * A revocation on uninstallation keeps its reason in the security log (OP-7.N20-03).
     *
     * @return void
     */
    public function test_approval_revoked_keeps_reason(): void {
        $this->clear_log();
        \local_ltqconsole\event\approval_revoked::create([
            'context' => \context_system::instance(),
            'objectid' => 1,
            'other' => ['feature' => 'local_ltqcompliance', 'reason' => 'uninstall'],
        ])->trigger();
        $entries = $this->entries('\local_ltqconsole\event\approval_revoked');
        $this->assertCount(1, $entries);
        $this->assertSame(
            ['feature' => 'local_ltqcompliance', 'reason' => 'uninstall'],
            seclog::decode_payload($entries[0]->payload)['other']
        );
    }

    /**
     * An event inside a transaction that is rolled back is not logged (observers are not internal).
     */
    public function test_rolled_back_transaction(): void {
        global $DB;
        $this->preventResetByRollback();
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $this->clear_log();
        $transaction = $DB->start_delegated_transaction();
        role_assign($roleid, $user->id, \context_system::instance()->id);
        try {
            $transaction->rollback(new \moodle_exception('rollback'));
        } catch (\moodle_exception $e) {
            $this->assertSame('rollback', $e->errorcode);
        }
        $this->assertCount(0, $this->entries('\core\event\role_assigned'));
    }

    /**
     * db/events.php observes exactly the events of the catalogue plus user_updated, all not internal.
     */
    public function test_observers_match_catalogue(): void {
        global $CFG;
        $observers = [];
        require($CFG->dirroot . '/local/ltqaudit/db/events.php');
        $names = [];
        foreach ($observers as $observer) {
            $this->assertFalse($observer['internal']);
            $names[] = $observer['eventname'];
        }
        $expected = array_keys(catalogue::events());
        $expected[] = '\core\event\user_updated';
        sort($expected);
        sort($names);
        $this->assertSame($expected, $names);
        foreach (catalogue::events() as $eventname => [$category]) {
            $this->assertContains($category, catalogue::CATEGORIES, $eventname);
            if (
                str_starts_with($eventname, '\core\event\\') || str_starts_with($eventname, '\tool_mfa\\')
                    || str_starts_with($eventname, '\factor_email\\')
            ) {
                $this->assertTrue(class_exists(ltrim($eventname, '\\')), $eventname . ' exists in the core');
            }
        }
    }

    /**
     * Unsafe values from "other" never enter the payload, even when an event of the catalogue carries them.
     */
    public function test_payload_keeps_only_safe_values(): void {
        $this->assertTrue(catalogue::is_safe_value('moodle/site:config'));
        $this->assertTrue(catalogue::is_safe_value('0b6f3f43-8f8e-4a57-9c0e-8a1d4d7e2b11'));
        $this->assertTrue(catalogue::is_safe_value(42));
        $this->assertTrue(catalogue::is_safe_value(false));
        $this->assertFalse(catalogue::is_safe_value('Erika Mustermann'));
        $this->assertFalse(catalogue::is_safe_value('erika@example.com'));
        $this->assertFalse(catalogue::is_safe_value(str_repeat('a', 101)));
        $this->assertFalse(catalogue::is_safe_value(['nested']));
        $json = seclog::encode_payload(['other' => ['name' => 'Erika Mustermann', 'capability' => 'moodle/site:config'],
            'Bad key' => 1, 'objectid' => 7]);
        $this->assertStringNotContainsString('Erika', $json);
        $this->assertStringNotContainsString('Bad key', $json);
        $this->assertSame(['capability' => 'moodle/site:config'], json_decode($json, true)['other']);
        $this->assertSame('web', json_decode($json, true)['origin']);
    }
}
