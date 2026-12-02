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

namespace local_ltqassessment\local\presets;

use local_ltqassessment\local\access;

/**
 * Assessment presets in the settings form of assignments and quizzes (US-E06-003, US-E06-005, US-E06-008).
 *
 * The section "Assessment preset" stands first in the form. The teacher chooses a preset and presses "Apply preset";
 * the form is shown again with the settings of the preset filled in, without saving and without losing other input.
 * The teacher checks the settings and saves as usual, so every change is visible before it takes effect. Parts that
 * need the saved activity (copy of a rubric template, weight 0 in the gradebook) follow after saving.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class form_integration {
    /** @var string Element with the chosen preset. */
    public const ELEMENT_SELECT = 'ltqassessment_preset';

    /** @var string Button that fills the settings of the preset into the form. */
    public const ELEMENT_APPLY = 'ltqassessment_apply';

    /** @var string Hidden element with the preset that was applied, read after saving. */
    public const ELEMENT_APPLIED = 'ltqassessment_applied';

    /** @var string Capability of the core for choosing and editing advanced grading methods. */
    public const CAP_GRADINGFORMS = 'moodle/grade:managegradingforms';

    /** @var string Capability of the core for changing the gradebook setup, including weights. */
    public const CAP_GRADEBOOK = 'moodle/grade:manage';

    /** @var string[] Review options of the quiz that a self-test shows during the attempt. */
    public const QUIZ_DURING = ['attemptduring', 'correctnessduring', 'marksduring', 'specificfeedbackduring',
        'generalfeedbackduring'];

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
     * Presets that a person can apply in a settings form; empty without feature, capability or presets.
     *
     * @param \moodleform_mod $formwrapper The form.
     * @return \stdClass[]
     */
    public static function available_presets(\moodleform_mod $formwrapper): array {
        $modname = self::modname($formwrapper);
        $course = $formwrapper->get_course();
        if (!in_array($modname, repository::MODNAMES, true) || empty($course->id)) {
            return [];
        }
        if (!access::can_use_presets(\context_course::instance($course->id))) {
            return [];
        }
        return repository::get_all($modname);
    }

    /**
     * Add the section with the presets as first section of the form.
     *
     * @param \moodleform_mod $formwrapper The form.
     * @param \MoodleQuickForm $mform The form elements.
     * @return void
     */
    public static function definition(\moodleform_mod $formwrapper, \MoodleQuickForm $mform): void {
        $presets = self::available_presets($formwrapper);
        if (!$presets) {
            return;
        }
        $options = ['' => get_string('choosedots')];
        foreach ($presets as $preset) {
            $options[$preset->id] = format_string($preset->name, true, ['context' => \context_system::instance()]);
        }
        $descriptions = [];
        foreach ($presets as $preset) {
            if (trim($preset->description) === '') {
                continue;
            }
            $descriptions[] = \html_writer::tag('dt', format_string(
                $preset->name,
                true,
                ['context' => \context_system::instance()]
            ))
                . \html_writer::tag('dd', s($preset->description));
        }

        $elements = [];
        $elements[] = $mform->createElement('header', 'ltqassessment_header', get_string('presetheader', 'local_ltqassessment'));
        $elements[] = $mform->createElement(
            'static',
            'ltqassessment_intro',
            '',
            \html_writer::tag('p', s(get_string('presetintro', 'local_ltqassessment')))
        );
        $applied = self::requested_preset($presets);
        if ($applied) {
            $notice = get_string('presetapplied', 'local_ltqassessment', format_string(
                $applied->name,
                true,
                ['context' => \context_system::instance()]
            ));
            foreach (self::missing_capabilities($applied, $formwrapper) as $part) {
                $notice .= ' ' . get_string('presetnocap_' . $part, 'local_ltqassessment');
            }
            $elements[] = $mform->createElement('static', 'ltqassessment_notice', '', \html_writer::div(
                s($notice),
                'alert alert-info local-ltqassessment-presetnotice',
                ['role' => 'status']
            ));
        }
        $elements[] = $mform->createElement(
            'select',
            self::ELEMENT_SELECT,
            get_string('preset', 'local_ltqassessment'),
            $options
        );
        // Registered before it is created, so the core marks the button to skip the checks in the browser: the form
        // is shown again with the preset, nothing is saved.
        $mform->registerNoSubmitButton(self::ELEMENT_APPLY);
        $elements[] = $mform->createElement(
            'submit',
            self::ELEMENT_APPLY,
            get_string('presetapply', 'local_ltqassessment'),
            null,
            false
        );
        if ($descriptions) {
            $elements[] = $mform->createElement(
                'static',
                'ltqassessment_descriptions',
                get_string('presetdescriptions', 'local_ltqassessment'),
                \html_writer::tag('dl', implode('', $descriptions), ['class' => 'local-ltqassessment-presetlist'])
            );
        }

        $before = $mform->elementExists('general') ? 'general' : null;
        foreach (array_keys($elements) as $key) {
            // The form keeps a reference to the element, so every element needs its own variable.
            if ($before !== null) {
                $mform->insertElementBefore($elements[$key], $before);
            } else {
                $mform->addElement($elements[$key]);
            }
        }
        $mform->addElement('hidden', self::ELEMENT_APPLIED, 0);
        $mform->setType(self::ELEMENT_APPLIED, PARAM_INT);
        $mform->addHelpButton(self::ELEMENT_SELECT, 'preset', 'local_ltqassessment');
        $mform->setExpanded('ltqassessment_header', true, true);
    }

    /**
     * Parts of a preset that the person cannot apply for lack of a capability of the core: rubric (grading method and
     * rubric template) and weightzero (weight 0 in the gradebook).
     *
     * @param \stdClass $preset Preset.
     * @param \moodleform_mod $formwrapper The form.
     * @return string[]
     */
    public static function missing_capabilities(\stdClass $preset, \moodleform_mod $formwrapper): array {
        $course = $formwrapper->get_course();
        $coursecontext = \context_course::instance($course->id);
        $cm = $formwrapper->get_coursemodule();
        $context = $cm ? \context_module::instance($cm->id) : $coursecontext;
        $s = $preset->settings;
        $missing = [];
        if (
            $preset->modname === 'assign' && ($s['gradingmethod'] ?? '') !== ''
                && !has_capability(self::CAP_GRADINGFORMS, $context)
        ) {
            $missing[] = 'rubric';
        }
        if ($preset->modname === 'quiz' && !empty($s['weightzero']) && !has_capability(self::CAP_GRADEBOOK, $coursecontext)) {
            $missing[] = 'weightzero';
        }
        return $missing;
    }

    /**
     * Preset requested with the button "Apply preset", null without one.
     *
     * @param \stdClass[] $presets Presets of the form.
     * @return \stdClass|null
     */
    public static function requested_preset(array $presets): ?\stdClass {
        if (optional_param(self::ELEMENT_APPLY, '', PARAM_RAW) === '') {
            return null;
        }
        $id = optional_param(self::ELEMENT_SELECT, 0, PARAM_INT);
        return $presets[$id] ?? null;
    }

    /**
     * Fill the settings of the requested preset into the submitted values, so the form shows them.
     *
     * @param \moodleform_mod $formwrapper The form.
     * @param \MoodleQuickForm $mform The form elements.
     * @return void
     */
    public static function definition_after_data(\moodleform_mod $formwrapper, \MoodleQuickForm $mform): void {
        if (!$mform->elementExists(self::ELEMENT_SELECT) || !$mform->isSubmitted()) {
            return;
        }
        $preset = self::requested_preset(self::available_presets($formwrapper));
        if (!$preset) {
            return;
        }
        $values = $mform->_submitValues;
        foreach (self::form_values($preset) as $name => $value) {
            if (is_array($value)) {
                if (!$mform->elementExists($name)) {
                    continue;
                }
                $values[$name] = array_merge((array) ($values[$name] ?? []), $value);
                continue;
            }
            $type = self::element_type($mform, $name);
            if ($type === null) {
                continue;
            }
            if ($type === 'checkbox' && !$value) {
                unset($values[$name]);
            } else {
                $values[$name] = $value;
            }
        }
        $values[self::ELEMENT_APPLIED] = (int) $preset->id;
        $mform->updateSubmission($values, $mform->_submitFiles);
    }

    /**
     * Values of the form elements for a preset. Arrays are groups (the grade element of the core).
     *
     * @param \stdClass $preset Preset.
     * @return array Element name to value.
     */
    public static function form_values(\stdClass $preset): array {
        $s = $preset->settings;
        if ($preset->modname === 'quiz') {
            $values = [
                'preferredbehaviour' => $s['preferredbehaviour'],
                'attempts' => (int) $s['attempts'],
            ];
            if ($s['feedbackduring']) {
                foreach (self::QUIZ_DURING as $name) {
                    $values[$name] = 1;
                }
            }
            return $values;
        }
        $grade = ['modgrade_type' => $s['gradetype']];
        if ($s['gradetype'] === 'point') {
            $grade['modgrade_point'] = (string) $s['maxgrade'];
        } else if ($s['gradetype'] === 'scale') {
            $grade['modgrade_scale'] = (string) $s['scaleid'];
        }
        return [
            'grade' => $grade,
            'advancedgradingmethod_submissions' => $s['gradingmethod'],
            'assignfeedback_comments_enabled' => (int) $s['feedbackcomments'],
            'assignfeedback_file_enabled' => (int) $s['feedbackfiles'],
            'blindmarking' => (int) $s['blindmarking'],
            'hidegrader' => (int) $s['hidegrader'],
            'markingworkflow' => (int) $s['markingworkflow'],
            'markingallocation' => (int) $s['markingallocation'],
        ];
    }

    /**
     * Type of a form element, also inside groups whose elements keep their own names; null if it does not exist.
     *
     * @param \MoodleQuickForm $mform The form elements.
     * @param string $name Element name.
     * @return string|null
     */
    public static function element_type(\MoodleQuickForm $mform, string $name): ?string {
        if ($mform->elementExists($name)) {
            return $mform->getElementType($name);
        }
        foreach ($mform->_elements as $element) {
            if (!($element instanceof \MoodleQuickForm_group) || $element->_appendName) {
                continue;
            }
            foreach ($element->getElements() as $child) {
                if ($child->getName() === $name) {
                    return $child->getType();
                }
            }
        }
        return null;
    }

    /**
     * After saving: copy the rubric template into an assignment and give a self-test the weight 0 in the gradebook.
     *
     * @param \stdClass $moduleinfo Saved module data.
     * @param \stdClass $course Course.
     * @return \stdClass The module data.
     */
    public static function post_actions(\stdClass $moduleinfo, \stdClass $course): \stdClass {
        $presetid = (int) ($moduleinfo->{self::ELEMENT_APPLIED} ?? 0);
        if (!$presetid || empty($moduleinfo->coursemodule)) {
            return $moduleinfo;
        }
        try {
            $preset = repository::get($presetid);
            $context = \context_module::instance((int) $moduleinfo->coursemodule);
            if (!$preset || $preset->modname !== ($moduleinfo->modulename ?? '') || !access::can_use_presets($context)) {
                return $moduleinfo;
            }
            $s = $preset->settings;
            // The same capabilities as the core: the grading method needs moodle/grade:managegradingforms
            // (course/modlib.php), weights in the gradebook need moodle/grade:manage (grade/edit/tree).
            if (
                $preset->modname === 'assign' && $s['gradingmethod'] === 'rubric' && $s['rubrictemplate']
                    && has_capability(self::CAP_GRADINGFORMS, $context)
            ) {
                rubric_templates::copy_to((int) $s['rubrictemplate'], $context, 'mod_assign', 'submissions');
            }
            if (
                $preset->modname === 'quiz' && $s['weightzero']
                    && has_capability(self::CAP_GRADEBOOK, \context_course::instance((int) $course->id))
            ) {
                self::set_weight_zero((int) $course->id, 'quiz', (int) $moduleinfo->instance);
            }
            \local_ltqassessment\event\preset_applied::create([
                'context' => $context,
                'objectid' => (int) $moduleinfo->coursemodule,
                'other' => ['presetid' => (int) $preset->id, 'modname' => $preset->modname],
            ])->trigger();
        } catch (\Throwable $e) {
            debugging('local_ltqassessment: preset could not be completed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        return $moduleinfo;
    }

    /**
     * Give the grade item of an activity the weight 0 in its category, so a self-test does not count for the final
     * grade (US-E06-005 AK1). Natural uses a weight override of 0, weighted mean a weight of 0. Other aggregations have
     * no weight per item; the item then stays unchanged.
     *
     * @param int $courseid Course id.
     * @param string $modname Activity type.
     * @param int $instance Instance id.
     * @return bool Whether the weight was set.
     */
    public static function set_weight_zero(int $courseid, string $modname, int $instance): bool {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $item = \grade_item::fetch(['courseid' => $courseid, 'itemtype' => 'mod', 'itemmodule' => $modname,
            'iteminstance' => $instance, 'itemnumber' => 0]);
        if (!$item) {
            return false;
        }
        $parent = $item->get_parent_category();
        if (!in_array((int) $parent->aggregation, [GRADE_AGGREGATE_SUM, GRADE_AGGREGATE_WEIGHTED_MEAN], true)) {
            return false;
        }
        \local_ltqassessment\local\gradescheme\applier::set_weight_zero($item);
        return true;
    }
}
