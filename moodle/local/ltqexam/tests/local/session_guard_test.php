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
use mod_quiz\quiz_attempt;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/exam_testcase.php');

/**
 * Tests of the session protection (US-E06-016 AK2).
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(session_guard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(log::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqexam\event\session_extended::class)]
final class session_guard_test extends exam_testcase {
    /**
     * Number of log entries of a kind.
     *
     * @param string $kind warned or extended.
     * @return int
     */
    private function count_log(string $kind): int {
        global $DB;
        return $DB->count_records(log::TABLE, ['kind' => $kind]);
    }

    /**
     * Check and process an extension as the current person.
     *
     * @param int $attemptid Attempt id.
     * @param string $reason Reason.
     * @param int|null $remaining Remaining seconds of the session before the call (default: 1 minute, the session
     *     ends soon), null to keep the simulated session as it is.
     * @return array
     */
    private function extend(int $attemptid, string $reason = session_guard::AUTO, ?int $remaining = 60): array {
        if ($remaining !== null) {
            $this->session_ends_in($remaining);
        }
        [$attempt, $quizobj, $settings] = session_guard::require_own_running_attempt($attemptid);
        return session_guard::process($attempt, $quizobj, $settings, $reason);
    }

    /**
     * Session extended events caught by a sink.
     *
     * @param \phpunit_event_sink $sink Sink.
     * @return array
     */
    private function extended_events(\phpunit_event_sink $sink): array {
        return array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqexam\event\session_extended
        ));
    }

    /**
     * AK2: a 90 minute attempt with a 30 minute site timeout; after 45 minutes without a page change the page extends
     * the session, until the end of the attempt plus 10 minutes. The timeout of the site stays unchanged.
     */
    public function test_extension_until_end_plus_ten_minutes(): void {
        global $CFG;
        $CFG->sessiontimeout = 1800;
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $sink = $this->redirectEvents();

        $this->set_time(45 * MINSECS);
        $result = $this->extend($attemptobj->get_attemptid());
        $this->assertSame('extended', $result['status']);
        $this->assertSame(self::NOW + self::TIMELIMIT, $result['attemptend']);
        $this->assertSame(self::NOW + self::TIMELIMIT + 10 * MINSECS, $result['protecteduntil']);
        $this->assertSame(self::NOW + 45 * MINSECS + 1800, $result['sessionexpires']);
        $this->assertSame(1, compat::get_touches_for_testing());

        // Exactly at the end of the protection window it still works, one second later not.
        $this->set_time(self::TIMELIMIT + 10 * MINSECS);
        $this->assertSame('extended', $this->extend($attemptobj->get_attemptid())['status']);
        $this->set_time(self::TIMELIMIT + 10 * MINSECS + 1);
        try {
            $this->extend($attemptobj->get_attemptid(), session_guard::MANUAL);
            $this->fail('The extension after the protection window must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('protectionended', $e->errorcode);
        }
        $this->assertSame(2, compat::get_touches_for_testing());
        $this->assertSame(2, $this->count_log(log::EXTENDED));
        $this->assertSame(1800, (int) $CFG->sessiontimeout);

        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqexam\event\session_extended
        ));
        $this->assertCount(2, $events);
        $this->assertSame((int) $student->id, (int) $events[0]->relateduserid);
        $this->assertSame((int) $attemptobj->get_attemptid(), (int) $events[0]->objectid);
        $this->assertSame(['attemptid' => (int) $attemptobj->get_attemptid(), 'minutes' => 30], $events[0]->other);
        $this->assertSame(
            \context_module::instance($quiz->cmid)->id,
            (int) $events[0]->get_context()->id
        );
        $this->assertNotEmpty($events[0]->get_description());
        $this->assertInstanceOf(\moodle_url::class, $events[0]->get_url());
    }

    /**
     * The close date of the quiz ends the attempt before the time limit; the protection follows it.
     */
    public function test_close_date_limits_window(): void {
        [, $quiz, $student] = $this->create_setup(['timelimit' => self::TIMELIMIT, 'timeclose' => self::NOW + HOURSECS]);
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $result = $this->extend($attemptobj->get_attemptid());
        $this->assertSame(self::NOW + HOURSECS + 10 * MINSECS, $result['protecteduntil']);
    }

    /**
     * The configured minutes after the end of the attempt apply.
     */
    public function test_configured_minutes(): void {
        [, $quiz, $student] = $this->create_setup();
        quiz_settings::save((int) $quiz->cmid, true, 30, 5);
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $this->set_time(self::TIMELIMIT + 3 * MINSECS);
        $result = $this->extend($attemptobj->get_attemptid());
        $this->assertSame(self::NOW + self::TIMELIMIT + 5 * MINSECS, $result['protecteduntil']);
    }

    /**
     * Without an end of the attempt the page cannot extend the session by itself; the person can with the button.
     */
    public function test_untimed_attempt_manual_only(): void {
        [, $quiz, $student] = $this->create_setup([]);
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        try {
            $this->extend($attemptobj->get_attemptid(), session_guard::AUTO);
            $this->fail('An automatic extension without an end must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('noautoextension', $e->errorcode);
        }
        $this->assertSame(0, compat::get_touches_for_testing());
        $result = $this->extend($attemptobj->get_attemptid(), session_guard::MANUAL);
        $this->assertSame('extended', $result['status']);
        $this->assertSame(0, $result['protecteduntil']);
        $this->assertSame(1, compat::get_touches_for_testing());
    }

    /**
     * A shown warning is logged without extending the session; a repeated warning within 5 minutes is logged once.
     */
    public function test_warning_is_logged_without_extension(): void {
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $result = $this->extend($attemptobj->get_attemptid(), session_guard::WARNING);
        $this->assertSame('recorded', $result['status']);
        $this->assertSame(0, $result['sessionexpires']);
        $this->extend($attemptobj->get_attemptid(), session_guard::WARNING);
        $this->assertSame(1, $this->count_log(log::WARNED));
        $this->set_time(log::GAP + 1);
        $this->extend($attemptobj->get_attemptid(), session_guard::WARNING);
        $this->assertSame(2, $this->count_log(log::WARNED));
        $this->assertSame(0, compat::get_touches_for_testing());
        $this->assertSame(0, $this->count_log(log::EXTENDED));
    }

    /**
     * Only the own attempt: another person, also a teacher, gets the same error as for an unknown attempt and extends
     * nothing, so that attempt ids cannot be enumerated.
     */
    public function test_foreign_attempt(): void {
        [$course, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $other = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        foreach ([$other, $teacher] as $user) {
            $this->setUser($user);
            try {
                $this->extend($attemptobj->get_attemptid());
                $this->fail('A foreign attempt must be refused.');
            } catch (\moodle_exception $e) {
                $this->assertSame('invalidattempt', $e->errorcode);
            }
        }
        $this->assertSame(0, compat::get_touches_for_testing());
        $this->assertSame(0, $this->count_log(log::EXTENDED));
    }

    /**
     * Only running attempts: a finished attempt is refused, an overdue attempt in the grace period is accepted.
     */
    public function test_attempt_state(): void {
        global $DB;
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $DB->set_field('quiz_attempts', 'state', quiz_attempt::OVERDUE, ['id' => $attemptobj->get_attemptid()]);
        $this->assertSame('extended', $this->extend($attemptobj->get_attemptid())['status']);

        $DB->set_field('quiz_attempts', 'state', quiz_attempt::IN_PROGRESS, ['id' => $attemptobj->get_attemptid()]);
        $attemptobj = quiz_attempt::create($attemptobj->get_attemptid());
        $attemptobj->process_submit(self::NOW, false);
        $attemptobj->process_grade_submission(self::NOW);
        try {
            $this->extend($attemptobj->get_attemptid());
            $this->fail('A finished attempt must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('attemptnotrunning', $e->errorcode);
        }
    }

    /**
     * Without exam mode, with the feature off in the course or for unknown attempts nothing happens.
     */
    public function test_no_effect_outside_exam_mode(): void {
        [$course, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);

        quiz_settings::save((int) $quiz->cmid, false, 60, 10);
        $this->assert_error('notexammode', $attemptobj->get_attemptid());
        quiz_settings::delete((int) $quiz->cmid);
        $this->assert_error('notexammode', $attemptobj->get_attemptid());

        quiz_settings::save((int) $quiz->cmid, true, 60, 10);
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_course::instance($course->id), false);
        $this->assert_error('featuredisabled', $attemptobj->get_attemptid());

        $this->assert_error('invalidattempt', $attemptobj->get_attemptid() + 1000);
        $this->assertSame(0, compat::get_touches_for_testing());
    }

    /**
     * Without the capability of the core or in a hidden quiz the request is refused.
     */
    public function test_capability_and_context(): void {
        global $DB;
        [$course, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $context = \context_module::instance($quiz->cmid);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/quiz:attempt', CAP_PROHIBIT, $roleid, $context->id);
        $this->setUser($student);
        try {
            $this->extend($attemptobj->get_attemptid());
            $this->fail('Without mod/quiz:attempt the request must be refused.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        unassign_capability('mod/quiz:attempt', $roleid, $context->id);

        set_coursemodule_visible($quiz->cmid, 0);
        try {
            $this->extend($attemptobj->get_attemptid());
            $this->fail('A hidden quiz must be refused.');
        } catch (\require_login_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }
        $this->assertSame(0, compat::get_touches_for_testing());
    }

    /**
     * A teacher may keep the session of the own preview attempt.
     */
    public function test_preview_attempt(): void {
        [$course, $quiz] = $this->create_setup();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $attemptobj = $this->start_attempt($quiz, $teacher, true);
        $this->setUser($teacher);
        $this->assertNotEmpty($attemptobj->is_preview());
        $this->assertSame('extended', $this->extend($attemptobj->get_attemptid())['status']);
    }

    /**
     * Unknown reasons and kinds are refused.
     */
    public function test_invalid_reason_and_kind(): void {
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        [$attempt, $quizobj, $settings] = session_guard::require_own_running_attempt($attemptobj->get_attemptid());
        try {
            session_guard::process($attempt, $quizobj, $settings, 'focuslost');
            $this->fail('Unknown reasons must be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }
        $this->expectException(\coding_exception::class);
        log::add($attemptobj->get_attemptid(), (int) $student->id, 'tabchange');
    }

    /**
     * Repeated requests while the session does not end soon change nothing: no touch, no log entry, no event
     * (QA-E0.1.0-001).
     */
    public function test_repeated_extensions_are_limited(): void {
        global $CFG;
        $CFG->sessiontimeout = 1800;
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $sink = $this->redirectEvents();
        $this->assertSame('extended', $this->extend($attemptobj->get_attemptid(), session_guard::MANUAL)['status']);
        for ($i = 0; $i < 49; $i++) {
            $result = $this->extend($attemptobj->get_attemptid(), session_guard::MANUAL, null);
            $this->assertSame('notneeded', $result['status']);
            $this->assertSame(self::NOW + 1800, $result['sessionexpires']);
        }
        $this->assertSame(1, compat::get_touches_for_testing());
        $this->assertSame(1, $this->count_log(log::EXTENDED));
        $this->assertCount(1, $this->extended_events($sink));

        // A session with more than the warning time, the lead time and the tolerance left is not extended.
        $limit = session_guard::WARNING_SECONDS + session_guard::LEAD_SECONDS + session_guard::TOLERANCE_SECONDS;
        $this->assertSame('notneeded', $this->extend($attemptobj->get_attemptid(), session_guard::AUTO, $limit + 1)['status']);
        $this->assertSame(1, compat::get_touches_for_testing());
    }

    /**
     * With a very short session timeout every request may keep the session, but the log and the event catalogue get
     * at most one entry per attempt in log::GAP seconds (QA-E0.1.0-001).
     */
    public function test_extension_log_has_a_gap(): void {
        global $CFG;
        $CFG->sessiontimeout = 360;
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $sink = $this->redirectEvents();
        for ($i = 0; $i < 50; $i++) {
            $this->assertSame('extended', $this->extend($attemptobj->get_attemptid(), session_guard::MANUAL, null)['status']);
        }
        $this->assertSame(50, compat::get_touches_for_testing());
        $this->assertSame(1, $this->count_log(log::EXTENDED));
        $this->assertCount(1, $this->extended_events($sink));
        $this->set_time(log::GAP + 1);
        $this->extend($attemptobj->get_attemptid(), session_guard::MANUAL, null);
        $this->assertSame(2, $this->count_log(log::EXTENDED));
        $this->assertCount(2, $this->extended_events($sink));
    }

    /**
     * The server records a warning only when the session really ends soon (QA-E0.1.0-003).
     */
    public function test_warning_needs_a_session_that_ends_soon(): void {
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $limit = session_guard::WARNING_SECONDS + session_guard::TOLERANCE_SECONDS;
        $result = $this->extend($attemptobj->get_attemptid(), session_guard::WARNING, $limit + 1);
        $this->assertSame('recorded', $result['status']);
        $this->assertSame(0, $this->count_log(log::WARNED));
        $this->extend($attemptobj->get_attemptid(), session_guard::WARNING, $limit);
        $this->assertSame(1, $this->count_log(log::WARNED));
        $this->assertSame(0, compat::get_touches_for_testing());
    }

    /**
     * The protection after the end of the attempt is at most 10 minutes, also for stored or restored larger values
     * (QA-E0.1.0-004).
     */
    public function test_extension_minutes_are_limited(): void {
        global $DB;
        [, $quiz, $student] = $this->create_setup();
        $DB->set_field(quiz_settings::TABLE, 'extensionmin', 30, ['cmid' => $quiz->cmid]);
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $result = $this->extend($attemptobj->get_attemptid());
        $this->assertSame(self::NOW + self::TIMELIMIT + quiz_settings::MAX_EXTENSIONMIN * MINSECS, $result['protecteduntil']);
        $this->set_time(self::TIMELIMIT + quiz_settings::MAX_EXTENSIONMIN * MINSECS + 1);
        $this->assert_error('protectionended', $attemptobj->get_attemptid());
        $this->expectException(\invalid_parameter_exception::class);
        quiz_settings::save((int) $quiz->cmid, true, 60, 30);
    }

    /**
     * The event validates its data.
     */
    public function test_event_validation(): void {
        [, $quiz] = $this->create_setup();
        $this->expectException(\coding_exception::class);
        \local_ltqexam\event\session_extended::create([
            'context' => \context_module::instance($quiz->cmid),
            'objectid' => 1,
            'relateduserid' => 2,
            'other' => ['attemptid' => 1],
        ]);
    }

    /**
     * Check that the extension fails with an error code.
     *
     * @param string $errorcode Expected error code.
     * @param int $attemptid Attempt id.
     * @return void
     */
    private function assert_error(string $errorcode, int $attemptid): void {
        try {
            $this->extend($attemptid);
            $this->fail("The error {$errorcode} was expected.");
        } catch (\moodle_exception $e) {
            $this->assertSame($errorcode, $e->errorcode);
        }
    }
}
