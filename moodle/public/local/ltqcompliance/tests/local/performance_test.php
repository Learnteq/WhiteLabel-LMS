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
 * Load test of the recalculation with 1000 persons and 10 rules: duration and number of queries of the first run
 * and of the steady state.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(sync::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(evaluator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(deadlines::class)]
final class performance_test extends compliance_testcase {
    /** @var int Number of persons. */
    private const PERSONS = 1000;

    /** @var int Number of rules. */
    private const RULES = 10;

    /**
     * Recalculation of 1000 persons by 10 rules: every rule matches all persons of one of two departments; the
     * steady state needs a constant number of queries per rule, independent of the number of persons; marking all
     * assignments as overdue needs a bounded number of queries per assignment.
     */
    public function test_sync_1000_persons_10_rules(): void {
        global $DB, $CFG;
        $users = [];
        for ($i = 0; $i < self::PERSONS; $i++) {
            $users[] = [
                'auth' => 'manual', 'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id,
                'username' => 'perf' . $i, 'firstname' => 'Perf', 'lastname' => (string) $i,
                'email' => 'perf' . $i . '@example.com', 'department' => $i % 2 ? 'Laboratory' : 'Production',
                'timecreated' => self::START, 'timemodified' => self::START,
            ];
        }
        $DB->insert_records('user', $users);
        for ($r = 0; $r < self::RULES; $r++) {
            [$course] = $this->create_course_with_activity();
            $this->create_rule((int) $course->id, ['name' => 'Training ' . $r], [
                (object) ['groupno' => 1, 'source' => 'profile', 'field' => 'department', 'operator' => 'in',
                    'value' => $r % 2 ? 'Laboratory' : 'Laboratory,Production'],
            ]);
        }

        $queries = $DB->perf_get_queries();
        $start = microtime(true);
        $stats = sync::sync_all();
        $first = microtime(true) - $start;
        $firstqueries = $DB->perf_get_queries() - $queries;
        $expected = (int) (self::RULES / 2 * self::PERSONS + self::RULES / 2 * self::PERSONS / 2);
        $this->assertSame($expected, $stats['created']);
        $this->assertSame($expected, $DB->count_records(assignment::TABLE));

        $queries = $DB->perf_get_queries();
        $start = microtime(true);
        $stats = sync::sync_all();
        $steady = microtime(true) - $start;
        $steadyqueries = $DB->perf_get_queries() - $queries;
        $this->assertSame(0, $stats['created'] + $stats['withdrawn'] + $stats['enrolled']);
        // Per rule: evaluation, latest cycles, enrolments, the check of the course and the lock of the rule.
        $this->assertLessThanOrEqual(self::RULES * 7 + 5, $steadyqueries);

        $queries = $DB->perf_get_queries();
        $start = microtime(true);
        $this->assertSame(0, deadlines::process()['overdue']);
        $this->assertLessThanOrEqual(10, $DB->perf_get_queries() - $queries);

        $this->set_time(self::START + 31 * DAYSECS);
        $queries = $DB->perf_get_queries();
        $start = microtime(true);
        $this->assertSame($expected, deadlines::process()['overdue']);
        $deadlines = microtime(true) - $start;
        $deadlinequeries = $DB->perf_get_queries() - $queries;
        $this->assertLessThanOrEqual($expected * 5 + 20, $deadlinequeries);

        if (getenv('LTQ_PERF_REPORT')) {
            fwrite(STDERR, sprintf(
                "\nltqcompliance performance: %d assignments; first run %.2f s, %d queries; "
                . "steady state %.3f s, %d queries; all overdue %.2f s, %d queries\n",
                $expected,
                $first,
                $firstqueries,
                $steady,
                $steadyqueries,
                $deadlines,
                $deadlinequeries
            ));
        }
    }
}
