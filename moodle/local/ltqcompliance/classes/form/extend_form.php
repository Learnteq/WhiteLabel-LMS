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

namespace local_ltqcompliance\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form of an individual change of the deadline with a reason (US-E11-002 AK3).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class extend_form extends \moodleform {
    /**
     * Elements of the form.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('date_selector', 'timedue', get_string('newdeadline', 'local_ltqcompliance'));
        $mform->addElement('text', 'reason', get_string('reason', 'local_ltqcompliance'), ['size' => 60, 'maxlength' => 255]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * The reason must not be empty and the new deadline must not be a day before today.
     *
     * @param array $data Submitted values.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        global $USER;
        $errors = parent::validation($data, $files);
        if (trim((string) ($data['reason'] ?? '')) === '') {
            $errors['reason'] = get_string('required');
        }
        $due = \local_ltqcompliance\local\rule::end_of_day_for((int) ($data['timedue'] ?? 0), (int) $USER->id);
        if ($due < \local_ltqcompliance\local\compat::now()) {
            $errors['timedue'] = get_string('error:pastdeadline', 'local_ltqcompliance');
        }
        return $errors;
    }
}
