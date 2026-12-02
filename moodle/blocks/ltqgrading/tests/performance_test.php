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

namespace block_ltqgrading;

use block_ltqgrading\local\finder;
use block_ltqgrading\local\store;
use block_ltqgrading\tests\grading_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/grading_testcase.php');

/**
 * Performance budget: the number of queries does not grow with the number of courses and activities.
 *
 * A tutor (non-editing teacher, separate groups, so that the group conditions apply) in 50 courses with 200 gradable
 * activities (two assignments, a graded forum and a quiz with an essay question per course, open submissions in
 * each) needs no more queries than a tutor in 5 of these courses. Measured without the cache of the block and with the
 * course caches of the core filled, as on a running site, and again with the cache of the block. With the
 * environment variable BLOCK_LTQGRADING_PERF set, the test prints the numbers.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(finder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(store::class)]
final class performance_test extends grading_testcase {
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
     * Number of queries for 50 courses is not higher than for 5 courses.
     */
    public function test_queries_do_not_grow_with_courses(): void {
        $courses = [];
        $students = [];
        for ($i = 0; $i < self::COURSES; $i++) {
            $course = $this->create_course([
                'fullname' => sprintf('Course %02d', $i),
                'groupmode' => SEPARATEGROUPS,
                'groupmodeforce' => 1,
            ]);
            $courses[] = $course;
            $students[$i] = [$this->create_user_in([$course]), $this->create_user_in([$course])];
        }
        $small = $this->create_user_in(array_slice($courses, 0, 5), 'teacher');
        $large = $this->create_user_in($courses, 'teacher');
        foreach ($courses as $i => $course) {
            $members = [$students[$i][0], $students[$i][1], $large];
            if ($i < 5) {
                $members[] = $small;
            }
            $this->create_group($course, $members);
            $first = $this->create_assign($course, "Essay {$i}", ['duedate' => self::NOW + $i * HOURSECS]);
            $this->create_assign($course, "Report {$i}");
            $forum = $this->create_forum($course, "Forum {$i}");
            $quiz = $this->create_quiz($course, "Quiz {$i}");
            $this->submit($first, $students[$i][0], self::NOW - ($i + 1) * 60);
            $this->submit($first, $students[$i][1], self::NOW - ($i + 1) * 30);
            $this->post($forum, $students[$i][1], self::NOW - HOURSECS);
            $this->attempt($quiz, $students[$i][0], self::NOW - HOURSECS);
        }

        $results = [];
        foreach (['small' => $small, 'large' => $large] as $key => $user) {
            $this->setUser($user);
            // Fill the course caches of the core as a running site has them.
            store::get((int) $user->id);
            store::purge();
            get_fast_modinfo(0, 0, true);
            [$queries, $time] = $this->measure(fn() => store::get((int) $user->id));
            [$warmqueries, $warmtime] = $this->measure(fn() => store::get((int) $user->id));
            $data = store::get((int) $user->id);
            $results[$key] = ['queries' => $queries, 'time' => $time, 'warmqueries' => $warmqueries, 'warmtime' => $warmtime,
                'items' => count($data['items']), 'total' => $data['total']];
        }

        // Three activities with open grading per course: assignment, forum and quiz.
        $this->assertSame(3 * 5, $results['small']['items']);
        $this->assertSame(3 * self::COURSES, $results['large']['items']);
        $this->assertSame(4 * self::COURSES, $results['large']['total']);
        $this->assertLessThanOrEqual($results['small']['queries'], $results['large']['queries']);
        $this->assertLessThanOrEqual($results['small']['warmqueries'], $results['large']['warmqueries']);
        $this->assertLessThan($results['large']['queries'], $results['large']['warmqueries']);

        if (getenv('BLOCK_LTQGRADING_PERF')) {
            foreach ($results as $key => $result) {
                fwrite(STDERR, sprintf(
                    "\n%s: %d queries, %.1f ms without block cache; %d queries, %.1f ms with cache; %d activities, %d open",
                    $key,
                    $result['queries'],
                    $result['time'],
                    $result['warmqueries'],
                    $result['warmtime'],
                    $result['items'],
                    $result['total']
                ));
            }
            fwrite(STDERR, "\n");
        }
    }
}
