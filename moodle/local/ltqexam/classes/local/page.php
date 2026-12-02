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

use mod_quiz\quiz_settings as core_quiz_settings;

/**
 * Pages of quizzes in exam mode: headers and the save status with the session protection.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page {
    /** @var string[] Page types of a running attempt with the save status and the session protection. */
    public const ATTEMPT_PAGES = ['mod-quiz-attempt', 'mod-quiz-summary'];

    /** @var string[] Page types of a quiz that are sent with Cache-Control: no-store in exam mode. */
    public const PROTECTED_PAGES = [
        'mod-quiz-attempt',
        'mod-quiz-review',
        'mod-quiz-startattempt',
        'mod-quiz-summary',
        'mod-quiz-view',
    ];

    /**
     * Exam settings of the quiz of a page, null for all other pages. Pages of other types need no query.
     *
     * @param \moodle_page $page Page.
     * @param array $pagetypes Page types to consider.
     * @return \stdClass|null
     */
    public static function get_settings(\moodle_page $page, array $pagetypes): ?\stdClass {
        if (!in_array($page->pagetype, $pagetypes, true)) {
            return null;
        }
        $cm = $page->cm;
        if (!$cm || $cm->modname !== 'quiz') {
            return null;
        }
        return quiz_settings::get_active($cm);
    }

    /**
     * Make the pages of quizzes in exam mode not cacheable, so that the core sends Cache-Control: no-store.
     *
     * @param \moodle_page $page Page.
     * @return bool Whether the page was changed.
     */
    public static function protect_headers(\moodle_page $page): bool {
        if (!self::get_settings($page, self::PROTECTED_PAGES)) {
            return false;
        }
        $page->set_cacheable(false);
        return true;
    }

    /**
     * Running attempt of the current person shown on an attempt or summary page in exam mode.
     *
     * The attempt is read as a record and the quiz without the question usage of the attempt, which the page of the
     * core has already loaded for itself (performance budget of the attempt pages).
     *
     * @param \moodle_page $page Page.
     * @return array|null The attempt record, the quiz object of the core and the exam settings, null for all other
     *     pages.
     */
    public static function get_running_attempt(\moodle_page $page): ?array {
        global $CFG, $DB, $USER;
        $settings = self::get_settings($page, self::ATTEMPT_PAGES);
        if (!$settings || !isloggedin() || isguestuser()) {
            return null;
        }
        $attemptid = (int) $page->url->get_param('attempt');
        if ($attemptid <= 0) {
            return null;
        }
        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid, 'userid' => (int) $USER->id]);
        if (
            !$attempt || (int) $attempt->quiz !== (int) $page->cm->instance
            || !in_array($attempt->state, session_guard::RUNNING_STATES, true)
        ) {
            return null;
        }
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        return [$attempt, core_quiz_settings::create((int) $attempt->quiz, (int) $attempt->userid), $settings];
    }

    /**
     * HTML of the save status and session protection with the JavaScript module, empty for all other pages.
     *
     * @param \moodle_page $page Page.
     * @param \renderer_base $renderer Renderer.
     * @return string
     */
    public static function status_html(\moodle_page $page, \renderer_base $renderer): string {
        $running = self::get_running_attempt($page);
        if (!$running) {
            return '';
        }
        [$attempt, $quizobj, $settings] = $running;
        $context = self::export_for_template($attempt, $quizobj, $settings, $page->pagetype === 'mod-quiz-attempt');
        $page->requires->js_call_amd('local_ltqexam/exam', 'init', ['#' . $context['id']]);
        return $renderer->render_from_template('local_ltqexam/status', $context);
    }

    /**
     * Context of the template local_ltqexam/status. Texts for the browser are data attributes, so that they are
     * available without a further request, also without a connection.
     *
     * @param \stdClass $attempt Record of the running attempt.
     * @param core_quiz_settings $quizobj Quiz of the attempt.
     * @param \stdClass $settings Exam settings.
     * @param bool $attemptpage Whether the page shows questions (attempt page) or the summary.
     * @return array
     */
    public static function export_for_template(
        \stdClass $attempt,
        core_quiz_settings $quizobj,
        \stdClass $settings,
        bool $attemptpage
    ): array {
        $now = compat::now();
        $protecteduntil = session_guard::protected_until($attempt, $quizobj, $settings, $now);
        $timeformat = get_string('strftimetime24', 'langconfig');
        $autosave = compat::autosave_period() > 0;
        $saveinterval = (int) $settings->saveinterval;
        if (!$attemptpage) {
            $savetext = get_string('statussummary', 'local_ltqexam');
        } else if ($autosave) {
            $savetext = get_string('statusautosave', 'local_ltqexam', $saveinterval);
        } else {
            $savetext = get_string('statusnoautosave', 'local_ltqexam');
        }
        $sessiontext = $protecteduntil
            ? get_string('sessionprotected', 'local_ltqexam', userdate($protecteduntil, $timeformat))
            : get_string('sessionwarnonly', 'local_ltqexam');
        $placeholder = '%TIME%';
        return [
            'id' => 'local-ltqexam-status',
            'savetext' => $savetext,
            'sessiontext' => $sessiontext,
            'attemptid' => (int) $attempt->id,
            'attemptpage' => $attemptpage,
            'autosave' => $autosave && $attemptpage,
            'saveinterval' => $saveinterval,
            'protecteduntil' => $protecteduntil,
            'servertime' => $now,
            'warnseconds' => session_guard::WARNING_SECONDS,
            'timezone' => \core_date::get_user_timezone(),
            'strings' => [
                ['name' => 'savedat', 'text' => get_string('savedat', 'local_ltqexam', $placeholder)],
                ['name' => 'notsaved', 'text' => get_string('notsaved', 'local_ltqexam')],
                ['name' => 'offline', 'text' => get_string('offline', 'local_ltqexam')],
                ['name' => 'pending', 'text' => get_string('pending', 'local_ltqexam')],
                ['name' => 'reconnected', 'text' => get_string('reconnected', 'local_ltqexam')],
                ['name' => 'warning', 'text' => get_string('sessionwarning', 'local_ltqexam', '%MIN%')],
                ['name' => 'extended', 'text' => get_string('sessionextended', 'local_ltqexam', $placeholder)],
                ['name' => 'active', 'text' => get_string('sessionactive', 'local_ltqexam', $placeholder)],
                ['name' => 'expired', 'text' => get_string('sessionexpired', 'local_ltqexam')],
                ['name' => 'ended', 'text' => get_string('protectionended', 'local_ltqexam')],
                ['name' => 'failed', 'text' => get_string('extendfailed', 'local_ltqexam')],
            ],
        ];
    }
}
