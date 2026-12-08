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

namespace local_ltqsso\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ltqsso\local\compat;
use local_ltqsso\local\connection_tester;
use local_ltqsso\local\providers;

/**
 * Common parts of the connection forms: attribute mapping, test button and actions.
 *
 * The test button is a no-submit button: without JavaScript the page tests the submitted values and shows the result
 * above the form; with JavaScript the module local_ltqsso/connection_test shows the result in a dialogue.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class connection_form extends \moodleform {
    /**
     * Protocol of the form.
     *
     * @return string providers::OIDC or providers::SAML.
     */
    abstract protected function protocol(): string;

    /**
     * Add the section with the attribute mapping. Custom data: template (template key).
     *
     * @param array $fields Fields of providers::FIELDS that the protocol maps.
     * @return void
     */
    protected function add_mapping(array $fields): void {
        $mform = $this->_form;
        $mform->addElement('header', 'mappingheader', get_string('mapping', 'local_ltqsso'));
        $mform->setExpanded('mappingheader');
        $mform->addElement('static', 'mappingintro', '', get_string('mapping_intro', 'local_ltqsso'));
        $template = providers::get((string) ($this->_customdata['template'] ?? ''));
        foreach ($fields as $field) {
            $name = 'claim_' . $field;
            $attributes = ['size' => 50, 'spellcheck' => 'false', 'autocomplete' => 'off'];
            if ($field === 'manager' && ($template[$field] ?? '') !== '') {
                // The manager needs a profile field first; the usual name of the template is only a suggestion.
                $attributes['placeholder'] = $template[$field];
            }
            $mform->addElement('text', $name, get_string('mapping_' . $field, 'local_ltqsso'), $attributes);
            $mform->setType($name, PARAM_RAW_TRIMMED);
            if ($field !== 'manager') {
                $mform->setDefault($name, $template[$field] ?? '');
            }
            $mform->addHelpButton($name, 'mapping_' . $field, 'local_ltqsso');
        }
        $profilefields = compat::profile_fields();
        $options = ['' => get_string('mapping_nomanagerfield', 'local_ltqsso')] + array_map('format_string', $profilefields);
        $mform->addElement('select', 'managerfield', get_string('mapping_managerfield', 'local_ltqsso'), $options);
        $mform->addHelpButton('managerfield', 'mapping_managerfield', 'local_ltqsso');
        if (!$profilefields) {
            $mform->addElement('static', 'noprofilefields', '', get_string(
                'mapping_noprofilefields',
                'local_ltqsso',
                (new \moodle_url('/user/profile/index.php'))->out(false)
            ));
        }
    }

    /**
     * Add the test button, the region for its result and the actions.
     *
     * @return void
     */
    protected function add_actions(): void {
        $mform = $this->_form;
        $mform->addElement('hidden', 'template');
        $mform->setType('template', PARAM_ALPHA);
        $mform->addElement('hidden', 'protocol', $this->protocol());
        $mform->setType('protocol', PARAM_ALPHA);
        $buttons = [
            $mform->createElement(
                'submit',
                'testconnection',
                get_string('testconnection', 'local_ltqsso'),
                ['data-local-ltqsso-test' => $this->protocol()],
                false
            ),
            $mform->createElement('submit', 'submitbutton', get_string('savecontinue', 'local_ltqsso')),
            $mform->createElement('cancel', 'cancel', get_string('back')),
        ];
        $mform->registerNoSubmitButton('testconnection');
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Shared validation of the mapping.
     *
     * @param array $data Submitted data.
     * @param array $required Fields whose claim must not be empty.
     * @return array Errors by element name.
     */
    protected function validate_mapping(array $data, array $required): array {
        $errors = [];
        foreach (providers::FIELDS as $field) {
            $name = 'claim_' . $field;
            if (!array_key_exists($name, $data)) {
                continue;
            }
            $value = (string) $data[$name];
            if (in_array($field, $required, true) && $value === '') {
                $errors[$name] = get_string('required');
            } else if ($value !== clean_param($value, PARAM_NOTAGS) || \core_text::strlen($value) > 255) {
                $errors[$name] = get_string('error_claim', 'local_ltqsso');
            }
        }
        $managerfield = (string) ($data['managerfield'] ?? '');
        $manager = (string) ($data['claim_manager'] ?? '');
        if ($managerfield !== '' && !array_key_exists($managerfield, compat::profile_fields())) {
            $errors['managerfield'] = get_string('required');
        }
        if ($manager !== '' && $managerfield === '' && !isset($errors['claim_manager'])) {
            $errors['managerfield'] = get_string('error_managerfield', 'local_ltqsso');
        }
        return $errors;
    }

    /**
     * Validate an address field.
     *
     * @param string $value Address.
     * @return bool
     */
    protected static function valid_url(string $value): bool {
        return connection_tester::is_valid_url($value);
    }
}
