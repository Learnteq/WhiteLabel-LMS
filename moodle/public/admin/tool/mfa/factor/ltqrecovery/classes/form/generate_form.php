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

namespace factor_ltqrecovery\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use factor_ltqrecovery\local\reauth;

/**
 * Form to confirm the generation of recovery codes (Forms API).
 *
 * Custom data: user (person), method (reauth::METHOD_PASSWORD or reauth::METHOD_RECENTLOGIN), regenerate (whether a
 * set exists that loses its validity).
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class generate_form extends \moodleform {
    /**
     * Form elements.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $method = $this->_customdata['method'];
        $regenerate = !empty($this->_customdata['regenerate']);

        if ($method === reauth::METHOD_PASSWORD) {
            $mform->addElement('password', 'password', get_string('currentpassword', 'factor_ltqrecovery'), [
                'autocomplete' => 'current-password',
                'size' => 30,
            ]);
            $mform->setType('password', PARAM_RAW);
            $mform->addRule('password', get_string('required'), 'required', null, 'server');
            $mform->addHelpButton('password', 'currentpassword', 'factor_ltqrecovery');
        } else {
            $mform->addElement(
                'static',
                'recentlogin',
                get_string('confirmation', 'factor_ltqrecovery'),
                get_string('recentloginok', 'factor_ltqrecovery')
            );
        }

        $mform->addElement('hidden', 'token', reauth::get_token());
        $mform->setType('token', PARAM_ALPHANUM);

        $label = get_string($regenerate ? 'regenerate' : 'generate', 'factor_ltqrecovery');
        $this->add_action_buttons(true, $label);
    }

    /**
     * Check the one-time token and the renewed confirmation; on success the confirmation is recorded.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors by field.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $user = $this->_customdata['user'];
        $method = $this->_customdata['method'];
        $field = $method === reauth::METHOD_PASSWORD ? 'password' : 'recentlogin';

        if (!reauth::check_token((string) ($data['token'] ?? ''))) {
            $errors[$field] = get_string('error:expired', 'factor_ltqrecovery');
            return $errors;
        }
        if ($method === reauth::METHOD_PASSWORD) {
            if (reauth::is_blocked()) {
                $errors[$field] = get_string('error:toomanyattempts', 'factor_ltqrecovery');
            } else if (!reauth::check_password($user, (string) ($data['password'] ?? ''))) {
                $errors[$field] = reauth::is_blocked()
                    ? get_string('error:toomanyattempts', 'factor_ltqrecovery')
                    : get_string('error:wrongpassword', 'factor_ltqrecovery');
            }
        } else if (!reauth::is_login_recent($user)) {
            $errors[$field] = get_string('error:loginnotrecent', 'factor_ltqrecovery');
        }
        if (!$errors) {
            reauth::confirm($user);
        }
        return $errors;
    }
}
