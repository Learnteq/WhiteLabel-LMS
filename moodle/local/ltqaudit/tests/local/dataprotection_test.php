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
use tool_dataprivacy\api;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/audit_testcase.php');

/**
 * Tests of the data protection evidence (US-E25-004).
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(dataprotection::class)]
final class dataprotection_test extends audit_testcase {
    /**
     * Store a data request with fixed times (the persistent of the core would set them itself).
     *
     * @param int $status Status.
     * @param int $age Seconds from the receipt to now.
     * @param int $duration Seconds from the receipt to the last change.
     * @return int Id.
     */
    private function add_request(int $status, int $age, int $duration): int {
        global $DB;
        return (int) $DB->insert_record('tool_dataprivacy_request', (object) [
            'type' => api::DATAREQUEST_TYPE_EXPORT,
            'status' => $status,
            'timecreated' => self::START - $age,
            'timemodified' => self::START - $age + $duration,
        ]);
    }

    /**
     * Completion, days and the mark above 30 days for finished, open and expired requests (AK1).
     */
    public function test_requests(): void {
        $intime = $this->add_request(api::DATAREQUEST_STATUS_COMPLETE, 100 * DAYSECS, 30 * DAYSECS);
        $late = $this->add_request(api::DATAREQUEST_STATUS_REJECTED, 99 * DAYSECS, 30 * DAYSECS + 1);
        $expiredlate = $this->add_request(api::DATAREQUEST_STATUS_EXPIRED, 98 * DAYSECS, 40 * DAYSECS);
        $expiredintime = $this->add_request(api::DATAREQUEST_STATUS_EXPIRED, 97 * DAYSECS, 9 * DAYSECS);
        $open = $this->add_request(api::DATAREQUEST_STATUS_AWAITING_APPROVAL, 31 * DAYSECS, 0);

        [$total, $items] = dataprotection::requests();

        $this->assertSame(5, $total);
        $this->assertSame([$open, $expiredintime, $expiredlate, $late, $intime], array_column($items, 'id'));
        $byid = array_column($items, null, 'id');
        $this->assertSame(30, $byid[$intime]->days);
        $this->assertFalse($byid[$intime]->overdue);
        $this->assertSame(self::START - 70 * DAYSECS, $byid[$intime]->timecompleted);
        $this->assertSame(31, $byid[$late]->days);
        $this->assertTrue($byid[$late]->overdue);
        $this->assertNull($byid[$expiredlate]->timecompleted);
        $this->assertNull($byid[$expiredlate]->days);
        $this->assertNull($byid[$expiredlate]->overdue);
        $this->assertNull($byid[$expiredintime]->days);
        $this->assertFalse($byid[$expiredintime]->overdue);
        $this->assertTrue($byid[$open]->open);
        $this->assertNull($byid[$open]->timecompleted);
        $this->assertSame(31, $byid[$open]->days);
        $this->assertTrue($byid[$open]->overdue);

        [$total, $items] = dataprotection::requests(4, 2);
        $this->assertSame(5, $total);
        $this->assertSame([$intime], array_column($items, 'id'));
    }

    /**
     * Every version with its state and only the given acceptances are counted (AK2, without a period of validity,
     * which the core does not store).
     */
    public function test_policy_versions(): void {
        global $DB;
        $policyid = $DB->insert_record('tool_policy', (object) ['sortorder' => 1]);
        $version = fn(int $created, int $archived): int => (int) $DB->insert_record('tool_policy_versions', (object) [
            'name' => 'Privacy', 'type' => 1, 'audience' => 0, 'archived' => $archived, 'usermodified' => 2,
            'timecreated' => $created, 'timemodified' => $created, 'policyid' => $policyid, 'agreementstyle' => 0,
            'optional' => 0, 'revision' => (string) $created, 'summary' => '', 'summaryformat' => 1, 'content' => '',
            'contentformat' => 1,
        ]);
        $old = $version(100, 1);
        $current = $version(200, 0);
        $draft = $version(300, 0);
        $DB->set_field('tool_policy', 'currentversionid', $current, ['id' => $policyid]);
        foreach ([[$old, 11, 1, 150], [$old, 12, 1, 160], [$old, 13, 0, 170], [$current, 11, 1, 250]] as $row) {
            [$versionid, $userid, $status, $time] = $row;
            $DB->insert_record('tool_policy_acceptances', (object) [
                'policyversionid' => $versionid, 'userid' => $userid, 'status' => $status, 'lang' => 'en',
                'usermodified' => $userid, 'timecreated' => $time, 'timemodified' => $time,
            ]);
        }

        $items = dataprotection::policy_versions();

        $this->assertSame([$draft, $current, $old], array_column($items, 'id'));
        $this->assertSame(['draft', 'active', 'archived'], array_column($items, 'state'));
        $this->assertSame([0, 1, 2], array_column($items, 'acceptances'));
        $this->assertNull($items[0]->firstaccepted);
        $this->assertSame(150, $items[2]->firstaccepted);
        $this->assertSame(160, $items[2]->lastaccepted);
    }

    /**
     * Every installed plugin is listed with its state, the ones without provider first (AK3).
     */
    public function test_privacy_providers(): void {
        $providers = dataprotection::privacy_providers();

        $expected = 0;
        foreach (array_keys(\core_component::get_plugin_types()) as $type) {
            $expected += count(\core_component::get_plugin_list($type));
        }
        $this->assertCount($expected, $providers);
        $this->assertTrue($providers['local_ltqaudit']);
        $this->assertTrue($providers['tool_dataprivacy']);
        $states = array_values($providers);
        $sorted = $states;
        sort($sorted);
        $this->assertSame($sorted, $states);
    }

    /**
     * The missing providers come first, each group ordered by component (AK3).
     */
    public function test_missing_first(): void {
        $sorted = dataprotection::missing_first(['mod_b' => true, 'tool_z' => false, 'mod_a' => true, 'block_y' => false]);

        $this->assertSame(['block_y' => false, 'tool_z' => false, 'mod_a' => true, 'mod_b' => true], $sorted);
    }

    /**
     * An auditor with a grant may read the report and the view is recorded; a person without the right and an auditor
     * whose date is reached may not, and nothing is recorded for them (US-E25-001 AK2 and AK3). The steps repeat those
     * of dataprotection.php: end an expired access, check the capability, record the view.
     */
    public function test_access_and_view_record(): void {
        $auditor = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $this->clear_log();
        $open = function (\stdClass $user): bool {
            $this->setUser($user);
            auditors::expire((int) $user->id);
            $may = has_capability(auditors::VIEW, \context_system::instance());
            dataprotection::record_view('policies', 2, 2, 0);
            return $may;
        };

        $this->assertFalse($open($other));
        $this->assertCount(0, $this->entries(catalogue::DATAPROTECTION_VIEWED));

        $this->assertTrue($open($auditor));
        $entries = $this->entries(catalogue::DATAPROTECTION_VIEWED);
        $this->assertCount(1, $entries);
        $this->assertEquals($auditor->id, $entries[0]->actorid);
        $this->assertSame(
            ['view' => 'dataprotection', 'kind' => 'policies', 'count' => 2, 'total' => 2, 'page' => 0],
            seclog::decode_payload($entries[0]->payload)['other']
        );
        $this->assertCount(0, $this->entries(catalogue::LOG_VIEWED));

        $this->set_time(self::START + DAYSECS);
        $this->assertFalse($open($auditor));
        $this->assertCount(1, $this->entries(catalogue::DATAPROTECTION_VIEWED));
    }

    /**
     * With the feature key off no view is recorded.
     */
    public function test_view_record_with_feature_off(): void {
        $auditor = $this->getDataGenerator()->create_user();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $this->clear_log();
        compat::override_for_testing(['feature' => false, 'ip' => self::IP]);
        $this->setUser($auditor);

        dataprotection::record_view('requests', 0, 0, 0);

        $this->assertCount(0, $this->entries(catalogue::DATAPROTECTION_VIEWED));
    }

    /**
     * The auditor texts name the data protection evidence, also in the description of an existing role after the
     * upgrade step.
     */
    public function test_auditor_texts(): void {
        global $DB;
        $a = (object) ['name' => 'Anna', 'date' => 'today'];
        foreach (['auditor:granted', 'auditor:intro', 'role:description'] as $identifier) {
            $this->assertStringContainsString('data protection evidence', get_string($identifier, 'local_ltqaudit', $a));
        }
        $DB->set_field('role', 'description', 'Old text', ['shortname' => auditors::ROLE]);

        auditors::update_role_description();

        $this->assertSame(
            get_string('role:description', 'local_ltqaudit'),
            $DB->get_field('role', 'description', ['shortname' => auditors::ROLE])
        );
    }

    /**
     * The core tools whose tables are read are declared as dependencies.
     */
    public function test_dependencies(): void {
        $dependencies = \core_plugin_manager::instance()->get_plugin_info('local_ltqaudit')->dependencies;

        $this->assertArrayHasKey('tool_dataprivacy', $dependencies);
        $this->assertArrayHasKey('tool_policy', $dependencies);
    }
}
