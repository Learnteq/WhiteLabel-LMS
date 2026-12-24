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

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings as core_quiz_settings;

/**
 * Session protection during quiz attempts in exam mode (US-E06-016 AK2).
 *
 * The protection never changes the session timeout of the site. It keeps the session of a person alive with the
 * mechanism of the core (\core\session\manager::touch_session(), as core_session_touch does) and only when all of
 * these conditions hold:
 *
 * - the attempt exists and belongs to the current person (foreign and unknown attempts get the same answer),
 * - the person may still attempt the quiz (mod/quiz:attempt, for previews mod/quiz:preview) in a valid context,
 * - the attempt is running (in progress or overdue in the grace period),
 * - the quiz is in exam mode and the feature is on in its course,
 * - for automatic extensions: the attempt has an end (time limit or close date) and the current time lies before the
 *   end plus the configured minutes (default 10). A manual extension by the person (button "Extend session") is also
 *   possible for attempts without an end, as the session warning of the core offers it on every page; for attempts
 *   with an end it is refused after the end plus the configured minutes as well,
 * - the session really ends soon: the server asks the core for the remaining time of the session. A request while
 *   the session still has more than the warning time plus the lead time and a tolerance left changes nothing
 *   (status notneeded), and a warning is only recorded when the session ends within the warning time plus the
 *   tolerance. So a script cannot fill the log, and the log stays a reliable record.
 *
 * The browser calls the external function with the parameter nosessionupdate of the core, so the request itself does
 * not prolong the session; only a successful check does. Every extension and every shown warning is logged, at most
 * one entry of each kind per attempt in log::GAP seconds, nothing else.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class session_guard {
    /** @var string Automatic extension by the page during the protection window. */
    public const AUTO = 'auto';

    /** @var string Extension by the person with the button "Extend session". */
    public const MANUAL = 'manual';

    /** @var string The page shows the session warning; recorded without extending the session. */
    public const WARNING = 'warning';

    /** @var string[] Allowed reasons. */
    public const REASONS = [self::AUTO, self::MANUAL, self::WARNING];

    /** @var int Seconds before the end of the session at which the warning appears (AK2: 5 minutes). */
    public const WARNING_SECONDS = 300;

    /** @var int Seconds before the warning in which the page extends the session in the protection window. */
    public const LEAD_SECONDS = 60;

    /** @var int Tolerance for the delay between the check in the browser and the request to the server. */
    public const TOLERANCE_SECONDS = 60;

    /** @var string[] States of a running attempt. */
    public const RUNNING_STATES = [quiz_attempt::IN_PROGRESS, quiz_attempt::OVERDUE];

    /**
     * Load an attempt of the current person and check context, capability, state and exam mode.
     *
     * Only the attempts of the current person are loaded, so that a foreign attempt and an unknown id give the same
     * error before any further check. The quiz is loaded without the question usage of the attempt.
     *
     * @param int $attemptid Attempt id.
     * @return array The attempt record, the quiz object of the core and the exam settings of the quiz.
     * @throws \moodle_exception If one of the conditions fails.
     */
    public static function require_own_running_attempt(int $attemptid): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid, 'userid' => (int) $USER->id]);
        if (!$attempt) {
            throw new \moodle_exception('invalidattempt', 'local_ltqexam');
        }
        $quizobj = core_quiz_settings::create((int) $attempt->quiz, (int) $attempt->userid);
        $context = $quizobj->get_context();
        \core_external\external_api::validate_context($context);
        $coursecontext = \context_course::instance((int) $quizobj->get_courseid());
        if (!compat::feature_enabled(hook_callbacks::FEATURE, $coursecontext)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability(!empty($attempt->preview) ? 'mod/quiz:preview' : 'mod/quiz:attempt', $context);
        if (!in_array($attempt->state, self::RUNNING_STATES, true)) {
            throw new \moodle_exception('attemptnotrunning', 'local_ltqexam');
        }
        $settings = quiz_settings::get_active($quizobj->get_cm());
        if (!$settings) {
            throw new \moodle_exception('notexammode', 'local_ltqexam');
        }
        return [$attempt, $quizobj, $settings];
    }

    /**
     * End of the protection window: end of the attempt plus the configured minutes, 0 for attempts without an end.
     *
     * @param \stdClass $attempt Attempt record.
     * @param core_quiz_settings $quizobj Quiz of the attempt.
     * @param \stdClass $settings Exam settings of the quiz.
     * @param int $now Current time.
     * @return int
     */
    public static function protected_until(\stdClass $attempt, core_quiz_settings $quizobj, \stdClass $settings, int $now): int {
        $end = compat::attempt_end_time($quizobj, $attempt, $now);
        if ($end === false) {
            return 0;
        }
        return $end + quiz_settings::extension_minutes($settings) * MINSECS;
    }

    /**
     * Extend the session or record the warning for a checked attempt.
     *
     * @param \stdClass $attempt Attempt record of the current person, checked by require_own_running_attempt().
     * @param core_quiz_settings $quizobj Quiz of the attempt.
     * @param \stdClass $settings Exam settings of the quiz.
     * @param string $reason auto, manual or warning.
     * @return array Result with status (extended, notneeded or recorded), protecteduntil, attemptend and
     *     sessionexpires.
     * @throws \moodle_exception If the extension is not allowed.
     */
    public static function process(\stdClass $attempt, core_quiz_settings $quizobj, \stdClass $settings, string $reason): array {
        if (!in_array($reason, self::REASONS, true)) {
            throw new \invalid_parameter_exception('Unknown reason.');
        }
        $now = compat::now();
        $end = compat::attempt_end_time($quizobj, $attempt, $now);
        $protecteduntil = $end === false ? 0 : $end + quiz_settings::extension_minutes($settings) * MINSECS;
        $remaining = compat::session_time_remaining();
        $result = [
            'status' => 'recorded',
            'protecteduntil' => $protecteduntil,
            'attemptend' => $end === false ? 0 : $end,
            'sessionexpires' => 0,
        ];
        $attemptid = (int) $attempt->id;
        $userid = (int) $attempt->userid;
        if ($reason === self::WARNING) {
            // Only a warning shortly before the end of the session is a real one.
            if ($remaining <= self::WARNING_SECONDS + self::TOLERANCE_SECONDS) {
                log::add($attemptid, $userid, log::WARNED);
            }
            return $result;
        }
        if ($protecteduntil === 0 && $reason === self::AUTO) {
            throw new \moodle_exception('noautoextension', 'local_ltqexam');
        }
        if ($protecteduntil !== 0 && $now > $protecteduntil) {
            throw new \moodle_exception('protectionended', 'local_ltqexam');
        }
        if ($remaining > self::WARNING_SECONDS + self::LEAD_SECONDS + self::TOLERANCE_SECONDS) {
            // The session does not end soon: nothing to extend, nothing to log.
            $result['status'] = 'notneeded';
            $result['sessionexpires'] = $now + $remaining;
            return $result;
        }
        compat::touch_session();
        if (log::add($attemptid, $userid, log::EXTENDED)) {
            $minutes = (int) round(compat::session_timeout() / MINSECS);
            \local_ltqexam\event\session_extended::create([
                'context' => $quizobj->get_context(),
                'objectid' => $attemptid,
                'relateduserid' => $userid,
                'other' => ['attemptid' => $attemptid, 'minutes' => $minutes],
            ])->trigger();
        }
        $result['status'] = 'extended';
        $result['sessionexpires'] = $now + compat::session_timeout();
        return $result;
    }
}
