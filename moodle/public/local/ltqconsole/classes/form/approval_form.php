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

namespace local_ltqconsole\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to record a documented approval (ADR-0007).
 *
 * Custom data: features (array key => title).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class approval_form extends \moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;
        $mform->addElement('header', 'general', get_string('approvalnew', 'local_ltqconsole'));
        $mform->addElement('select', 'feature', get_string('columnfeature', 'local_ltqconsole'), $this->_customdata['features']);
        $mform->addRule('feature', null, 'required', null, 'client');

        $mform->addElement('text', 'legalbasis', get_string('legalbasis', 'local_ltqconsole'), ['size' => 60]);
        $mform->setType('legalbasis', PARAM_TEXT);
        $mform->addRule('legalbasis', null, 'required', null, 'client');
        $mform->addRule('legalbasis', null, 'maxlength', 255, 'client');
        $mform->addHelpButton('legalbasis', 'legalbasis', 'local_ltqconsole');

        $mform->addElement('text', 'responsible', get_string('responsible', 'local_ltqconsole'), ['size' => 60]);
        $mform->setType('responsible', PARAM_TEXT);
        $mform->addRule('responsible', null, 'required', null, 'client');
        $mform->addRule('responsible', null, 'maxlength', 255, 'client');
        $mform->addHelpButton('responsible', 'responsible', 'local_ltqconsole');

        $mform->addElement('text', 'documentref', get_string('documentref', 'local_ltqconsole'), ['size' => 60]);
        $mform->setType('documentref', PARAM_TEXT);
        $mform->addRule('documentref', null, 'maxlength', 255, 'client');

        $mform->addElement('date_selector', 'approvedat', get_string('approvedat', 'local_ltqconsole'));

        $mform->addElement('text', 'scope', get_string('scope', 'local_ltqconsole'), ['size' => 60]);
        $mform->setType('scope', PARAM_TEXT);
        $mform->addRule('scope', null, 'required', null, 'client');
        $mform->addHelpButton('scope', 'scope', 'local_ltqconsole');

        $this->add_action_buttons(false, get_string('approvalrecord', 'local_ltqconsole'));
    }

    /**
     * Server side validation.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        foreach (['legalbasis', 'responsible'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                $errors[$field] = get_string('required');
            }
        }
        try {
            if (!self::parse_scope((string) ($data['scope'] ?? ''))) {
                $errors['scope'] = get_string('required');
            }
        } catch (\invalid_parameter_exception $e) {
            $errors['scope'] = get_string('scopeinvalid', 'local_ltqconsole');
        }
        return $errors;
    }

    /**
     * Field identifiers of the comma separated input.
     *
     * @param string $value Input of the field scope.
     * @return string[]
     * @throws \invalid_parameter_exception If an identifier is invalid.
     */
    public static function parse_scope(string $value): array {
        return \local_ltqconsole\persistent\approval::normalise_scope(explode(',', $value));
    }
}
