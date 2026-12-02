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

/**
 * Step 2 of the assistant for OpenID Connect: issuer, client and attribute mapping (US-E16-002 AK1, US-E16-014).
 *
 * The confirmation of new accounts and links is on by default. Without it auth_oauth2 of the core links the first login
 * to an existing account with the same e-mail address, so it can only be switched off together with the statement
 * that the provider only sends verified e-mail addresses of the organisation.
 *
 * The client secret is a password field that is never filled: with a stored secret it shows the placeholder
 * "Stored, leave empty to keep it", and an empty field keeps the stored secret.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class oidc_form extends connection_form {
    /**
     * Protocol of the form.
     *
     * @return string
     */
    protected function protocol(): string {
        return providers::OIDC;
    }

    /**
     * Form definition. Custom data: template (template key), hassecret (whether a secret is stored), storedbaseurl
     * (address of the saved issuer).
     *
     * @return void
     */
    protected function definition() {
        global $CFG;
        $mform = $this->_form;
        $template = providers::get((string) ($this->_customdata['template'] ?? 'oidc'));
        $hassecret = !empty($this->_customdata['hassecret']);

        $mform->addElement('header', 'connectionheader', get_string('connection', 'local_ltqsso'));
        $mform->setExpanded('connectionheader');
        $mform->addElement(
            'static',
            'redirecturl',
            get_string('redirecturl', 'local_ltqsso'),
            \html_writer::tag('code', s($CFG->wwwroot . '/admin/oauth2callback.php'))
        );
        $mform->addHelpButton('redirecturl', 'redirecturl', 'local_ltqsso');

        $mform->addElement('text', 'name', get_string('buttonname', 'local_ltqsso'), ['size' => 40]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('required'), 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'buttonname', 'local_ltqsso');

        $mform->addElement(
            'text',
            'baseurl',
            get_string('issuerurl', 'local_ltqsso'),
            ['size' => 60, 'spellcheck' => 'false', 'autocomplete' => 'off', 'placeholder' => $template['url']]
        );
        $mform->setType('baseurl', PARAM_RAW_TRIMMED);
        $mform->addRule('baseurl', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('baseurl', 'issuerurl', 'local_ltqsso');

        $mform->addElement(
            'text',
            'clientid',
            get_string('clientid', 'local_ltqsso'),
            ['size' => 40, 'spellcheck' => 'false', 'autocomplete' => 'off']
        );
        $mform->setType('clientid', PARAM_RAW_TRIMMED);
        $mform->addRule('clientid', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('clientid', 'clientid', 'local_ltqsso');

        $attributes = ['size' => 40, 'autocomplete' => 'new-password'];
        if ($hassecret) {
            $attributes['placeholder'] = get_string('clientsecret_unchanged', 'local_ltqsso');
        }
        $mform->addElement('password', 'clientsecret', get_string('clientsecret', 'local_ltqsso'), $attributes);
        $mform->setType('clientsecret', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('clientsecret', 'clientsecret', 'local_ltqsso');
        if (!$hassecret) {
            $mform->addRule('clientsecret', get_string('required'), 'required', null, 'client');
        }

        $mform->addElement('text', 'loginscopes', get_string('scopes', 'local_ltqsso'), ['size' => 40]);
        $mform->setType('loginscopes', PARAM_RAW_TRIMMED);
        $mform->setDefault('loginscopes', $template['scopes'] ?: 'openid profile email');
        $mform->addHelpButton('loginscopes', 'scopes', 'local_ltqsso');

        $mform->addElement('text', 'alloweddomains', get_string('alloweddomains', 'local_ltqsso'), ['size' => 40]);
        $mform->setType('alloweddomains', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('alloweddomains', 'alloweddomains', 'local_ltqsso');
        if (!empty($template['domainrequired'])) {
            $mform->addRule('alloweddomains', get_string('required'), 'required', null, 'client');
        }

        $mform->addElement(
            'advcheckbox',
            'requireconfirmation',
            get_string('requireconfirmation', 'local_ltqsso'),
            get_string('requireconfirmation_label', 'local_ltqsso')
        );
        // The core links a first login without confirmation to an existing account with the same e-mail address,
        // also to admin accounts. The confirmation is therefore on by default and can only be switched off together
        // with the statement that the provider only sends verified addresses of the organisation.
        $mform->setDefault('requireconfirmation', 1);
        $mform->addHelpButton('requireconfirmation', 'requireconfirmation', 'local_ltqsso');

        $mform->addElement(
            'advcheckbox',
            'emailverified',
            get_string('emailverified', 'local_ltqsso'),
            get_string('emailverified_label', 'local_ltqsso')
        );
        $mform->setDefault('emailverified', 0);
        $mform->addHelpButton('emailverified', 'emailverified', 'local_ltqsso');
        $mform->hideIf('emailverified', 'requireconfirmation', 'checked');

        $mform->addElement('text', 'image', get_string('logourl', 'local_ltqsso'), ['size' => 60]);
        $mform->setType('image', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('image', 'logourl', 'local_ltqsso');

        $this->add_mapping(providers::FIELDS);
        if (!empty($template['note'])) {
            $mform->addElement('static', 'templatenote', '', get_string($template['note'], 'local_ltqsso'));
        }
        $this->add_actions();
    }

    /**
     * Never show a secret again, also not after a failed validation or a test.
     *
     * @return void
     */
    public function definition_after_data() {
        $mform = $this->_form;
        if ($mform->elementExists('clientsecret')) {
            $mform->getElement('clientsecret')->setValue('');
        }
    }

    /**
     * Validation of addresses, secret, domains and mapping.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors by element name.
     */
    public function validation($data, $files) {
        global $CFG;
        $errors = parent::validation($data, $files);
        $template = providers::get((string) ($data['template'] ?? 'oidc'));
        if (!self::valid_url(\local_ltqsso\local\connection_tester::normalise_issuer_url((string) $data['baseurl']))) {
            $errors['baseurl'] = get_string('error_url', 'local_ltqsso');
        }
        $secretempty = trim((string) ($data['clientsecret'] ?? '')) === '';
        if (empty($this->_customdata['hassecret']) && $secretempty) {
            $errors['clientsecret'] = get_string('required');
        } else if ($secretempty && !isset($errors['baseurl'])) {
            // The stored secret stays bound to the saved issuer: a new address needs the secret again.
            $stored = (string) ($this->_customdata['storedbaseurl'] ?? '');
            $normalised = \local_ltqsso\local\connection_tester::normalise_issuer_url((string) $data['baseurl']);
            if ($stored !== '' && $normalised !== \local_ltqsso\local\connection_tester::normalise_issuer_url($stored)) {
                $errors['clientsecret'] = get_string('error_secretforurl', 'local_ltqsso');
            }
        }
        if (!empty($template['domainrequired']) && trim((string) ($data['alloweddomains'] ?? '')) === '') {
            $errors['alloweddomains'] = get_string('error_domainrequired', 'local_ltqsso');
        }
        if (empty($data['requireconfirmation']) && empty($data['emailverified'])) {
            $errors['emailverified'] = get_string('error_emailverified', 'local_ltqsso');
        }
        $image = trim((string) ($data['image'] ?? ''));
        if ($image !== '' && (!self::valid_url($image) || !str_starts_with($image, $CFG->wwwroot . '/'))) {
            $errors['image'] = get_string('error_logourl', 'local_ltqsso');
        }
        return array_merge($errors, $this->validate_mapping($data, ['firstname', 'lastname', 'email']));
    }
}
