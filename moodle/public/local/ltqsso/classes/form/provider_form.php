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

use local_ltqsso\local\providers;

/**
 * Step 1 of the assistant: template of the identity provider, which also decides the protocol.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider_form extends \moodleform {
    /**
     * Form definition. Custom data: saml2 (whether auth_saml2 is installed).
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $radios = [];
        foreach (providers::all() as $key => $template) {
            $label = get_string('template_' . $key, 'local_ltqsso') . ' (' .
                get_string('protocol_' . $template['protocol'], 'local_ltqsso') . ')';
            $radios[] = $mform->createElement('radio', 'template', '', $label, $key);
        }
        $mform->addGroup($radios, 'templategroup', get_string('template', 'local_ltqsso'), ['<br>'], false);
        $mform->addHelpButton('templategroup', 'template', 'local_ltqsso');
        $mform->addRule('templategroup', get_string('required'), 'required', null, 'client');
        $mform->setDefault('template', 'oidc');
        if (empty($this->_customdata['saml2'])) {
            $mform->addElement('static', 'saml2hint', '', get_string('saml2missing_short', 'local_ltqsso'));
        }
        $this->add_action_buttons(false, get_string('continue'));
    }

    /**
     * Validation of the template.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors by element name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!providers::exists((string) ($data['template'] ?? ''))) {
            $errors['templategroup'] = get_string('required');
        }
        return $errors;
    }
}
