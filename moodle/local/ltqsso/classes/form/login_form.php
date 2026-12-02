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

use local_ltqsso\local\login_settings;
use local_ltqsso\local\status;

/**
 * Step 3 of the assistant: single sign-on as the main way to log in (US-E01-002 AK1, AK2).
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class login_form extends \moodleform {
    /**
     * Form definition. Custom data: emergencyurl (address of the emergency access).
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $radios = [
            $mform->createElement(
                'radio',
                'loginmode',
                '',
                get_string('loginmode_both', 'local_ltqsso'),
                login_settings::MODE_BOTH
            ),
            $mform->createElement(
                'radio',
                'loginmode',
                '',
                get_string('loginmode_ssoonly', 'local_ltqsso'),
                login_settings::MODE_SSOONLY
            ),
        ];
        $mform->addGroup($radios, 'loginmodegroup', get_string('loginmode', 'local_ltqsso'), ['<br>'], false);
        $mform->addHelpButton('loginmodegroup', 'loginmode', 'local_ltqsso');
        $mform->setDefault('loginmode', login_settings::MODE_BOTH);

        $mform->addElement(
            'advcheckbox',
            'emergencyaccess',
            get_string('emergencyaccess', 'local_ltqsso'),
            get_string('emergencyaccess_label', 'local_ltqsso')
        );
        $mform->setDefault('emergencyaccess', 1);
        $mform->addHelpButton('emergencyaccess', 'emergencyaccess', 'local_ltqsso');
        $mform->addElement(
            'static',
            'emergencyurl',
            get_string('emergencyurl', 'local_ltqsso'),
            \html_writer::tag('code', s((string) ($this->_customdata['emergencyurl'] ?? '')))
        );

        $mform->addElement(
            'advcheckbox',
            'setinstructions',
            get_string('setinstructions', 'local_ltqsso'),
            get_string('setinstructions_label', 'local_ltqsso')
        );
        $mform->addHelpButton('setinstructions', 'setinstructions', 'local_ltqsso');

        $buttons = [
            $mform->createElement('submit', 'submitbutton', get_string('savecontinue', 'local_ltqsso')),
            $mform->createElement('cancel', 'cancel', get_string('back')),
        ];
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
    }

    /**
     * "Only single sign-on" needs an active provider, so that nobody is locked out.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors by element name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $mode = (string) ($data['loginmode'] ?? '');
        if (!in_array($mode, [login_settings::MODE_BOTH, login_settings::MODE_SSOONLY], true)) {
            $errors['loginmodegroup'] = get_string('required');
        } else if ($mode === login_settings::MODE_SSOONLY && !status::sso_active()) {
            $errors['loginmodegroup'] = get_string('error_nosso', 'local_ltqsso');
        }
        return $errors;
    }
}
