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

namespace report_ltqprogress\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for one message to several participants of the course report (US-E10-002 AK2).
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class message_form extends \moodleform {
    /**
     * Define the form. Custom data: names (string[]) of the recipients.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'recipients');
        $mform->setType('recipients', PARAM_SEQUENCE);
        $mform->addElement('hidden', 'inactive');
        $mform->setType('inactive', PARAM_BOOL);

        $mform->addElement(
            'static',
            'recipientnames',
            get_string('recipients', 'report_ltqprogress'),
            s(implode(', ', $this->_customdata['names']))
        );

        $mform->addElement('textarea', 'message', get_string('message', 'report_ltqprogress'), ['rows' => 8, 'cols' => 60]);
        $mform->setType('message', PARAM_TEXT);
        $mform->addRule('message', get_string('required'), 'required', null, 'client');
        $mform->addRule(
            'message',
            get_string('maximumchars', '', \core_message\api::MESSAGE_MAX_LENGTH),
            'maxlength',
            \core_message\api::MESSAGE_MAX_LENGTH,
            'client'
        );

        $this->add_action_buttons(true, get_string('sendmessage', 'report_ltqprogress'));
    }

    /**
     * A message of blanks only is empty.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (trim((string) ($data['message'] ?? '')) === '') {
            $errors['message'] = get_string('required');
        }
        return $errors;
    }
}
