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

namespace local_ltqfeedback;

use local_ltqfeedback\local\finder;
use local_ltqfeedback\local\listing;
use local_ltqfeedback\tests\feedback_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/feedback_testcase.php');

/**
 * Performance budget: the number of queries does not grow with the number of grades, and with the number of courses
 * only by the one query per course that the core needs for the course structure.
 *
 * A participant in 50 courses with 500 grades (per course four assignments with feedback comment, one of them with a
 * feedback file, one graded forum and five manual grade items with feedback) is compared with a participant in 5 of
 * these courses with 50 grades. Measured as a new request: the application caches of the core are filled, as on a
 * running site, the caches of the request and the loaded contexts are empty. With the environment variable
 * LOCAL_LTQFEEDBACK_PERF set, the test prints the numbers.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(finder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(listing::class)]
final class performance_test extends feedback_testcase {
    /** @var int Number of courses of the large set. */
    private const COURSES = 50;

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
     * Forget what a request keeps in memory: loaded contexts, capabilities of the request and request caches.
     *
     * @return void
     */
    private function new_request(): void {
        accesslib_clear_all_caches(false);
        \context_helper::reset_caches();
        \cache::make('local_ltqconsole', 'resolved')->purge();
    }

    /**
     * Number of queries for 50 courses with 500 grades grows by at most one query per course compared with 5 courses
     * with 50 grades, and the fixed part stays within the budget.
     */
    public function test_query_budget(): void {
        $courses = [];
        for ($i = 0; $i < self::COURSES; $i++) {
            $courses[] = $this->create_course(['fullname' => sprintf('Course %02d', $i)]);
        }
        $small = $this->create_user_in(array_slice($courses, 0, 5));
        $large = $this->create_user_in($courses);
        $time = self::NOW - DAYSECS;
        foreach ($courses as $i => $course) {
            $learners = $i < 5 ? [$small, $large] : [$large];
            for ($a = 0; $a < 4; $a++) {
                $assign = $this->create_assign($course, "Task {$i}.{$a}");
                foreach ($learners as $learner) {
                    $grade = $this->grade_assign($assign, $learner, 50 + $a, "<p>Feedback {$i}.{$a}</p>", $time--);
                    if ($a === 0) {
                        $this->add_feedback_file($assign, $grade, "annotated-{$i}.pdf");
                    }
                }
            }
            $forum = $this->getDataGenerator()->create_module('forum', [
                'course' => $course->id,
                'name' => "Forum {$i}",
                'grade_forum' => 10,
            ]);
            for ($m = 0; $m < 5; $m++) {
                $item = $this->create_manual_item($course, "Item {$i}.{$m}");
                foreach ($learners as $learner) {
                    $this->grade_manual($item, $learner, 40 + $m, "Manual feedback {$i}.{$m}", $time--);
                }
            }
            foreach ($learners as $learner) {
                $this->grade_module($forum, 'forum', $learner, 7, 1, $time--);
            }
        }

        $results = [];
        foreach (['small' => $small, 'large' => $large] as $key => $user) {
            $this->setUser($user);
            // Fill the application caches of the core (course structure, capabilities) as a running site has them,
            // then measure as a new request: without the caches of the request and the loaded contexts.
            listing::get((int) $user->id);
            $this->new_request();
            [$queries, $ms] = $this->measure(fn() => listing::get((int) $user->id));
            $this->new_request();
            [$findqueries, $findms] = $this->measure(fn() => finder::get_entries((int) $user->id));
            $data = listing::get((int) $user->id);
            $results[$key] = [
                'queries' => $queries,
                'time' => $ms,
                'findqueries' => $findqueries,
                'findtime' => $findms,
                'total' => $data['total'],
                'page' => count($data['items']),
                'files' => count(array_merge(...array_column($data['items'], 'files'))),
            ];
        }

        if (getenv('LOCAL_LTQFEEDBACK_PERF')) {
            foreach ($results as $key => $result) {
                fwrite(STDERR, sprintf(
                    "\n%s: page %d queries, %.1f ms; finder %d queries, %.1f ms; %d entries, %d on page, %d files",
                    $key,
                    $result['queries'],
                    $result['time'],
                    $result['findqueries'],
                    $result['findtime'],
                    $result['total'],
                    $result['page'],
                    $result['files']
                ));
            }
            fwrite(STDERR, "\n");
        }

        $this->assertSame(10 * 5, $results['small']['total']);
        $this->assertSame(10 * self::COURSES, $results['large']['total']);
        $this->assertSame(listing::PERPAGE_DEFAULT, $results['large']['page']);
        // Fixed budget: courses with their contexts, regrade check, grades, categories, module contexts, gradebook
        // settings, letters, assignments, plugin settings, files; capability and feature checks come from caches.
        // In addition the core reads the contexts of every course with grades of activities in one query when it
        // builds the course structure (context_helper::preload_course() in get_fast_modinfo()): at most one query
        // per course, independent of the number of grades.
        $this->assertLessThanOrEqual(15 + 5, $results['small']['queries']);
        $this->assertLessThanOrEqual(15 + self::COURSES, $results['large']['queries']);
        $this->assertLessThanOrEqual(self::COURSES - 5, $results['large']['queries'] - $results['small']['queries']);
        $this->assertLessThanOrEqual(
            self::COURSES - 5,
            $results['large']['findqueries'] - $results['small']['findqueries']
        );
    }
}
