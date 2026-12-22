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

namespace local_ltqaudit\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqaudit\local\auditors;
use local_ltqaudit\local\catalogue;
use local_ltqaudit\local\report;
use local_ltqaudit\local\seclog;
use local_ltqaudit\tests\audit_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/audit_testcase.php');

/**
 * Tests of the Privacy API: export, pseudonymisation instead of deletion (pattern P5), IP address kept.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends audit_testcase {
    /** @var \stdClass First person. */
    private $alice;

    /** @var \stdClass Second person. */
    private $bob;

    /**
     * Two persons with entries as actor and as affected person.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->alice = $this->getDataGenerator()->create_user();
        $this->bob = $this->getDataGenerator()->create_user();
        $this->clear_log();
        seclog::add(
            '\core\event\role_assigned',
            catalogue::ROLE,
            (int) $this->alice->id,
            (int) $this->bob->id,
            1,
            ['other' => ['component' => '']]
        );
        seclog::add('\core\event\user_loggedin', catalogue::LOGIN, (int) $this->alice->id, 0, 1);
        seclog::add('\core\event\user_loggedin', catalogue::LOGIN, (int) $this->bob->id, 0, 1);
    }

    /**
     * The table and the forwarding are declared.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('local_ltqaudit'))->get_collection();
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertContains(seclog::TABLE, $names);
        $this->assertContains('centrallogging', $names);
        foreach ($items as $item) {
            foreach ($item->get_privacy_fields() as $field => $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'local_ltqaudit'), $string);
            }
            $this->assertTrue(get_string_manager()->string_exists($item->get_summary(), 'local_ltqaudit'));
        }
    }

    /**
     * Contexts and users.
     */
    public function test_contexts_and_users(): void {
        $system = \context_system::instance();
        $this->assertSame([(int) $system->id], array_map(
            'intval',
            provider::get_contexts_for_userid((int) $this->alice->id)->get_contextids()
        ));
        $this->assertSame([(int) $system->id], array_map(
            'intval',
            provider::get_contexts_for_userid((int) $this->bob->id)->get_contextids()
        ));
        $this->assertCount(0, provider::get_contexts_for_userid(999999));

        $userlist = new userlist($system, 'local_ltqaudit');
        provider::get_users_in_context($userlist);
        $ids = $userlist->get_userids();
        sort($ids);
        $this->assertEquals([$this->alice->id, $this->bob->id], $ids);
        $userlist = new userlist(\context_user::instance($this->alice->id), 'local_ltqaudit');
        provider::get_users_in_context($userlist);
        $this->assertCount(0, $userlist);
    }

    /**
     * The export contains the entries as actor and as affected person.
     */
    public function test_export(): void {
        $system = \context_system::instance();
        provider::export_user_data(new approved_contextlist($this->bob, 'local_ltqaudit', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqaudit'),
            get_string('securitylog', 'local_ltqaudit')]);
        $this->assertCount(2, $data->entries);
        $this->assertSame(get_string('privacy:export:affected', 'local_ltqaudit'), $data->entries[0]['role']);
        // QA-AU0.1.0-005: as affected person Bob does not receive the IP address of Alice's request.
        $this->assertNull($data->entries[0]['ip']);
        $this->assertSame(get_string('privacy:export:actor', 'local_ltqaudit'), $data->entries[1]['role']);
        $this->assertSame(self::IP, $data->entries[1]['ip']);
    }

    /**
     * QA-AU0.1.0-001: after a deletion request the id of the person is nowhere in the entries of real core events,
     * neither as actor or affected person nor as object id or account context.
     */
    public function test_pseudonymisation_of_core_events(): void {
        global $DB;
        $carla = $this->getDataGenerator()->create_user();
        $usercontextid = (int) \context_user::instance($carla->id)->id;
        \core\event\user_loggedin::create(['userid' => $carla->id, 'objectid' => $carla->id,
            'other' => ['username' => $carla->username]])->trigger();
        \core\event\user_password_updated::create_from_user($carla)->trigger();
        $this->setUser($carla);
        \tool_mfa\event\user_setup_factor::user_setup_factor_event($carla, 'email')->trigger();
        $this->setAdminUser();
        $this->update_user((object) ['id' => $carla->id, 'suspended' => 1]);
        $before = $DB->get_records_select(
            seclog::TABLE,
            'actorid = :a OR relateduserid = :r',
            ['a' => $carla->id, 'r' => $carla->id]
        );
        $this->assertGreaterThanOrEqual(5, count($before));
        $this->assertNotEmpty(array_filter($before, fn($r) => (int) $r->contextid === $usercontextid));

        provider::delete_data_for_user(new approved_contextlist(
            $carla,
            'local_ltqaudit',
            [\context_system::instance()->id]
        ));

        $ids = array_keys($before);
        [$in, $params] = $DB->get_in_or_equal($ids);
        foreach ($DB->get_records_select(seclog::TABLE, "id {$in}", $params) as $record) {
            $this->assertNotEquals($carla->id, $record->actorid, $record->eventname);
            $this->assertNotEquals($carla->id, $record->relateduserid, $record->eventname);
            $this->assertNotEquals($usercontextid, (int) $record->contextid, $record->eventname);
            $payload = seclog::decode_payload($record->payload);
            $this->assertNotEquals($carla->id, $payload['objectid'] ?? null, $record->eventname);
            $this->assertStringNotContainsString(':' . $carla->id . ',', $record->payload, $record->eventname);
            $this->assertStringNotContainsString(':' . $carla->id . '}', $record->payload, $record->eventname);
            $this->assertMatchesRegularExpression('/^p-[0-9a-f]{16}$/', reset($payload['pseudonym']));
            // The report shows no account any more.
            $this->assertStringNotContainsString('user ' . $carla->id, report::details($payload));
        }
    }

    /**
     * QA-AU0.1.0-001: the context of a deleted account is found through the entries of its creation and deletion.
     */
    public function test_pseudonymisation_after_account_deletion(): void {
        global $DB;
        $dora = $this->getDataGenerator()->create_user();
        $usercontextid = (int) \context_user::instance($dora->id)->id;
        delete_user($DB->get_record('user', ['id' => $dora->id]));
        // The core keeps the context of a deleted account until the context cleanup task removes it.
        \context_helper::delete_instance(CONTEXT_USER, (int) $dora->id);
        \context_helper::reset_caches();
        $this->assertFalse(\context_user::instance($dora->id, IGNORE_MISSING));
        provider::pseudonymise((int) $dora->id);
        $this->assertSame(0, $DB->count_records(seclog::TABLE, ['contextid' => $usercontextid]));
        $this->assertSame(0, $DB->count_records(seclog::TABLE, ['relateduserid' => $dora->id]));
    }

    /**
     * A deletion request pseudonymises: references are 0, one pseudonym links the entries of the person, the IP
     * address and the entries of other persons stay.
     */
    public function test_delete_for_user_pseudonymises(): void {
        global $DB;
        $system = \context_system::instance();
        provider::delete_data_for_user(new approved_contextlist($this->alice, 'local_ltqaudit', [$system->id]));
        $this->assertSame(3, $DB->count_records(seclog::TABLE));
        $this->assertSame(0, $DB->count_records(seclog::TABLE, ['actorid' => $this->alice->id]));
        $records = array_values($DB->get_records(seclog::TABLE, null, 'id ASC'));
        $first = seclog::decode_payload($records[0]->payload);
        $second = seclog::decode_payload($records[1]->payload);
        $this->assertMatchesRegularExpression('/^p-[0-9a-f]{16}$/', $first['pseudonym']['actor']);
        $this->assertSame($first['pseudonym']['actor'], $second['pseudonym']['actor']);
        $this->assertEquals($this->bob->id, $records[0]->relateduserid);
        $this->assertSame(['component' => ''], $first['other']);
        $this->assertSame(self::IP, $records[0]->ip);
        $this->assertEquals($this->bob->id, $records[2]->actorid);
        $this->assertCount(0, provider::get_contexts_for_userid((int) $this->alice->id));
        $this->assertStringNotContainsString((string) $this->alice->id . ',', json_encode($first['pseudonym']));
    }

    /**
     * Deletion for several persons and for all persons of the system context.
     */
    public function test_delete_for_users_and_context(): void {
        global $DB;
        $system = \context_system::instance();
        provider::delete_data_for_users(new approved_userlist($system, 'local_ltqaudit', [$this->bob->id]));
        $record = $DB->get_record(seclog::TABLE, ['eventname' => '\core\event\role_assigned']);
        $this->assertEquals(0, $record->relateduserid);
        $this->assertEquals($this->alice->id, $record->actorid);
        $this->assertArrayHasKey('related', seclog::decode_payload($record->payload)['pseudonym']);

        provider::delete_data_for_all_users_in_context(\context_user::instance($this->alice->id));
        $this->assertTrue($DB->record_exists(seclog::TABLE, ['actorid' => $this->alice->id]));
        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame(0, $DB->count_records_select(seclog::TABLE, 'actorid > 0 OR relateduserid > 0'));
        $this->assertSame(3, $DB->count_records(seclog::TABLE));
    }

    /**
     * Grants of the auditor role (US-E25-001) are declared, found and exported for the auditor and for the person
     * who granted the access. A deletion ends an active access and keeps the grant without the person.
     */
    public function test_auditor_grants(): void {
        global $DB;
        $system = \context_system::instance();
        $carol = $this->getDataGenerator()->create_user();
        $dave = $this->getDataGenerator()->create_user();
        $this->setUser($carol);
        $grant = auditors::grant((int) $dave->id, self::START + DAYSECS);
        $this->setAdminUser();

        $items = provider::get_metadata(new collection('local_ltqaudit'))->get_collection();
        $this->assertContains(auditors::TABLE, array_map(fn($item) => $item->get_name(), $items));
        $userlist = new userlist($system, 'local_ltqaudit');
        provider::get_users_in_context($userlist);
        $this->assertContains((int) $carol->id, array_map('intval', $userlist->get_userids()));
        $this->assertContains((int) $dave->id, array_map('intval', $userlist->get_userids()));
        $DB->delete_records(seclog::TABLE);
        $this->assertCount(1, provider::get_contexts_for_userid((int) $carol->id));
        $this->assertCount(1, provider::get_contexts_for_userid((int) $dave->id));

        $path = [get_string('pluginname', 'local_ltqaudit'), get_string('auditors', 'local_ltqaudit')];
        provider::export_user_data(new approved_contextlist($dave, 'local_ltqaudit', [$system->id]));
        $data = writer::with_context($system)->get_data($path);
        $this->assertCount(1, $data->grants);
        $this->assertSame(get_string('yes'), $data->grants[0]['auditor']);
        $this->assertSame(get_string('no'), $data->grants[0]['grantedbyyou']);
        $this->assertNull($data->grants[0]['ended']);
        writer::reset();
        provider::export_user_data(new approved_contextlist($carol, 'local_ltqaudit', [$system->id]));
        $data = writer::with_context($system)->get_data($path);
        $this->assertSame(get_string('yes'), $data->grants[0]['grantedbyyou']);
        $this->assertSame(get_string('no'), $data->grants[0]['auditor']);

        provider::delete_data_for_user(new approved_contextlist($dave, 'local_ltqaudit', [$system->id]));
        $stored = $DB->get_record(auditors::TABLE, ['id' => $grant->id]);
        $this->assertEquals(0, $stored->userid);
        $this->assertEquals($carol->id, $stored->grantedby);
        $this->assertSame(auditors::REASON_REVOKED, $stored->endreason);
        $this->assertFalse(has_capability(auditors::VIEW, $system, $dave));
        $this->assertSame(0, $DB->count_records_select(
            seclog::TABLE,
            'actorid = :actor OR relateduserid = :related',
            ['actor' => $dave->id, 'related' => $dave->id]
        ));
        $this->assertCount(0, provider::get_contexts_for_userid((int) $dave->id));

        provider::delete_data_for_users(new approved_userlist($system, 'local_ltqaudit', [(int) $carol->id]));
        $this->assertEquals(0, $DB->get_field(auditors::TABLE, 'grantedby', ['id' => $grant->id]));
        $this->assertSame(1, $DB->count_records(auditors::TABLE));
    }
}
