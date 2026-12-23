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
 * Tests of the auditor role with an access that ends on a date (US-E25-001).
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(auditors::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqaudit\task\expire_auditor_grants::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqaudit\form\auditor_form::class)]
final class auditors_test extends audit_testcase {
    /**
     * Whether a person may read the security log.
     *
     * @param \stdClass $user Person.
     * @return bool
     */
    private function can_view(\stdClass $user): bool {
        return has_capability(auditors::VIEW, \context_system::instance(), $user);
    }

    /**
     * The installation created the role: only in the system context, with the one capability to read the log, and
     * that capability only reads (AK1).
     */
    public function test_role(): void {
        global $DB;
        $roleid = auditors::role_id();
        $this->assertGreaterThan(0, $roleid);
        $this->assertSame($roleid, auditors::install_role());
        $this->assertEquals([CONTEXT_SYSTEM], array_values(get_role_contextlevels($roleid)));
        $capabilities = $DB->get_records('role_capabilities', ['roleid' => $roleid]);
        $this->assertCount(1, $capabilities);
        $capability = reset($capabilities);
        $this->assertSame(auditors::VIEW, $capability->capability);
        $this->assertEquals(CAP_ALLOW, $capability->permission);
        $this->assertSame('read', get_capability_info(auditors::VIEW)->captype);
        $this->assertSame('', $DB->get_field('role', 'archetype', ['id' => $roleid]));
    }

    /**
     * A grant gives read access to the security log and nothing else, as a role assignment of this component, and
     * is itself recorded (AK1, AK3).
     */
    public function test_grant(): void {
        global $DB, $USER;
        $auditor = $this->getDataGenerator()->create_user();
        $this->assertFalse($this->can_view($auditor));
        $this->clear_log();

        $grant = auditors::grant((int) $auditor->id, self::START + 14 * DAYSECS);

        $this->assertTrue($this->can_view($auditor));
        $system = \context_system::instance();
        foreach (['moodle/site:config', 'moodle/user:update', 'moodle/grade:edit', auditors::CAPABILITY] as $capability) {
            $this->assertFalse(has_capability($capability, $system, $auditor), $capability);
        }
        $assignment = $DB->get_record('role_assignments', ['userid' => $auditor->id, 'contextid' => $system->id]);
        $this->assertEquals(auditors::role_id(), $assignment->roleid);
        $this->assertSame(auditors::COMPONENT, $assignment->component);
        $this->assertEquals($grant->id, $assignment->itemid);
        $stored = $DB->get_record(auditors::TABLE, ['id' => $grant->id]);
        $this->assertEquals($USER->id, $stored->grantedby);
        $this->assertEquals(self::START + 14 * DAYSECS, $stored->timeexpires);
        $this->assertEquals(0, $stored->timeended);
        $this->assertTrue(auditors::has_active((int) $auditor->id));
        $this->assertCount(1, auditors::active());

        $entries = $this->entries(catalogue::AUDITOR_GRANTED);
        $this->assertCount(1, $entries);
        $this->assertSame(catalogue::ROLE, $entries[0]->category);
        $this->assertEquals($USER->id, $entries[0]->actorid);
        $this->assertEquals($auditor->id, $entries[0]->relateduserid);
        $this->assertSame(['expires' => self::START + 14 * DAYSECS], seclog::decode_payload($entries[0]->payload)['other']);
        $this->assertSame('Access for an auditor granted', report::event_label(catalogue::AUDITOR_GRANTED));
        $this->assertSame('Access of an auditor ended', report::event_label(catalogue::AUDITOR_ENDED));
        $this->assertSame('Security log viewed by an auditor', report::event_label(catalogue::LOG_VIEWED));
        $this->assertSame(
            'Data protection evidence viewed by an auditor',
            report::event_label(catalogue::DATAPROTECTION_VIEWED)
        );
    }

    /**
     * When the date is reached, the access ends at the next request of the person, without waiting for the task
     * (AK2).
     */
    public function test_access_ends_on_the_date(): void {
        global $DB;
        $auditor = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $grant = auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $later = auditors::grant((int) $other->id, self::START + 3 * DAYSECS);

        $this->set_time(self::START + DAYSECS - 1);
        $this->assertSame(0, auditors::expire((int) $auditor->id));
        $this->assertTrue($this->can_view($auditor));

        $this->set_time(self::START + DAYSECS);
        $this->clear_log();
        $this->assertSame(1, auditors::expire((int) $auditor->id));
        $this->assertFalse($this->can_view($auditor));
        $this->assertTrue($this->can_view($other));
        $stored = $DB->get_record(auditors::TABLE, ['id' => $grant->id]);
        $this->assertEquals(self::START + DAYSECS, $stored->timeended);
        $this->assertSame(auditors::REASON_EXPIRED, $stored->endreason);
        $this->assertEquals(0, $stored->endedby);
        $this->assertFalse($DB->record_exists('role_assignments', ['userid' => $auditor->id]));
        $this->assertEquals(0, $DB->get_field(auditors::TABLE, 'timeended', ['id' => $later->id]));
        $entries = $this->entries(catalogue::AUDITOR_ENDED);
        $this->assertCount(1, $entries);
        $this->assertSame(['reason' => 'expired'], seclog::decode_payload($entries[0]->payload)['other']);
        $this->assertSame(0, auditors::expire((int) $auditor->id));
    }

    /**
     * The web service refuses an auditor whose date is reached (AK2).
     */
    public function test_web_service_after_the_date(): void {
        $auditor = $this->getDataGenerator()->create_user();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $this->setUser($auditor);
        $result = \local_ltqaudit\external\get_security_log::execute();
        $this->assertArrayHasKey('total', $result);

        $this->set_time(self::START + DAYSECS + 1);
        try {
            \local_ltqaudit\external\get_security_log::execute();
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
    }

    /**
     * The scheduled task ends the access of all persons whose date is reached.
     */
    public function test_task(): void {
        global $DB;
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $third = $this->getDataGenerator()->create_user();
        auditors::grant((int) $first->id, self::START + DAYSECS);
        auditors::grant((int) $second->id, self::START + 2 * DAYSECS);
        auditors::grant((int) $third->id, self::START + 30 * DAYSECS);
        $this->set_time(self::START + 2 * DAYSECS);

        $task = new \local_ltqaudit\task\expire_auditor_grants();
        $this->assertNotEmpty($task->get_name());
        ob_start();
        $task->execute();
        $output = ob_get_clean();

        $this->assertStringContainsString('2 auditor grants ended', $output);
        $this->assertFalse($this->can_view($first));
        $this->assertFalse($this->can_view($second));
        $this->assertTrue($this->can_view($third));
        $this->assertSame(1, $DB->count_records(auditors::TABLE, ['timeended' => 0]));
        $this->assertCount(2, auditors::ended());
    }

    /**
     * Revoking ends the access at once and names the person who revoked.
     */
    public function test_revoke(): void {
        global $DB, $USER;
        $auditor = $this->getDataGenerator()->create_user();
        $grant = auditors::grant((int) $auditor->id, self::START + DAYSECS);

        $this->assertTrue(auditors::revoke((int) $grant->id));

        $this->assertFalse($this->can_view($auditor));
        $stored = $DB->get_record(auditors::TABLE, ['id' => $grant->id]);
        $this->assertSame(auditors::REASON_REVOKED, $stored->endreason);
        $this->assertEquals($USER->id, $stored->endedby);
        $this->assertFalse(auditors::revoke((int) $grant->id));
        $this->assertFalse(auditors::revoke(0));
    }

    /**
     * A new grant for the same person replaces the old one; the person has one role assignment.
     */
    public function test_new_grant_replaces_the_old_one(): void {
        global $DB;
        $auditor = $this->getDataGenerator()->create_user();
        $old = auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $new = auditors::grant((int) $auditor->id, self::START + 5 * DAYSECS);

        $this->assertSame(auditors::REASON_REPLACED, $DB->get_field(auditors::TABLE, 'endreason', ['id' => $old->id]));
        $this->assertSame(1, $DB->count_records('role_assignments', ['userid' => $auditor->id]));
        $this->assertEquals($new->id, $DB->get_field('role_assignments', 'itemid', ['userid' => $auditor->id]));
        $this->set_time(self::START + 2 * DAYSECS);
        $this->assertSame(0, auditors::expire());
        $this->assertTrue($this->can_view($auditor));
    }

    /**
     * A grant whose role assignment is gone, for example after the deletion of the account, is closed.
     */
    public function test_removed_assignment_closes_the_grant(): void {
        global $DB;
        $auditor = $this->getDataGenerator()->create_user();
        $grant = auditors::grant((int) $auditor->id, self::START + DAYSECS);
        delete_user($auditor);

        $this->assertSame(1, auditors::expire());
        $this->assertSame(auditors::REASON_REMOVED, $DB->get_field(auditors::TABLE, 'endreason', ['id' => $grant->id]));
    }

    /**
     * Unknown, deleted, suspended and guest accounts and dates in the past or too far away are refused.
     */
    public function test_problems(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $suspended = $generator->create_user(['suspended' => 1]);
        $soon = self::START + DAYSECS;

        $this->assertNull(auditors::problem((int) $user->id, $soon));
        $this->assertNull(auditors::problem((int) $user->id, self::START + auditors::MAX_DAYS * DAYSECS));
        $this->assertSame(['auditor:error:usernotfound', null], auditors::problem(0, $soon));
        $this->assertSame(['auditor:error:usernotfound', null], auditors::problem((int) $suspended->id, $soon));
        $this->assertSame(['auditor:error:usernotfound', null], auditors::problem((int) guest_user()->id, $soon));
        $this->assertSame(['auditor:error:expirypast', null], auditors::problem((int) $user->id, self::START));
        $this->assertSame(
            ['auditor:error:expirytoolate', auditors::MAX_DAYS],
            auditors::problem((int) $user->id, self::START + auditors::MAX_DAYS * DAYSECS + 1)
        );

        try {
            auditors::grant((int) $user->id, self::START - 1);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('auditor:error:expirypast', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records(auditors::TABLE));
        $this->assertFalse($this->can_view($user));
    }

    /**
     * Accounts are found by their exact user name, whatever the case; deleted and suspended accounts are not.
     */
    public function test_find_user(): void {
        $generator = $this->getDataGenerator();
        $user = $generator->create_user(['username' => 'anna.auditor']);
        $generator->create_user(['username' => 'sleeping', 'suspended' => 1]);

        $this->assertSame((int) $user->id, auditors::find_user('anna.auditor'));
        $this->assertSame((int) $user->id, auditors::find_user(' Anna.Auditor '));
        $this->assertSame(0, auditors::find_user('anna'));
        $this->assertSame(0, auditors::find_user('sleeping'));
        $this->assertSame(0, auditors::find_user(''));
    }

    /**
     * The form names an unknown account and a date in the past.
     */
    public function test_form_validation(): void {
        $this->getDataGenerator()->create_user(['username' => 'anna.auditor']);
        $form = new \local_ltqaudit\form\auditor_form();

        $this->assertSame([], $form->validation(['username' => 'anna.auditor', 'timeexpires' => self::START + DAYSECS], []));
        $errors = $form->validation(['username' => 'nobody', 'timeexpires' => self::START + DAYSECS], []);
        $this->assertSame(['username'], array_keys($errors));
        $errors = $form->validation(['username' => 'anna.auditor', 'timeexpires' => self::START - 1], []);
        $this->assertSame(['timeexpires'], array_keys($errors));
    }

    /**
     * With the feature key off grants and their end are not written to the security log; the access still ends.
     */
    public function test_feature_off(): void {
        $auditor = $this->getDataGenerator()->create_user();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $this->clear_log();
        compat::override_for_testing(['feature' => false, 'ip' => self::IP]);
        $this->set_time(self::START + DAYSECS);

        $this->assertSame(1, auditors::expire());
        $this->assertFalse($this->can_view($auditor));
        $this->assertCount(0, $this->entries(catalogue::AUDITOR_ENDED));
    }

    /**
     * The uninstallation takes the access from all auditors.
     */
    public function test_uninstall_removes_the_access(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/ltqaudit/db/uninstall.php');
        $auditor = $this->getDataGenerator()->create_user();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);

        $this->assertTrue(xmldb_local_ltqaudit_uninstall());

        $this->assertFalse($DB->record_exists('role_assignments', ['component' => auditors::COMPONENT]));
        $this->assertFalse($this->can_view($auditor));
    }
}
