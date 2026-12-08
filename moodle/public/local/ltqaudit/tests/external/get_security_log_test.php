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

namespace local_ltqaudit\external;

use core_external\external_api;
use local_ltqaudit\local\catalogue;
use local_ltqaudit\local\compat;
use local_ltqaudit\local\seclog;
use local_ltqaudit\tests\audit_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/audit_testcase.php');

/**
 * Tests of the web service local_ltqaudit_get_security_log.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_security_log::class)]
final class get_security_log_test extends audit_testcase {
    /**
     * Call the function like the web service layer does. The record of the read itself is removed afterwards, so
     * that the totals of the next call stay comparable (test_read_is_logged() checks the record).
     *
     * @param array $args Arguments.
     * @return array
     */
    private function call(array $args = []): array {
        global $DB;
        $result = get_security_log::execute(...$args);
        $DB->delete_records(seclog::TABLE, ['eventname' => catalogue::LOG_READ]);
        return external_api::clean_returnvalue(get_security_log::execute_returns(), $result);
    }

    /**
     * QA-AU0.1.0-007: each read is recorded in category export after the search, with numbers and kinds of filter but
     * without the filter values; the next incremental read returns the record of the previous one.
     */
    public function test_read_is_logged(): void {
        global $USER;
        $user = $this->getDataGenerator()->create_user();
        $this->clear_log();
        $first = seclog::add('\core\event\user_loggedin', catalogue::LOGIN, (int) $user->id, 0, 1);
        $result = external_api::clean_returnvalue(
            get_security_log::execute_returns(),
            get_security_log::execute('', (int) $user->id, 0, 0, 0, 0, 10)
        );
        $this->assertSame(1, $result['total']);
        $reads = $this->entries(catalogue::LOG_READ);
        $this->assertCount(1, $reads);
        $this->assertSame(catalogue::EXPORT, $reads[0]->category);
        $this->assertEquals($USER->id, $reads[0]->actorid);
        $other = seclog::decode_payload($reads[0]->payload)['other'];
        $this->assertSame(1, $other['count']);
        $this->assertSame(1, $other['total']);
        $this->assertTrue($other['userfilter']);
        $this->assertArrayNotHasKey('userid', $other);
        $this->assertStringNotContainsString('"' . $user->id . '"', $reads[0]->payload);

        $result = external_api::clean_returnvalue(
            get_security_log::execute_returns(),
            get_security_log::execute('', 0, 0, 0, (int) $first->id)
        );
        $this->assertSame(1, $result['total']);
        $this->assertSame(catalogue::LOG_READ, $result['items'][0]['eventname']);
    }

    /**
     * Pages, filters and the incremental download.
     */
    public function test_read(): void {
        $ids = [];
        for ($i = 0; $i < 5; $i++) {
            $ids[] = (int) seclog::add(
                '\core\event\user_loggedin',
                $i % 2 ? catalogue::ROLE : catalogue::LOGIN,
                2,
                $i,
                1,
                [],
                self::START + $i
            )->id;
        }
        $result = $this->call(['perpage' => 2]);
        $this->assertSame(5, $result['total']);
        $this->assertCount(2, $result['items']);
        $this->assertSame($ids[4], $result['items'][0]['id']);
        $this->assertSame('1.0.0', json_decode($result['items'][0]['payload'], true)['schemaVersion']);
        $this->assertSame(self::IP, $result['items'][0]['ip']);

        $result = $this->call(['category' => 'role']);
        $this->assertSame(2, $result['total']);
        $result = $this->call(['userid' => 3]);
        $this->assertSame(1, $result['total']);
        $result = $this->call(['sinceid' => $ids[2], 'perpage' => 1]);
        $this->assertSame(2, $result['total']);
        $this->assertSame($ids[3], $result['items'][0]['id']);
        $result = $this->call(['perpage' => 100000, 'page' => -3]);
        $this->assertCount(5, $result['items']);
        $result = $this->call(['timefrom' => self::START + 3]);
        $this->assertSame(2, $result['total']);
    }

    /**
     * An unknown category is rejected.
     */
    public function test_invalid_category(): void {
        $this->expectException(\invalid_parameter_exception::class);
        $this->call(['category' => 'nothing']);
    }

    /**
     * Without the capability the call is refused; a manager does not have it by default.
     */
    public function test_capability_required(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $managerroleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($managerroleid, $user->id, \context_system::instance()->id);
        $this->setUser($user);
        $this->expectException(\required_capability_exception::class);
        $this->call();
    }

    /**
     * With the feature key off the function returns the error featuredisabled (ADR-0013).
     */
    public function test_feature_off(): void {
        compat::override_for_testing(['feature' => false]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqaudit'));
        $this->call();
    }
}
