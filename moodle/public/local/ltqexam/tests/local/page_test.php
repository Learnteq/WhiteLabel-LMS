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

namespace local_ltqexam\local;

use local_ltqexam\tests\exam_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/exam_testcase.php');

/**
 * Tests of the output hooks: status box with live region and session protection, Cache-Control for exam pages.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class page_test extends exam_testcase {
    /**
     * Page of a quiz as the core sets it up.
     *
     * @param \stdClass $quiz Quiz.
     * @param string $script Script below mod/quiz, for example attempt.
     * @param int $attemptid Attempt id, 0 for none.
     * @return \moodle_page
     */
    private function quiz_page(\stdClass $quiz, string $script, int $attemptid = 0): \moodle_page {
        $page = new \moodle_page();
        [$course, $cm] = get_course_and_cm_from_cmid($quiz->cmid, 'quiz');
        $page->set_cm($cm, $course);
        $params = $attemptid ? ['attempt' => $attemptid, 'cmid' => $cm->id] : ['id' => $cm->id];
        $page->set_url(new \moodle_url('/mod/quiz/' . $script . '.php', $params));
        $page->set_pagetype('mod-quiz-' . $script);
        return $page;
    }

    /**
     * The attempt page shows the box with the polite live region, the save interval and the protection window. The
     * texts for the browser are data attributes, the JavaScript module is loaded.
     */
    public function test_status_on_attempt_page(): void {
        global $OUTPUT;
        [, $quiz, $student] = $this->create_setup();
        quiz_settings::save((int) $quiz->cmid, true, 30, 10);
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        compat::override_for_testing(['autosaveperiod' => 60]);
        $page = $this->quiz_page($quiz, 'attempt', $attemptobj->get_attemptid());
        $html = page::status_html($page, $OUTPUT);
        $this->assertStringContainsString('id="local-ltqexam-status"', $html);
        $this->assertStringContainsString('role="status" aria-live="polite"', $html);
        $this->assertStringContainsString(get_string('statusautosave', 'local_ltqexam', 30), $html);
        $this->assertStringContainsString('data-saveinterval="30"', $html);
        $this->assertStringContainsString('data-protecteduntil="' . (self::NOW + self::TIMELIMIT + 10 * MINSECS) . '"', $html);
        $this->assertStringContainsString('data-str-notsaved="' . get_string('notsaved', 'local_ltqexam') . '"', $html);
        $this->assertStringContainsString('data-str-savedat="Saved at %TIME%"', $html);
        $this->assertStringContainsString(get_string('extendsession', 'local_ltqexam'), $html);
        $this->assertStringContainsString(userdate(
            self::NOW + self::TIMELIMIT + 10 * MINSECS,
            get_string('strftimetime24', 'langconfig')
        ), $html);
        $this->assertStringContainsString('local_ltqexam/exam', $page->requires->get_end_code());

        // The summary page keeps the session protection, without autosave.
        $summary = page::status_html($this->quiz_page($quiz, 'summary', $attemptobj->get_attemptid()), $OUTPUT);
        $this->assertStringContainsString(get_string('statussummary', 'local_ltqexam'), $summary);
        $this->assertStringContainsString('data-autosave="0"', $summary);
    }

    /**
     * Without automatic saving of the site and without an end of the attempt the box says so.
     */
    public function test_status_without_autosave_and_end(): void {
        global $OUTPUT;
        [, $quiz, $student] = $this->create_setup([]);
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        compat::override_for_testing(['autosaveperiod' => 0]);
        $html = page::status_html($this->quiz_page($quiz, 'attempt', $attemptobj->get_attemptid()), $OUTPUT);
        $this->assertStringContainsString(get_string('statusnoautosave', 'local_ltqexam'), $html);
        $this->assertStringContainsString(get_string('sessionwarnonly', 'local_ltqexam'), $html);
        $this->assertStringContainsString('data-protecteduntil="0"', $html);
    }

    /**
     * No box for other pages, other persons, finished attempts, quizzes without exam mode and with the feature off.
     */
    public function test_no_status_elsewhere(): void {
        global $OUTPUT;
        [$course, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $attemptid = $attemptobj->get_attemptid();
        $this->setUser($student);
        $this->assertNotSame('', page::status_html($this->quiz_page($quiz, 'attempt', $attemptid), $OUTPUT));
        $this->assertSame('', page::status_html($this->quiz_page($quiz, 'view'), $OUTPUT));
        $this->assertSame('', page::status_html($this->quiz_page($quiz, 'review', $attemptid), $OUTPUT));

        $other = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($other);
        $this->assertSame('', page::status_html($this->quiz_page($quiz, 'attempt', $attemptid), $OUTPUT));

        $this->setUser($student);
        quiz_settings::save((int) $quiz->cmid, false, 60, 10);
        $this->assertSame('', page::status_html($this->quiz_page($quiz, 'attempt', $attemptid), $OUTPUT));
        quiz_settings::save((int) $quiz->cmid, true, 60, 10);
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_course::instance($course->id), false);
        $this->assertSame('', page::status_html($this->quiz_page($quiz, 'attempt', $attemptid), $OUTPUT));
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_course::instance($course->id), null);

        $attemptobj->process_submit(self::NOW, false);
        $attemptobj->process_grade_submission(self::NOW);
        $this->assertSame('', page::status_html($this->quiz_page($quiz, 'attempt', $attemptid), $OUTPUT));

        $coursepage = new \moodle_page();
        $coursepage->set_course($course);
        $coursepage->set_pagetype('course-view-topics');
        $this->assertSame('', page::status_html($coursepage, $OUTPUT));
    }

    /**
     * Pages of quizzes in exam mode are not cacheable (Cache-Control: no-store), other pages stay unchanged.
     */
    public function test_headers(): void {
        $course = $this->getDataGenerator()->create_course();
        $exam = $this->create_quiz($course, ['timelimit' => self::TIMELIMIT]);
        $plain = $this->create_quiz($course, [], null);
        foreach (page::PROTECTED_PAGES as $pagetype) {
            $page = $this->quiz_page($exam, substr($pagetype, strlen('mod-quiz-')));
            $this->assertTrue(page::protect_headers($page), $pagetype);
            $this->assertFalse($page->cacheable);
        }
        $page = $this->quiz_page($exam, 'report');
        $this->assertFalse(page::protect_headers($page));
        $this->assertTrue($page->cacheable);
        $page = $this->quiz_page($plain, 'review');
        $this->assertFalse(page::protect_headers($page));
        $this->assertTrue($page->cacheable);
    }

    /**
     * The hook callbacks are registered for the hooks of the core and work through the hook objects.
     */
    public function test_hook_callbacks(): void {
        global $OUTPUT, $PAGE;
        $manager = \core\di::get(\core\hook\manager::class);
        foreach (
            [
            \core\hook\output\before_http_headers::class,
            \core\hook\output\before_footer_html_generation::class,
            \mod_quiz\hook\attempt_state_changed::class,
            ] as $hookname
        ) {
            $this->assertContains('local_ltqexam', array_column($manager->get_callbacks_for_hook($hookname), 'component'));
        }
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $PAGE = $this->quiz_page($quiz, 'attempt', $attemptobj->get_attemptid());
        $hook = new \core\hook\output\before_footer_html_generation($OUTPUT);
        hook_callbacks::before_footer_html_generation($hook);
        $this->assertStringContainsString('local-ltqexam-status', $hook->get_output());
        hook_callbacks::before_http_headers(new \core\hook\output\before_http_headers($OUTPUT));
        $this->assertFalse($PAGE->cacheable);
    }
}
