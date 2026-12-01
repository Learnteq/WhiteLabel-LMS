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

namespace local_ltqplatform\local;

/**
 * Section "Exam capacity" in the settings form of quizzes (US-E23-014), through the course module form callbacks
 * coursemodule_standard_elements, coursemodule_validation and coursemodule_edit_post_actions of the core.
 *
 * The section appears only for quizzes, when the connection to the capacity planner is configured, the feature
 * is switched on and the person has the capability local/ltqplatform:reserveexam. A refusal of the planner never
 * prevents saving the quiz; it is shown as a notification after saving and as the state of the section.
 *
 * The quiz stays savable in every phase: unchanged values of a registration are neither checked nor sent again.
 * From 30 minutes before the start until 30 minutes after the end the section only shows the state, so that the
 * reserved capacity cannot be released during the exam. After that window the old date is shown and a new date can
 * be registered.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exam_form {
    /** @var string Feature key of the registration. */
    public const FEATURE = 'local_ltqplatform:examreservation';

    /** @var string Field: register the date. */
    public const FIELD_RESERVE = 'ltqplatform_examreserve';

    /** @var string Field: start. */
    public const FIELD_START = 'ltqplatform_examstart';

    /** @var string Field: duration in minutes. */
    public const FIELD_DURATION = 'ltqplatform_examduration';

    /** @var string Field: expected participants. */
    public const FIELD_PARTICIPANTS = 'ltqplatform_examparticipants';

    /** @var string Id of the element with the state, referenced by aria-describedby. */
    public const STATUS_ID = 'local-ltqplatform-examstatus';

    /**
     * Whether the section is offered in a context.
     *
     * @param \context $context Course context for new quizzes, module context for existing ones.
     * @return bool
     */
    public static function is_available(\context $context): bool {
        if (!platform::is_capacity_configured()) {
            return false;
        }
        $coursecontext = $context->get_course_context(false);
        if (!compat::feature_enabled(self::FEATURE, $coursecontext ?: $context)) {
            return false;
        }
        return has_capability('local/ltqplatform:reserveexam', $context);
    }

    /**
     * Add the section to the form.
     *
     * @param object $formwrapper Instance of moodleform_mod.
     * @param \MoodleQuickForm $mform The form.
     * @return void
     */
    public static function standard_elements(object $formwrapper, \MoodleQuickForm $mform): void {
        global $OUTPUT;
        if (compat::form_modulename($formwrapper) !== 'quiz' || !self::is_available($formwrapper->get_context())) {
            return;
        }
        $cm = $formwrapper->get_coursemodule();
        $record = $cm ? reservations::get_for_cm((int) $cm->id) : null;
        $phase = reservations::is_active($record) ? reservations::phase($record) : null;
        $keep = $phase === reservations::PHASE_FUTURE;

        $mform->addElement('header', 'local_ltqplatform_exam', get_string('exam_header', 'local_ltqplatform'));
        $mform->addElement('static', 'local_ltqplatform_examintro', '', \html_writer::tag('p', s(get_string(
            'exam_intro',
            'local_ltqplatform',
            (object) ['threshold' => platform::threshold(), 'hours' => platform::lead_hours()]
        ))));
        $describedby = [];
        if ($record !== null) {
            $mform->addElement(
                'static',
                'local_ltqplatform_examstatus',
                get_string('exam_status', 'local_ltqplatform'),
                $OUTPUT->render_from_template('local_ltqplatform/exam_status', self::status_context($record))
            );
            $describedby = ['aria-describedby' => self::STATUS_ID];
        }
        if ($phase === reservations::PHASE_RUNNING) {
            // The exam runs or is about to start: no fields, so saving the quiz never changes the registration.
            $mform->addElement('static', 'local_ltqplatform_examlocked', '', \html_writer::tag(
                'p',
                s(get_string('exam_locked', 'local_ltqplatform'))
            ));
            return;
        }
        if ($phase === reservations::PHASE_OVER) {
            $mform->addElement('static', 'local_ltqplatform_examover', '', \html_writer::tag(
                'p',
                s(get_string('exam_over', 'local_ltqplatform'))
            ));
        }
        // Without a text next to the box the core adds no description of its own, so the state describes the box.
        $mform->addElement(
            'advcheckbox',
            self::FIELD_RESERVE,
            get_string('exam_reserve_label', 'local_ltqplatform'),
            '',
            $describedby,
            [0, 1]
        );
        $mform->addElement('date_time_selector', self::FIELD_START, get_string('exam_start', 'local_ltqplatform'));
        $mform->addElement(
            'text',
            self::FIELD_DURATION,
            get_string('exam_duration', 'local_ltqplatform'),
            ['size' => 6, 'inputmode' => 'numeric']
        );
        $mform->setType(self::FIELD_DURATION, PARAM_INT);
        $mform->addElement(
            'text',
            self::FIELD_PARTICIPANTS,
            get_string('exam_participants', 'local_ltqplatform'),
            ['size' => 8, 'inputmode' => 'numeric']
        );
        $mform->setType(self::FIELD_PARTICIPANTS, PARAM_INT);
        $mform->addHelpButton(self::FIELD_PARTICIPANTS, 'exam_participants', 'local_ltqplatform');
        foreach ([self::FIELD_START, self::FIELD_DURATION, self::FIELD_PARTICIPANTS] as $field) {
            $mform->hideIf($field, self::FIELD_RESERVE, 'notchecked');
        }

        $current = $formwrapper->get_current();
        $timeopen = (int) ($current->timeopen ?? 0);
        $timelimit = (int) ($current->timelimit ?? 0);
        $mform->setDefault(self::FIELD_RESERVE, $keep ? 1 : 0);
        $mform->setDefault(self::FIELD_START, $keep ? (int) $record->timestart
            : ($timeopen > compat::now() ? $timeopen : self::default_start()));
        $mform->setDefault(self::FIELD_DURATION, $keep ? (int) $record->duration
            : ($timelimit > 0 ? (int) ceil($timelimit / MINSECS) : 60));
        $mform->setDefault(self::FIELD_PARTICIPANTS, $keep ? (int) $record->participants : platform::threshold());
    }

    /**
     * Check the section when the quiz is saved. Only wrong input is refused, never the answer of the planner, and
     * never the unchanged values of a registration (for example after a change of the threshold).
     *
     * @param object $formwrapper Instance of moodleform_mod.
     * @param array|\stdClass $data Submitted data.
     * @return array Element name to error message.
     */
    public static function validation(object $formwrapper, $data): array {
        $data = (array) $data;
        if (compat::form_modulename($formwrapper) !== 'quiz' || empty($data[self::FIELD_RESERVE])) {
            return [];
        }
        if (!self::is_available($formwrapper->get_context())) {
            return [];
        }
        $timestart = (int) ($data[self::FIELD_START] ?? 0);
        $duration = (int) ($data[self::FIELD_DURATION] ?? 0);
        $participants = (int) ($data[self::FIELD_PARTICIPANTS] ?? 0);
        $cm = $formwrapper->get_coursemodule();
        $record = $cm ? reservations::get_for_cm((int) $cm->id) : null;
        if (reservations::is_locked($record) || reservations::is_unchanged($record, $timestart, $duration, $participants)) {
            return [];
        }
        $problems = reservations::validate($timestart, $duration, $participants);
        $fields = ['timestart' => self::FIELD_START, 'duration' => self::FIELD_DURATION,
            'participants' => self::FIELD_PARTICIPANTS];
        $errors = [];
        foreach ($problems as $field => $identifier) {
            $errors[$fields[$field]] = get_string($identifier, 'local_ltqplatform', (object) [
                'threshold' => platform::threshold(),
                'max' => $field === 'duration' ? reservations::MAX_DURATION : reservations::MAX_PARTICIPANTS,
            ]);
        }
        return $errors;
    }

    /**
     * Store the registration after the quiz was saved and ask the planner.
     *
     * @param \stdClass $moduleinfo Saved module data, including the fields of the section.
     * @param \stdClass $course Course.
     * @return \stdClass The unchanged module data.
     */
    public static function edit_post_actions(\stdClass $moduleinfo, \stdClass $course): \stdClass {
        global $USER;
        if (
            ($moduleinfo->modulename ?? '') !== 'quiz' || !property_exists($moduleinfo, self::FIELD_RESERVE)
                || empty($moduleinfo->coursemodule)
        ) {
            return $moduleinfo;
        }
        $cmid = (int) $moduleinfo->coursemodule;
        $context = \context_module::instance($cmid);
        if (!self::is_available($context)) {
            return $moduleinfo;
        }
        $cm = (object) ['id' => $cmid, 'name' => (string) ($moduleinfo->name ?? '')];
        $record = reservations::get_for_cm($cmid);
        if (reservations::is_locked($record)) {
            // Never withdraw or change the registration of a running exam.
            return $moduleinfo;
        }
        if (empty($moduleinfo->{self::FIELD_RESERVE})) {
            if (reservations::is_active($record) && reservations::phase($record) === reservations::PHASE_FUTURE) {
                reservations::cancel($cmid);
                \core\notification::info(get_string('exam_cancelled', 'local_ltqplatform'));
            }
            return $moduleinfo;
        }
        $timestart = (int) ($moduleinfo->{self::FIELD_START} ?? 0);
        $duration = (int) ($moduleinfo->{self::FIELD_DURATION} ?? 0);
        $participants = (int) ($moduleinfo->{self::FIELD_PARTICIPANTS} ?? 0);
        if (reservations::is_unchanged($record, $timestart, $duration, $participants)) {
            // Saving the quiz for another change neither sends nor notifies again.
            return $moduleinfo;
        }
        if (reservations::validate($timestart, $duration, $participants) !== []) {
            // Only reachable without the form, which refuses wrong values; nothing is sent then.
            return $moduleinfo;
        }
        $record = reservations::register($cm, $timestart, $duration, $participants, (int) $USER->id);
        $text = reservations::status_text($record);
        if ($record->status === reservations::STATUS_CONFIRMED) {
            \core\notification::success($text);
        } else if ($record->status === reservations::STATUS_REJECTED) {
            \core\notification::error(get_string('exam_notice_rejected', 'local_ltqplatform', $text));
        } else if ($record->message === reservations::REASON_DEFERRED) {
            \core\notification::info(get_string('exam_notice_unconfirmed', 'local_ltqplatform', $text));
        } else {
            \core\notification::warning(get_string('exam_notice_unconfirmed', 'local_ltqplatform', $text));
        }
        return $moduleinfo;
    }

    /**
     * Context of the template exam_status.
     *
     * @param \stdClass $record Registration.
     * @return array
     */
    public static function status_context(\stdClass $record): array {
        $problem = $record->status === reservations::STATUS_REJECTED
            || ($record->status === reservations::STATUS_UNCONFIRMED && $record->message !== reservations::REASON_DEFERRED);
        return [
            'id' => self::STATUS_ID,
            'statusname' => reservations::status_name($record->status),
            'text' => reservations::status_text($record),
            'problem' => $problem,
            'registered' => get_string('exam_registered', 'local_ltqplatform', (object) [
                'start' => userdate((int) $record->timestart, get_string('strftimedatetime', 'langconfig')),
                'duration' => (int) $record->duration,
                'participants' => (int) $record->participants,
            ]),
        ];
    }

    /**
     * Proposed start of a new registration: three days ahead at the full hour, beyond the lead time.
     *
     * @return int
     */
    private static function default_start(): int {
        $start = compat::now() + max(3 * DAYSECS, (platform::lead_hours() + 24) * HOURSECS);
        return $start - ($start % HOURSECS);
    }
}
