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

namespace theme_ltq\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * Submission status of an assignment for learners (US-E06-017 AK1 to AK4, package 2b, decision on OP-7.T12).
 *
 * The status table of the core is an html_table of mod_assign\output\renderer without a template; the theme does not
 * override that renderer (02, section 3.4). Instead it shows the status above the output of the core through the
 * method main_content() of its renderer: status as text, the next step and, for a draft, "Submit now" with the same
 * target URL as the core (view.php?action=submit, confirmation page of the core). All data come from the API of
 * mod_assign. Without a submission plugin, with team submissions or for people who cannot submit there is no area
 * and the output of the core stays unchanged.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assign_status {
    /** @var string Nothing submitted yet. */
    public const NONE = 'none';

    /** @var string Draft, not submitted (submission step on). */
    public const DRAFT = 'draft';

    /** @var string Draft or nothing, due date passed. */
    public const OVERDUE = 'overdue';

    /** @var string Submitted. */
    public const SUBMITTED = 'submitted';

    /** @var string Reopened for a new attempt. */
    public const REOPENED = 'reopened';

    /** @var string Graded and the grade released. */
    public const GRADED = 'graded';

    /**
     * Status of the current person, or null when the theme shows nothing.
     *
     * @param \assign $assign Assignment.
     * @param int $userid User id.
     * @return array|null State and data: state, submission, duedate, open, canaddsubmission, cansubmit.
     */
    public static function status(\assign $assign, int $userid): ?array {
        $instance = $assign->get_instance($userid);
        if ($instance->teamsubmission || !$assign->is_any_submission_plugin_enabled()) {
            return null;
        }
        $assign->update_effective_access($userid);
        $instance = $assign->get_instance($userid);
        $submission = $assign->get_user_submission($userid, false);
        $flags = $assign->get_user_flags($userid, false);
        $due = (int) $instance->duedate;
        if ($due > 0 && $flags && (int) $flags->extensionduedate > $due) {
            $due = (int) $flags->extensionduedate;
        }
        $open = $assign->submissions_open($userid, false, $submission ?: false, $flags ?: false);
        $now = \core\di::get(\core\clock::class)->time();
        $status = $submission ? $submission->status : ASSIGN_SUBMISSION_STATUS_NEW;
        $grading = $assign->get_grading_status($userid);
        $graded = $grading === ASSIGN_GRADING_STATUS_GRADED || $grading === ASSIGN_MARKING_WORKFLOW_STATE_RELEASED;

        if ($status === ASSIGN_SUBMISSION_STATUS_SUBMITTED) {
            $state = $graded ? self::GRADED : self::SUBMITTED;
        } else if ($status === ASSIGN_SUBMISSION_STATUS_REOPENED) {
            $state = self::REOPENED;
        } else if ($due > 0 && $now > $due) {
            $state = self::OVERDUE;
        } else if (
            $status === ASSIGN_SUBMISSION_STATUS_DRAFT && $instance->submissiondrafts && $submission
                && !$assign->submission_empty($submission)
        ) {
            $state = self::DRAFT;
        } else {
            $state = self::NONE;
        }
        $hascontent = $submission && !$assign->submission_empty($submission);
        return [
            'state' => $state,
            'submission' => $submission ?: null,
            'duedate' => $due,
            'open' => $open,
            'cansubmit' => $open && $instance->submissiondrafts && $status === ASSIGN_SUBMISSION_STATUS_DRAFT && $hascontent,
            'canaddsubmission' => $open && in_array($state, [self::NONE, self::REOPENED, self::OVERDUE], true)
                && !$hascontent,
        ];
    }

    /**
     * Names of the files of a submission, when the file submission plugin is enabled and visible.
     *
     * @param \assign $assign Assignment.
     * @param \stdClass $submission Submission.
     * @return string[]
     */
    public static function file_names(\assign $assign, \stdClass $submission): array {
        $plugin = $assign->get_submission_plugin_by_type('file');
        if (!$plugin || !$plugin->is_enabled() || !$plugin->is_visible()) {
            return [];
        }
        $files = get_file_storage()->get_area_files(
            $assign->get_context()->id,
            'assignsubmission_file',
            'submission_files',
            $submission->id,
            'filepath, filename',
            false
        );
        $names = [];
        foreach ($files as $file) {
            $names[] = $file->get_filename();
        }
        return $names;
    }

    /**
     * Context of the template theme_ltq/assign_submission_status, or null when nothing is shown.
     *
     * @param \moodle_page $page Page.
     * @return array|null
     */
    public static function export(\moodle_page $page): ?array {
        global $USER;
        if (!assign_progress::is_assign_view($page) || !isloggedin() || isguestuser()) {
            return null;
        }
        $assign = assign_progress::assign_for_page($page);
        $context = $assign->get_context();
        if (!has_capability('mod/assign:submit', $context) || !is_enrolled($assign->get_course_context(), $USER, '', true)) {
            return null;
        }
        $status = self::status($assign, (int) $USER->id);
        if ($status === null) {
            return null;
        }
        $state = $status['state'];
        $submission = $status['submission'];
        // Not escaped here: the template escapes the heading once (QA-TH0.3.0-007).
        $name = format_string($assign->get_instance()->name, true, ['context' => $context, 'escape' => false]);
        $statustext = get_string('assignstatus:' . $state, 'theme_ltq');
        $details = [];
        if (in_array($state, [self::SUBMITTED, self::GRADED], true) && $submission) {
            $details[] = get_string('assignstatus:submittedon', 'theme_ltq', self::date_parts((int) $submission->timemodified));
        }
        if ($state === self::OVERDUE) {
            $statustext = get_string(
                'assignstatus:overdue',
                'theme_ltq',
                self::date_parts($status['duedate'])->date
            );
        }
        $next = match (true) {
            $status['cansubmit'] => get_string('assignstatus:next:submit', 'theme_ltq'),
            $status['canaddsubmission'] => get_string('assignstatus:next:add', 'theme_ltq'),
            $state === self::OVERDUE => get_string('assignstatus:next:contact', 'theme_ltq'),
            $state === self::SUBMITTED => get_string('assignstatus:next:wait', 'theme_ltq'),
            default => '',
        };
        $cmid = (int) $page->cm->id;
        $actions = [];
        if ($status['cansubmit']) {
            $actions[] = [
                'url' => (new \moodle_url('/mod/assign/view.php', ['id' => $cmid, 'action' => 'submit']))->out(false),
                'label' => get_string('assignstatus:submitnow', 'theme_ltq'),
                'primary' => true,
            ];
        } else if ($status['canaddsubmission']) {
            $actions[] = [
                'url' => (new \moodle_url('/mod/assign/view.php', ['id' => $cmid, 'action' => 'editsubmission']))->out(false),
                'label' => get_string('assignstatus:addsubmission', 'theme_ltq'),
                'primary' => true,
            ];
        }
        $files = $submission && $state !== self::NONE ? self::file_names($assign, $submission) : [];
        return [
            'uniqid' => \html_writer::random_id('ltq-assign-status-'),
            'state' => $state,
            'heading' => get_string('assignstatus:heading', 'theme_ltq', (object) ['name' => $name, 'status' => $statustext]),
            'name' => $name,
            'statustext' => $statustext,
            'icon' => self::icon($state),
            'details' => $details,
            'hasfiles' => !empty($files),
            'files' => array_map(fn(string $file): array => ['name' => $file], $files),
            'next' => $next,
            'actions' => $actions,
        ];
    }

    /**
     * Date and time of a timestamp in the language and the time zone of the person.
     *
     * Days and months keep their leading zero (DD.MM.YYYY in German, US-E06-017 AK2), so userdate() is called
     * without fixday and fixhour.
     *
     * @param int $time Timestamp.
     * @return \stdClass With date and time.
     */
    public static function date_parts(int $time): \stdClass {
        return (object) [
            'date' => userdate($time, get_string('strftimedatesubmission', 'theme_ltq'), 99, false, false),
            'time' => userdate($time, get_string('strftimetimesubmission', 'theme_ltq'), 99, false, false),
        ];
    }

    /**
     * Icon of a state; decorative, the state is always written as text (AK4).
     *
     * @param string $state State.
     * @return string Name of a core icon.
     */
    public static function icon(string $state): string {
        return match ($state) {
            self::SUBMITTED, self::GRADED => 'i/checked',
            self::OVERDUE => 'i/warning',
            default => 'i/info',
        };
    }
}
