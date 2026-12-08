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
 * Performance: logging adds a bounded number of queries per event, independent of the size of the log, an ordinary
 * profile change adds none, and a large backlog is deleted in batches.
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(seclog::class)]
final class performance_test extends audit_testcase {
    /**
     * One write per logged event and at most two reads (feature key of the console with its caches warm), also with
     * 20000 entries in the log; with the real control console instead of a test override.
     */
    public function test_bounded_queries_per_event(): void {
        global $DB;
        compat::override_for_testing(['ip' => self::IP]);
        $this->assertTrue(compat::feature_enabled());
        $rows = [];
        for ($i = 0; $i < 20000; $i++) {
            $rows[] = ['eventname' => '\core\event\user_loggedin', 'category' => 'login', 'actorid' => 2,
                'relateduserid' => 0, 'contextid' => 1, 'ip' => self::IP, 'payload' => '{}', 'timecreated' => self::START];
        }
        $DB->insert_records(seclog::TABLE, $rows);
        $user = $this->getDataGenerator()->create_user();
        $event = fn() => \core\event\user_loggedout::create(['userid' => $user->id, 'objectid' => $user->id,
            'other' => ['sessionid' => 'x']]);
        $event()->trigger();

        $reads = $DB->perf_get_reads();
        $writes = $DB->perf_get_writes();
        for ($i = 0; $i < 10; $i++) {
            $event()->trigger();
        }
        $this->assertSame(10, $DB->perf_get_writes() - $writes);
        $this->assertLessThanOrEqual(20, $DB->perf_get_reads() - $reads);
        $this->assertSame(20012, $DB->count_records(seclog::TABLE));
    }

    /**
     * QA-AU0.1.0-002: a backlog of more than 65535 entries (the parameter limit of PostgreSQL) is deleted completely
     * in one run, in batches of seclog::PURGE_BATCH.
     */
    public function test_purge_of_a_large_backlog(): void {
        global $DB;
        $rows = [];
        for ($i = 0; $i < 70000; $i++) {
            $rows[] = ['eventname' => '\core\event\user_loggedin', 'category' => 'login', 'actorid' => 2,
                'relateduserid' => 0, 'contextid' => 1, 'ip' => self::IP, 'payload' => '{}', 'timecreated' => 1000];
        }
        $DB->insert_records(seclog::TABLE, $rows);
        $this->assertSame(70000, seclog::purge());
        $this->assertSame(0, $DB->count_records(seclog::TABLE));
        $run = $DB->get_record(seclog::PURGE_TABLE, ['category' => seclog::RETENTION_CATEGORY], '*', MUST_EXIST);
        $this->assertSame('done', $run->status);
        $this->assertEquals(70000, $run->deleted);
    }

    /**
     * A profile change without a change of the suspension costs no query of the plugin.
     */
    public function test_profile_change_costs_nothing(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $event = \core\event\user_updated::create_from_userid($user->id);
        $reads = $DB->perf_get_reads();
        $writes = $DB->perf_get_writes();
        observer::user_updated($event);
        $this->assertSame(0, $DB->perf_get_reads() - $reads);
        $this->assertSame(0, $DB->perf_get_writes() - $writes);
    }
}
