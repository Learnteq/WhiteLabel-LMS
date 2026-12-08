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

namespace local_ltqteamview\api;

use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/teamview_testcase.php');

/**
 * Performance of the synchronisation: 1000 persons and 50 line managers. The steady state reads a bounded number of
 * queries (at most 20, independent of the number of persons) and writes nothing.
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(relations::class)]
final class performance_test extends teamview_testcase {
    /** @var int Number of persons. */
    private const PERSONS = 1000;

    /** @var int Number of line managers. */
    private const MANAGERS = 50;

    /**
     * First run assigns every person, the second run reads at most 20 queries and writes nothing.
     */
    public function test_sync_of_1000_persons(): void {
        global $DB;
        $fieldid = (int) $DB->get_field('user_info_field', 'id', ['shortname' => self::FIELD]);
        $now = time();
        $managers = [];
        for ($i = 1; $i <= self::MANAGERS; $i++) {
            $managers[] = $DB->insert_record('user', (object) ['username' => 'boss' . $i, 'auth' => 'manual',
                'confirmed' => 1, 'mnethostid' => 1, 'firstname' => 'Boss', 'lastname' => (string) $i,
                'email' => "boss{$i}@example.com", 'timecreated' => $now]);
        }
        $data = [];
        for ($i = 1; $i <= self::PERSONS; $i++) {
            $userid = $DB->insert_record('user', (object) ['username' => 'person' . $i, 'auth' => 'manual',
                'confirmed' => 1, 'mnethostid' => 1, 'firstname' => 'Person', 'lastname' => (string) $i,
                'email' => "person{$i}@example.com", 'timecreated' => $now]);
            $data[] = (object) ['userid' => $userid, 'fieldid' => $fieldid, 'data' => 'boss' . (($i % self::MANAGERS) + 1),
                'dataformat' => 0];
        }
        $DB->insert_records('user_info_data', $data);

        $start = microtime(true);
        $stats = relations::derive_all();
        $first = microtime(true) - $start;
        $this->assertSame(self::PERSONS, $stats['added']);
        $this->assertCount(self::PERSONS / self::MANAGERS, relations::members_of((int) $managers[0]));

        $reads = $DB->perf_get_reads();
        $writes = $DB->perf_get_writes();
        $start = microtime(true);
        $stats = relations::derive_all();
        $second = microtime(true) - $start;
        $this->assertSame(0, $stats['added'] + $stats['removed']);
        $this->assertSame(self::PERSONS, $stats['persons']);
        $this->assertLessThanOrEqual(20, $DB->perf_get_reads() - $reads);
        $this->assertSame(0, $DB->perf_get_writes() - $writes);
        $this->assertLessThan(10.0, $second, "Steady state took {$second} s (first run {$first} s).");
    }
}
