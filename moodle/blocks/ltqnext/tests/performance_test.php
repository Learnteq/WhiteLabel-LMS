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

namespace block_ltqnext;

use block_ltqnext\local\finder;
use block_ltqnext\local\store;
use block_ltqnext\tests\next_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/next_testcase.php');

/**
 * Performance budget: the number of queries of the dashboard does not grow with the number of courses.
 *
 * A person in 50 courses with 500 activities (10 per course, three of them assignments with a deadline, some
 * completed and visited; the pages form a learning path with access restrictions on the completion of the previous
 * page and on a date, as typical courses have them) needs no more queries than a person in 5 of these courses.
 * Measured without the cache of the block and with the course caches of the core filled, as on a running site. With
 * the environment variable BLOCK_LTQNEXT_PERF set, the test prints the numbers. Only activities with restrictions on
 * groups, groupings or user profile fields need one check of the core per activity (see finder::counts_for_progress()).
 *
 * The log volume of other participants does not change the number or the cost of the query for the last visits.
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(finder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(store::class)]
final class performance_test extends next_testcase {
    /** @var int Number of courses of the large set. */
    private const COURSES = 50;

    /** @var int Activities per course. */
    private const ACTIVITIES = 10;

    /** @var int Assignments with a deadline per course (part of the activities). */
    private const DEADLINES = 3;

    /**
     * Queries and time of a call.
     *
     * @param callable $call Call.
     * @return array Queries and milliseconds.
     */
    private function measure(callable $call): array {
        global $DB;
        $queries = $DB->perf_get_queries();
        $start = microtime(true);
        $call();
        return [$DB->perf_get_queries() - $queries, (microtime(true) - $start) * 1000];
    }

    /**
     * The last visit is read with one query whose cost does not depend on the log entries of other participants of
     * the courses: 20000 log entries of 200 other persons in the same courses do not change the result or the number
     * of queries.
     */
    public function test_last_visit_with_large_log(): void {
        global $DB;
        $courses = [];
        $pages = [];
        for ($i = 0; $i < 4; $i++) {
            $courses[$i] = $this->create_course();
            for ($j = 0; $j < 5; $j++) {
                $pages[$i][$j] = $this->create_page($courses[$i], "Page {$i}.{$j}");
            }
        }
        $user = $this->create_learner($courses);
        $this->visit($pages[0][3], $user, self::NOW - 100);
        $this->visit($pages[1][1], $user, self::NOW - 50);
        $template = $DB->get_record('logstore_standard_log', ['userid' => $user->id], '*', IGNORE_MULTIPLE);
        unset($template->id);
        $rows = [];
        for ($n = 0; $n < 20000; $n++) {
            $page = $pages[$n % 4][$n % 5];
            $row = clone($template);
            $row->userid = 1000000 + $n % 200;
            $row->courseid = $page->course;
            $row->contextinstanceid = $page->cmid;
            $row->contextid = \context_module::instance($page->cmid)->id;
            $row->timecreated = self::NOW - $n;
            $rows[] = $row;
        }
        $DB->insert_records('logstore_standard_log', $rows);
        $this->setUser($user);
        $courseids = array_map(fn(\stdClass $course): int => (int) $course->id, $courses);
        // The first call loads the log store and the course structures.
        finder::last_views($courseids);
        [$queries, $time] = $this->measure(fn() => finder::last_views($courseids));
        $this->assertSame(1, $queries);
        $this->assertSame(
            [(int) $courses[0]->id => (int) $pages[0][3]->cmid, (int) $courses[1]->id => (int) $pages[1][1]->cmid],
            finder::last_views($courseids)
        );
        if (getenv('BLOCK_LTQNEXT_PERF')) {
            fwrite(STDERR, sprintf("\nlast visits with 20000 foreign log entries: %d query, %.1f ms\n", $queries, $time));
        }
    }

    /**
     * Number of queries for 50 courses and 500 activities is not higher than for 5 courses.
     */
    public function test_queries_do_not_grow_with_courses(): void {
        $courses = [];
        $modules = [];
        for ($i = 0; $i < self::COURSES; $i++) {
            $course = $this->create_course(['fullname' => sprintf('Course %02d', $i)]);
            $courses[] = $course;
            for ($j = 0; $j < self::ACTIVITIES - self::DEADLINES; $j++) {
                $record = ['section' => 1 + $j % 2];
                if ($j > 0) {
                    // Learning path: each page needs the previous one, every third page also a date.
                    $previous = $modules[$i][$j - 1]->cmid;
                    $conditions = [\availability_completion\condition::get_json($previous, COMPLETION_COMPLETE)];
                    if ($j % 3 === 0) {
                        $conditions[] = \availability_date\condition::get_json(
                            \availability_date\condition::DIRECTION_FROM,
                            self::NOW - DAYSECS
                        );
                    }
                    $record['availability'] = json_encode(\core_availability\tree::get_root_json($conditions));
                }
                $modules[$i][] = $this->create_page($course, "Page {$i}.{$j}", $record);
            }
            for ($k = 0; $k < self::DEADLINES; $k++) {
                $due = self::NOW + ($i * self::DEADLINES + $k + 1) * HOURSECS;
                $this->create_assign($course, "Assignment {$i}.{$k}", $due, ['section' => 3]);
            }
        }
        $small = $this->create_learner(array_slice($courses, 0, 5));
        $large = $this->create_learner($courses);
        foreach ([$small, $large] as $user) {
            foreach ([0, 1, 2, 3, 4] as $i) {
                $this->complete($modules[$i][0], $user);
                $this->visit($modules[$i][1], $user);
            }
        }
        for ($i = 5; $i < self::COURSES; $i++) {
            $this->complete($modules[$i][0], $large);
            $this->visit($modules[$i][2], $large);
        }

        $results = [];
        foreach (['small' => $small, 'large' => $large] as $key => $user) {
            $this->setUser($user);
            // Fill the course caches of the core as a running site has them.
            store::dashboard();
            store::purge();
            get_fast_modinfo(0, 0, true);
            [$queries, $time] = $this->measure(fn() => store::dashboard());
            [$warmqueries, $warmtime] = $this->measure(fn() => store::dashboard());
            // After a visit of an activity only the point where to continue is computed again.
            store::invalidate_visits((int) $user->id);
            get_fast_modinfo(0, 0, true);
            [$visitqueries, $visittime] = $this->measure(fn() => store::dashboard());
            $results[$key] = ['queries' => $queries, 'time' => $time, 'warmqueries' => $warmqueries, 'warmtime' => $warmtime,
                'visitqueries' => $visitqueries, 'visittime' => $visittime, 'items' => count(store::dashboard()['items'])];
        }

        // Both see the same deadlines (limited by finder::EVENT_LIMIT) and one entry to continue per course.
        $this->assertSame(finder::EVENT_LIMIT + 5, $results['small']['items']);
        $this->assertSame(finder::EVENT_LIMIT + self::COURSES, $results['large']['items']);
        $this->assertLessThanOrEqual($results['small']['queries'], $results['large']['queries']);
        $this->assertLessThanOrEqual($results['small']['warmqueries'], $results['large']['warmqueries']);
        $this->assertLessThanOrEqual($results['small']['visitqueries'], $results['large']['visitqueries']);
        $this->assertLessThan($results['large']['queries'], $results['large']['visitqueries']);
        $this->assertLessThan($results['large']['visitqueries'], $results['large']['warmqueries']);

        if (getenv('BLOCK_LTQNEXT_PERF')) {
            foreach ($results as $key => $result) {
                fwrite(STDERR, sprintf(
                    "\n%s: %d queries, %.1f ms without block cache; %d queries, %.1f ms after a visit; "
                    . "%d queries, %.1f ms with cache; %d entries",
                    $key,
                    $result['queries'],
                    $result['time'],
                    $result['visitqueries'],
                    $result['visittime'],
                    $result['warmqueries'],
                    $result['warmtime'],
                    $result['items']
                ));
            }
            fwrite(STDERR, "\n");
        }
    }
}
