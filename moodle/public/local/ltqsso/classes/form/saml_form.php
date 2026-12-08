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

use local_ltqsso\local\providers;
use local_ltqsso\local\saml;

/**
 * Step 2 of the assistant for SAML 2.0 with auth_saml2: metadata of the identity provider and attribute mapping
 * (US-E16-001 AK1, AK2 in part, US-E16-014).
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class saml_form extends connection_form {
    /**
     * Protocol of the form.
     *
     * @return string
     */
    protected function protocol(): string {
        return providers::SAML;
    }

    /**
     * Form definition. Custom data: template (template key), foreignconfig (whether auth_saml2 already has a
     * configuration that the assistant did not write).
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $template = providers::get((string) ($this->_customdata['template'] ?? 'saml'));

        $mform->addElement('header', 'connectionheader', get_string('connection', 'local_ltqsso'));
        $mform->setExpanded('connectionheader');
        $mform->addElement(
            'static',
            'spmetadata',
            get_string('spmetadata', 'local_ltqsso'),
            \html_writer::tag('code', s(saml::sp_metadata_url()->out(false)))
        );
        $mform->addHelpButton('spmetadata', 'spmetadata', 'local_ltqsso');

        $mform->addElement('text', 'name', get_string('buttonname', 'local_ltqsso'), ['size' => 40]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('required'), 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'buttonname', 'local_ltqsso');

        $mform->addElement(
            'textarea',
            'idpmetadata',
            get_string('idpmetadata', 'local_ltqsso'),
            ['rows' => 4, 'cols' => 60, 'spellcheck' => 'false', 'placeholder' => $template['url']]
        );
        $mform->setType('idpmetadata', PARAM_RAW_TRIMMED);
        $mform->addRule('idpmetadata', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('idpmetadata', 'idpmetadata', 'local_ltqsso');

        $mform->addElement('text', 'spentityid', get_string('spentityid', 'local_ltqsso'), ['size' => 60]);
        $mform->setType('spentityid', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('spentityid', 'spentityid', 'local_ltqsso');

        $mform->addElement('select', 'mdlattr', get_string('mdlattr', 'local_ltqsso'), [
            'username' => get_string('username'),
            'email' => get_string('email'),
            'idnumber' => get_string('idnumber'),
        ]);
        $mform->addHelpButton('mdlattr', 'mdlattr', 'local_ltqsso');

        $mform->addElement(
            'advcheckbox',
            'autocreate',
            get_string('autocreate', 'local_ltqsso'),
            get_string('autocreate_label', 'local_ltqsso')
        );
        $mform->setDefault('autocreate', 1);

        $mform->addElement(
            'advcheckbox',
            'wantassertionssigned',
            get_string('wantassertionssigned', 'local_ltqsso'),
            get_string('wantassertionssigned_label', 'local_ltqsso')
        );
        $mform->setDefault('wantassertionssigned', 1);
        $mform->addHelpButton('wantassertionssigned', 'wantassertionssigned', 'local_ltqsso');

        $this->add_mapping(providers::FIELDS);
        if (!empty($this->_customdata['foreignconfig'])) {
            // The plugin auth_saml2 was configured outside of the assistant: replace it only on purpose (backup is kept).
            $mform->addElement(
                'advcheckbox',
                'overwritesaml',
                get_string('overwritesaml', 'local_ltqsso'),
                get_string('overwritesaml_label', 'local_ltqsso')
            );
        }
        $this->add_actions();
    }

    /**
     * Validation of metadata and mapping.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors by element name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $metadata = trim((string) ($data['idpmetadata'] ?? ''));
        if (!str_starts_with($metadata, '<') && !self::valid_url($metadata)) {
            $errors['idpmetadata'] = get_string('error_metadata', 'local_ltqsso');
        }
        if (!empty($this->_customdata['foreignconfig']) && empty($data['overwritesaml'])) {
            $errors['overwritesaml'] = get_string('error_overwritesaml', 'local_ltqsso');
        }
        $entityid = trim((string) ($data['spentityid'] ?? ''));
        if ($entityid !== '' && $entityid !== clean_param($entityid, PARAM_NOTAGS)) {
            $errors['spentityid'] = get_string('error_claim', 'local_ltqsso');
        }
        return array_merge($errors, $this->validate_mapping($data, ['firstname', 'lastname', 'email', 'username']));
    }
}
