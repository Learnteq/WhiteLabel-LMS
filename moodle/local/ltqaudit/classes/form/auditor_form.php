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

namespace local_ltqaudit\form;

use local_ltqaudit\local\auditors;
use local_ltqaudit\local\compat;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to grant a person read access to the security log until a date (US-E25-001 AK1).
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class auditor_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('text', 'username', get_string('auditor:username', 'local_ltqaudit'), ['maxlength' => 100]);
        $mform->setType('username', PARAM_RAW_TRIMMED);
        $mform->addRule('username', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('username', 'auditor:username', 'local_ltqaudit');
        $mform->addElement('date_time_selector', 'timeexpires', get_string('auditor:expires', 'local_ltqaudit'));
        $mform->setDefault('timeexpires', compat::now() + auditors::DEFAULT_DAYS * DAYSECS);
        $this->add_action_buttons(false, get_string('auditor:add', 'local_ltqaudit'));
    }

    /**
     * Check the account and the date.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors by field.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $userid = auditors::find_user((string) ($data['username'] ?? ''));
        if (!$userid) {
            $errors['username'] = get_string('auditor:error:usernotfound', 'local_ltqaudit');
            return $errors;
        }
        if ($problem = auditors::problem($userid, (int) ($data['timeexpires'] ?? 0))) {
            $field = $problem[0] === 'auditor:error:usernotfound' ? 'username' : 'timeexpires';
            $errors[$field] = get_string($problem[0], 'local_ltqaudit', $problem[1]);
        }
        return $errors;
    }
}
