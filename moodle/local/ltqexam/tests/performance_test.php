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

namespace local_ltqexam;

use local_ltqexam\external\extend_session;
use local_ltqexam\local\page;
use local_ltqexam\tests\exam_testcase;
use mod_quiz\quiz_attempt;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/exam_testcase.php');

/**
 * Performance budget: the hooks cost no query on pages that are not quiz pages, and the number of queries of the
 * status box and of the web service does not grow with the number of attempts, log entries and quizzes.
 *
 * With the environment variable LOCAL_LTQEXAM_PERF set, the test prints the numbers.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(extend_session::class)]
final class performance_test extends exam_testcase {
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
     * Other pages: no query at all.
     */
    public function test_other_pages_without_queries(): void {
        $course = $this->getDataGenerator()->create_course();
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_pagetype('course-view-topics');
        $renderer = $page->get_renderer('core');
        [$queries] = $this->measure(function () use ($page, $renderer) {
            page::protect_headers($page);
            page::status_html($page, $renderer);
        });
        $this->assertSame(0, $queries);
    }

    /**
     * Status box and web service need the same number of queries with 2 and with 40 attempts and log entries.
     */
    public function test_queries_do_not_grow(): void {
        $results = [];
        foreach (['small' => 2, 'large' => 40] as $key => $count) {
            [$course, $quiz, $student] = $this->create_setup();
            for ($i = 0; $i < $count; $i++) {
                $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
                $other = $this->start_attempt($quiz, $user);
                \local_ltqexam\local\log::add($other->get_attemptid(), (int) $user->id, 'extended');
                $this->create_quiz($course);
            }
            $attemptobj = $this->start_attempt($quiz, $student);
            $this->setUser($student);
            $page = new \moodle_page();
            [$c, $cm] = get_course_and_cm_from_cmid($quiz->cmid, 'quiz');
            $page->set_cm($cm, $c);
            $page->set_url(new \moodle_url('/mod/quiz/attempt.php', ['attempt' => $attemptobj->get_attemptid()]));
            $page->set_pagetype('mod-quiz-attempt');
            $renderer = $page->get_renderer('core');
            // Warm the caches of the core as on a running site.
            page::status_html($page, $renderer);
            $this->session_ends_in(60);
            extend_session::execute($attemptobj->get_attemptid(), 'auto');
            [$status, $statusms] = $this->measure(fn() => page::status_html($page, $renderer));
            $this->session_ends_in(60);
            [$service, $servicems] = $this->measure(fn() => extend_session::execute($attemptobj->get_attemptid(), 'auto'));
            // The plugin reads the attempt record and the quiz, not the full attempt object of the core with its
            // question usage, which the page of the core has already loaded (QA-E0.1.0-006).
            [$running] = $this->measure(fn() => page::get_running_attempt($page));
            [$full] = $this->measure(fn() => quiz_attempt::create($attemptobj->get_attemptid()));
            $results[$key] = ['status' => $status, 'service' => $service, 'running' => $running, 'fullattempt' => $full,
                'statusms' => $statusms, 'servicems' => $servicems];
            $this->assertLessThan($full, $running);
            $this->setAdminUser();
        }
        $this->assertLessThanOrEqual($results['small']['status'], $results['large']['status']);
        $this->assertLessThanOrEqual($results['small']['service'], $results['large']['service']);
        if (getenv('LOCAL_LTQEXAM_PERF')) {
            fwrite(STDERR, json_encode($results) . "\n");
        }
    }
}
