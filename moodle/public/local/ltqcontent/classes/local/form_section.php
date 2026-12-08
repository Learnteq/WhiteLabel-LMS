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

namespace local_ltqcontent\local;

use local_ltqcontent\api\metadata;
use local_ltqcontent\api\provenance;

/**
 * Section "Content metadata" in the course settings form and in the settings form of activities.
 *
 * The course form is extended through the hooks of core_course, the activity form through the callbacks
 * coursemodule_standard_elements, coursemodule_validation and coursemodule_edit_post_actions. The section appears
 * when the feature is on in the course and the person has the capability local/ltqcontent:editmetadata.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class form_section {
    /** @var string Feature key of the metadata. */
    public const FEATURE = 'local_ltqcontent:metadata';

    /** @var string Prefix of the form elements. */
    public const PREFIX = 'ltqcontent_';

    /** @var string Name of the header element. */
    public const HEADER = 'local_ltqcontent_metadata';

    /**
     * Whether the section is offered in a context.
     *
     * @param \context $context Category context for a new course, course context, or module context.
     * @return bool
     */
    public static function is_available(\context $context): bool {
        $coursecontext = $context->get_course_context(false);
        if (!compat::feature_enabled(self::FEATURE, $coursecontext ?: $context)) {
            return false;
        }
        return has_capability('local/ltqcontent:editmetadata', $context);
    }

    /**
     * Add the section to a form.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param \stdClass|null $record Stored metadata, null if none.
     * @return void
     */
    public static function add_elements(\MoodleQuickForm $mform, ?\stdClass $record): void {
        $p = self::PREFIX;
        $mform->addElement('header', self::HEADER, get_string('formheader', 'local_ltqcontent'));
        $mform->addElement('static', 'local_ltqcontent_intro', '', \html_writer::tag(
            'p',
            s(get_string('formintro', 'local_ltqcontent'))
        ));

        $mform->addElement('textarea', $p . 'objective', get_string('objective', 'local_ltqcontent'), [
            'rows' => 4,
            'cols' => 60,
            'maxlength' => metadata::MAX_OBJECTIVE,
        ]);
        $mform->setType($p . 'objective', PARAM_TEXT);
        $mform->addHelpButton($p . 'objective', 'objective', 'local_ltqcontent');

        $mform->addElement('select', $p . 'level', get_string('level', 'local_ltqcontent'), self::with_stored(
            metadata::level_options(),
            $record->level ?? null,
            fn(string $level) => $level
        ));

        $mform->addElement('text', $p . 'durationmin', get_string('duration', 'local_ltqcontent'), [
            'size' => 6,
            'inputmode' => 'numeric',
        ]);
        $mform->setType($p . 'durationmin', PARAM_RAW_TRIMMED);
        $mform->addHelpButton($p . 'durationmin', 'duration', 'local_ltqcontent');

        $mform->addElement(
            'select',
            $p . 'lang',
            get_string('lang', 'local_ltqcontent'),
            self::with_stored(
                ['' => get_string('notset', 'local_ltqcontent')] + metadata::language_options(),
                $record->lang ?? null,
                fn(string $code) => $code
            )
        );

        $mform->addElement(
            'select',
            $p . 'license',
            get_string('license', 'local_ltqcontent'),
            self::with_stored(
                ['' => get_string('notset', 'local_ltqcontent')] + metadata::license_options(),
                $record->license ?? null,
                fn(string $shortname) => $shortname
            )
        );

        $mform->addElement(
            'select',
            $p . 'provenance',
            get_string('provenance', 'local_ltqcontent'),
            self::with_stored(provenance::options(), $record->provenance ?? null, [provenance::class, 'title'])
        );
        $mform->addHelpButton($p . 'provenance', 'provenance', 'local_ltqcontent');

        $mform->addElement('text', $p . 'provenancemethod', get_string('provenancemethod', 'local_ltqcontent'), [
            'size' => 50,
            'maxlength' => metadata::MAX_METHOD,
        ]);
        $mform->setType($p . 'provenancemethod', PARAM_TEXT);
        $mform->addHelpButton($p . 'provenancemethod', 'provenancemethod', 'local_ltqcontent');

        $mform->addElement(
            'select',
            $p . 'reviewerrole',
            get_string('reviewerrole', 'local_ltqcontent'),
            self::with_stored(
                ['' => get_string('notset', 'local_ltqcontent')] + metadata::role_options(),
                $record->reviewerrole ?? null,
                [metadata::class, 'role_name']
            )
        );
        $mform->addHelpButton($p . 'reviewerrole', 'reviewerrole', 'local_ltqcontent');

        $mform->addElement('date_selector', $p . 'timereviewed', get_string('timereviewed', 'local_ltqcontent'), [
            'optional' => true,
        ]);

        foreach (['provenancemethod', 'reviewerrole', 'timereviewed'] as $field) {
            $mform->hideIf($p . $field, $p . 'provenance', 'eq', '');
        }

        $values = metadata::export($record);
        $mform->setDefault($p . 'objective', $values['objective']);
        $mform->setDefault($p . 'level', $values['level']);
        $mform->setDefault($p . 'durationmin', $values['duration'] ?: '');
        $mform->setDefault($p . 'lang', $values['lang']);
        $mform->setDefault($p . 'license', $values['license']);
        $mform->setDefault($p . 'provenance', $values['provenance']);
        $mform->setDefault($p . 'provenancemethod', $values['provenancemethod']);
        $mform->setDefault($p . 'reviewerrole', $values['reviewerrole']);
        $mform->setDefault($p . 'timereviewed', $values['timereviewed']);
        if ($record !== null) {
            $mform->setExpanded(self::HEADER, true);
        }
    }

    /**
     * Options of a select element with a stored value that is no longer in the list, so that saving keeps it.
     *
     * @param array $options Options.
     * @param string|null $stored Stored value.
     * @param callable $title Callback giving the readable name of the stored value.
     * @return array
     */
    private static function with_stored(array $options, ?string $stored, callable $title): array {
        if ($stored !== null && $stored !== '' && !array_key_exists($stored, $options)) {
            $options[$stored] = $title($stored);
        }
        return $options;
    }

    /**
     * Metadata from submitted form data, null if the form had no section.
     *
     * @param array|\stdClass $data Submitted data.
     * @return array|null Field to value.
     */
    public static function extract($data): ?array {
        $data = (array) $data;
        if (!array_key_exists(self::PREFIX . 'provenance', $data)) {
            return null;
        }
        $result = [];
        foreach (metadata::FIELDS as $field) {
            $value = $data[self::PREFIX . $field] ?? null;
            $result[$field] = is_array($value) ? null : $value;
        }
        return $result;
    }

    /**
     * Check submitted data.
     *
     * @param array|\stdClass $data Submitted data.
     * @param \stdClass|null $stored Stored metadata, null for none.
     * @return array Element name to error message.
     */
    public static function validate($data, ?\stdClass $stored = null): array {
        $values = self::extract($data);
        if ($values === null) {
            return [];
        }
        $errors = [];
        $duration = trim((string) ($values['durationmin'] ?? ''));
        if ($duration !== '' && !preg_match('/^\d+$/', $duration)) {
            $errors[self::PREFIX . 'durationmin'] = get_string('error_duration', 'local_ltqcontent', metadata::MAX_DURATION);
            $values['durationmin'] = null;
        }
        $normalised = metadata::normalise($values);
        if ($normalised['provenance'] === null) {
            $normalised['provenancemethod'] = null;
            $normalised['reviewerrole'] = null;
            $normalised['timereviewed'] = null;
        }
        foreach (metadata::validate($normalised, $stored) as $field => $message) {
            $errors[self::PREFIX . $field] = $errors[self::PREFIX . $field] ?? $message;
        }
        return $errors;
    }

    /**
     * Store submitted data of the section.
     *
     * @param \context $context Course or module context.
     * @param array|\stdClass $data Submitted data.
     * @param \context|null $checkcontext Context of the capability check, the item context if null.
     * @return void
     */
    public static function save(\context $context, $data, ?\context $checkcontext = null): void {
        $values = self::extract($data);
        if ($values === null || !self::is_available($checkcontext ?? $context)) {
            return;
        }
        if (!compat::feature_enabled(self::FEATURE, $context)) {
            return;
        }
        metadata::set($context, $values);
    }

    /**
     * Course form: add the section.
     *
     * @param \core_course\hook\after_form_definition $hook Hook.
     * @return void
     */
    public static function course_definition(\core_course\hook\after_form_definition $hook): void {
        $context = $hook->formwrapper->get_context();
        if (!self::is_available($context)) {
            return;
        }
        $course = $hook->formwrapper->get_course();
        $record = !empty($course->id) ? metadata::get(\context_course::instance((int) $course->id)) : null;
        self::add_elements($hook->mform, $record);
    }

    /**
     * Course form: check the section.
     *
     * @param \core_course\hook\after_form_validation $hook Hook.
     * @return void
     */
    public static function course_validation(\core_course\hook\after_form_validation $hook): void {
        $course = $hook->formwrapper->get_course();
        $stored = !empty($course->id) ? metadata::get(\context_course::instance((int) $course->id)) : null;
        $errors = self::validate($hook->get_data(), $stored);
        if ($errors !== []) {
            $hook->add_errors($errors);
        }
    }

    /**
     * Course form: store the section. The course exists already, also for a new course; its creator may not be
     * enrolled yet, so the capability of a new course is checked in its category, like the form itself.
     *
     * @param \core_course\hook\after_form_submission $hook Hook.
     * @return void
     */
    public static function course_submission(\core_course\hook\after_form_submission $hook): void {
        $data = $hook->get_data();
        if (empty($data->id) || self::extract($data) === null) {
            return;
        }
        $checkcontext = null;
        if ($hook->isnewcourse && !empty($data->category)) {
            $checkcontext = \context_coursecat::instance((int) $data->category, IGNORE_MISSING) ?: null;
        }
        self::save(\context_course::instance((int) $data->id), $data, $checkcontext);
    }

    /**
     * Activity form: add the section.
     *
     * @param object $formwrapper Instance of moodleform_mod.
     * @param \MoodleQuickForm $mform The form.
     * @return void
     */
    public static function module_definition(object $formwrapper, \MoodleQuickForm $mform): void {
        $context = compat::form_context($formwrapper);
        if ($context === null || !self::is_available($context)) {
            return;
        }
        $cm = compat::form_coursemodule($formwrapper);
        $record = $cm ? metadata::get(\context_module::instance((int) $cm->id)) : null;
        self::add_elements($mform, $record);
    }

    /**
     * Activity form: check the section.
     *
     * @param object $formwrapper Instance of moodleform_mod.
     * @param array|\stdClass $data Submitted data.
     * @return array Element name to error message.
     */
    public static function module_validation(object $formwrapper, $data): array {
        $cm = compat::form_coursemodule($formwrapper);
        $stored = $cm ? metadata::get(\context_module::instance((int) $cm->id)) : null;
        return self::validate($data, $stored);
    }

    /**
     * Activity form: store the section after the activity was saved.
     *
     * @param \stdClass $moduleinfo Saved module data.
     * @param \stdClass $course Course.
     * @return \stdClass The unchanged module data.
     */
    public static function module_post_actions(\stdClass $moduleinfo, \stdClass $course): \stdClass {
        if (empty($moduleinfo->coursemodule) || self::extract($moduleinfo) === null) {
            return $moduleinfo;
        }
        self::save(\context_module::instance((int) $moduleinfo->coursemodule), $moduleinfo);
        return $moduleinfo;
    }
}
