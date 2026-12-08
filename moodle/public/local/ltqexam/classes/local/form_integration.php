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

/**
 * Section "Exam mode" in the settings form of quizzes.
 *
 * The section is shown to persons with local/ltqexam:configure when the feature is on in the course. It stores the
 * exam mode, the interval of the automatic saving of the core and the minutes after the end of an attempt during which
 * the session is kept. Without the capability or with the feature off the form and the stored settings stay unchanged.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class form_integration {
    /** @var string Checkbox of the exam mode. */
    public const ELEMENT_ENABLED = 'local_ltqexam_enabled';

    /** @var string Interval of the automatic saving. */
    public const ELEMENT_SAVEINTERVAL = 'local_ltqexam_saveinterval';

    /** @var string Minutes after the end of the attempt. */
    public const ELEMENT_EXTENSIONMIN = 'local_ltqexam_extensionmin';

    /**
     * Whether a person may configure the exam mode of a quiz in a course.
     *
     * @param \context $context Module context of an existing quiz or course context of a new one.
     * @param int|null $userid Person, the current one without an id.
     * @return bool
     */
    public static function can_configure(\context $context, ?int $userid = null): bool {
        $coursecontext = $context->get_course_context(false);
        if (!$coursecontext || !compat::feature_enabled(hook_callbacks::FEATURE, $coursecontext)) {
            return false;
        }
        return has_capability('local/ltqexam:configure', $context, $userid);
    }

    /**
     * Activity type of a settings form.
     *
     * @param \moodleform_mod $formwrapper The form.
     * @return string Activity type, empty if unknown.
     */
    public static function modname(\moodleform_mod $formwrapper): string {
        $current = $formwrapper->get_current();
        if (!empty($current->modulename)) {
            return (string) $current->modulename;
        }
        return preg_match('/^mod_([a-z0-9_]+)_mod_form$/', get_class($formwrapper), $m) ? $m[1] : '';
    }

    /**
     * Context in which the form is checked: the module context of an existing quiz, else the course context.
     *
     * @param \moodleform_mod $formwrapper The form.
     * @return \context|null
     */
    private static function form_context(\moodleform_mod $formwrapper): ?\context {
        $cm = $formwrapper->get_coursemodule();
        if ($cm && !empty($cm->id)) {
            return \context_module::instance((int) $cm->id);
        }
        $course = $formwrapper->get_course();
        return empty($course->id) ? null : \context_course::instance((int) $course->id);
    }

    /**
     * Add the section "Exam mode" to the settings form of a quiz.
     *
     * @param \moodleform_mod $formwrapper The form.
     * @param \MoodleQuickForm $mform The form elements.
     * @return void
     */
    public static function definition(\moodleform_mod $formwrapper, \MoodleQuickForm $mform): void {
        if (self::modname($formwrapper) !== 'quiz') {
            return;
        }
        $context = self::form_context($formwrapper);
        if (!$context || !self::can_configure($context)) {
            return;
        }
        $cm = $formwrapper->get_coursemodule();
        $current = ($cm && !empty($cm->id)) ? quiz_settings::get((int) $cm->id) : null;

        $mform->addElement('header', 'local_ltqexam_header', get_string('formheader', 'local_ltqexam'));
        $mform->addElement(
            'advcheckbox',
            self::ELEMENT_ENABLED,
            get_string('formenabled', 'local_ltqexam'),
            get_string('formenabled_label', 'local_ltqexam')
        );
        $mform->addHelpButton(self::ELEMENT_ENABLED, 'formenabled', 'local_ltqexam');
        $mform->setDefault(self::ELEMENT_ENABLED, $current ? (int) $current->enabled : 0);

        $intervals = [];
        foreach (quiz_settings::SAVEINTERVALS as $seconds) {
            $intervals[$seconds] = get_string('seconds', 'local_ltqexam', $seconds);
        }
        $mform->addElement('select', self::ELEMENT_SAVEINTERVAL, get_string('formsaveinterval', 'local_ltqexam'), $intervals);
        $mform->addHelpButton(self::ELEMENT_SAVEINTERVAL, 'formsaveinterval', 'local_ltqexam');
        $mform->setDefault(
            self::ELEMENT_SAVEINTERVAL,
            $current ? (int) $current->saveinterval : quiz_settings::DEFAULT_SAVEINTERVAL
        );
        $mform->hideIf(self::ELEMENT_SAVEINTERVAL, self::ELEMENT_ENABLED, 'notchecked');

        $minutes = [];
        foreach (quiz_settings::EXTENSIONMINS as $value) {
            $minutes[$value] = get_string('minutes', 'local_ltqexam', $value);
        }
        $mform->addElement('select', self::ELEMENT_EXTENSIONMIN, get_string('formextensionmin', 'local_ltqexam'), $minutes);
        $mform->addHelpButton(self::ELEMENT_EXTENSIONMIN, 'formextensionmin', 'local_ltqexam');
        $mform->setDefault(
            self::ELEMENT_EXTENSIONMIN,
            $current ? (int) $current->extensionmin : quiz_settings::DEFAULT_EXTENSIONMIN
        );
        $mform->hideIf(self::ELEMENT_EXTENSIONMIN, self::ELEMENT_ENABLED, 'notchecked');

        if (compat::autosave_period() === 0) {
            $mform->addElement('static', 'local_ltqexam_noautosave', '', \html_writer::div(
                s(get_string('formnoautosave', 'local_ltqexam')),
                'alert alert-warning local-ltqexam-formnotice'
            ));
        }
    }

    /**
     * Store the settings after the quiz was saved.
     *
     * @param \stdClass $moduleinfo Saved module data.
     * @param \stdClass $course Course.
     * @return \stdClass The module data.
     */
    public static function post_actions(\stdClass $moduleinfo, \stdClass $course): \stdClass {
        if (($moduleinfo->modulename ?? '') !== 'quiz' || empty($moduleinfo->coursemodule)) {
            return $moduleinfo;
        }
        if (!property_exists($moduleinfo, self::ELEMENT_ENABLED)) {
            return $moduleinfo;
        }
        $cmid = (int) $moduleinfo->coursemodule;
        if (!self::can_configure(\context_module::instance($cmid))) {
            return $moduleinfo;
        }
        $saveinterval = (int) ($moduleinfo->{self::ELEMENT_SAVEINTERVAL} ?? quiz_settings::DEFAULT_SAVEINTERVAL);
        $extensionmin = (int) ($moduleinfo->{self::ELEMENT_EXTENSIONMIN} ?? quiz_settings::DEFAULT_EXTENSIONMIN);
        if (!in_array($saveinterval, quiz_settings::SAVEINTERVALS, true)) {
            $saveinterval = quiz_settings::DEFAULT_SAVEINTERVAL;
        }
        if (!in_array($extensionmin, quiz_settings::EXTENSIONMINS, true)) {
            $extensionmin = quiz_settings::DEFAULT_EXTENSIONMIN;
        }
        quiz_settings::save($cmid, !empty($moduleinfo->{self::ELEMENT_ENABLED}), $saveinterval, $extensionmin);
        return $moduleinfo;
    }
}
