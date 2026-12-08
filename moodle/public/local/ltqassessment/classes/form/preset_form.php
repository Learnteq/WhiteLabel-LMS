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

namespace local_ltqassessment\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ltqassessment\local\compat;
use local_ltqassessment\local\presets\repository;
use local_ltqassessment\local\presets\rubric_templates;

/**
 * Form to create or edit an assessment preset of the instance.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_form extends \moodleform {
    /** @var string[] Yes or no settings of assignments. */
    public const ASSIGN_FLAGS = ['feedbackcomments', 'feedbackfiles', 'blindmarking', 'hidegrader', 'markingworkflow',
        'markingallocation'];

    /**
     * Elements of the form.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('header', 'general', get_string('general'));
        $mform->addElement('text', 'name', get_string('presetname', 'local_ltqassessment'), ['maxlength' => 255, 'size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('required'), 'required', null, 'client');
        $mform->addElement(
            'textarea',
            'description',
            get_string('presetdescription', 'local_ltqassessment'),
            ['rows' => 3, 'cols' => 50]
        );
        $mform->setType('description', PARAM_TEXT);
        $mform->addElement('select', 'modname', get_string('presetmodname', 'local_ltqassessment'), [
            'assign' => get_string('modulename', 'mod_assign'),
            'quiz' => get_string('modulename', 'mod_quiz'),
        ]);

        $mform->addElement('header', 'assignheader', get_string('presetassign', 'local_ltqassessment'));
        $mform->addElement('static', 'assignintro', '', s(get_string('presetassign_desc', 'local_ltqassessment')));
        $mform->addElement('select', 'gradetype', get_string('modgradetype', 'grades'), [
            'point' => get_string('modgradetypepoint', 'grades'),
            'scale' => get_string('modgradetypescale', 'grades'),
            'none' => get_string('modgradetypenone', 'grades'),
        ]);
        $mform->addElement('text', 'maxgrade', get_string('modgrademaxgrade', 'grades'), ['size' => 6]);
        $mform->setType('maxgrade', PARAM_INT);
        $mform->hideIf('maxgrade', 'gradetype', 'neq', 'point');
        $scales = repository::scale_options();
        $mform->addElement('select', 'scaleid', get_string('scale'), [0 => get_string('choosedots')] + $scales);
        $mform->hideIf('scaleid', 'gradetype', 'neq', 'scale');
        $mform->addElement('select', 'gradingmethod', get_string('gradingmethod', 'core_grading'), [
            '' => get_string('gradingmethodnone', 'core_grading'),
            'rubric' => get_string('pluginname', 'gradingform_rubric'),
            'guide' => get_string('pluginname', 'gradingform_guide'),
        ]);
        $mform->hideIf('gradingmethod', 'gradetype', 'eq', 'none');
        $mform->addElement(
            'select',
            'rubrictemplate',
            get_string('rubrictemplate', 'local_ltqassessment'),
            [0 => get_string('rubrictemplate_none', 'local_ltqassessment')] + rubric_templates::get_options()
        );
        $mform->addHelpButton('rubrictemplate', 'rubrictemplate', 'local_ltqassessment');
        $mform->hideIf('rubrictemplate', 'gradingmethod', 'neq', 'rubric');
        $mform->addElement('advcheckbox', 'feedbackcomments', get_string('pluginname', 'assignfeedback_comments'));
        $mform->addElement('advcheckbox', 'feedbackfiles', get_string('pluginname', 'assignfeedback_file'));
        $mform->addElement('advcheckbox', 'blindmarking', get_string('blindmarking', 'assign'));
        $mform->addElement('advcheckbox', 'hidegrader', get_string('hidegrader', 'assign'));
        $mform->addElement('advcheckbox', 'markingworkflow', get_string('markingworkflow', 'assign'));
        $mform->addElement('advcheckbox', 'markingallocation', get_string('markingallocation', 'assign'));
        $mform->hideIf('markingallocation', 'markingworkflow', 'eq', 0);

        $mform->addElement('header', 'quizheader', get_string('presetquiz', 'local_ltqassessment'));
        $mform->addElement('static', 'quizintro', '', s(get_string('presetquiz_desc', 'local_ltqassessment')));
        $mform->addElement(
            'select',
            'preferredbehaviour',
            get_string('howquestionsbehave', 'question'),
            compat::quiz_behaviours()
        );
        $attempts = [0 => get_string('unlimited')];
        for ($i = 1; $i <= repository::ATTEMPTS_MAX; $i++) {
            $attempts[$i] = $i;
        }
        $mform->addElement('select', 'attempts', get_string('attemptsallowed', 'quiz'), $attempts);
        $mform->addElement('advcheckbox', 'feedbackduring', get_string('feedbackduring', 'local_ltqassessment'));
        $mform->addHelpButton('feedbackduring', 'feedbackduring', 'local_ltqassessment');
        $mform->addElement('advcheckbox', 'weightzero', get_string('weightzero', 'local_ltqassessment'));
        $mform->addHelpButton('weightzero', 'weightzero', 'local_ltqassessment');
        $mform->setExpanded('assignheader');
        $mform->setExpanded('quizheader');

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Check the preset with the rules of the repository.
     *
     * @param array $data Submitted values.
     * @param array $files Submitted files.
     * @return array Element name to message.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        return array_merge($errors, repository::validate(self::to_preset((object) $data)));
    }

    /**
     * Form values of a stored preset.
     *
     * @param \stdClass $preset Preset.
     * @return array
     */
    public static function from_preset(\stdClass $preset): array {
        $values = [
            'id' => $preset->id,
            'name' => $preset->name,
            'description' => $preset->description,
            'modname' => $preset->modname,
        ];
        return $values + $preset->settings + repository::default_settings('assign') + repository::default_settings('quiz');
    }

    /**
     * Preset data of the submitted values; only the settings of the chosen activity type are kept.
     *
     * @param \stdClass $data Submitted values.
     * @return \stdClass
     */
    public static function to_preset(\stdClass $data): \stdClass {
        $modname = (string) ($data->modname ?? 'assign');
        $settings = [];
        foreach (array_keys(repository::default_settings($modname)) as $key) {
            if (isset($data->$key)) {
                $settings[$key] = $data->$key;
            }
        }
        return (object) [
            'id' => (int) ($data->id ?? 0),
            'name' => (string) ($data->name ?? ''),
            'description' => (string) ($data->description ?? ''),
            'modname' => $modname,
            'settings' => $settings,
        ];
    }
}
