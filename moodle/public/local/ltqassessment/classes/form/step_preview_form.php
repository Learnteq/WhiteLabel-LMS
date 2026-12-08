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

namespace local_ltqassessment\form;

use local_ltqassessment\local\gradescheme\scheme;

/**
 * Step 4 of the grade scheme assistant: preview of the final grade and confirmation (US-E06-015 AK2).
 *
 * Custom data in addition: previewhtml (rendered preview).
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class step_preview_form extends wizard_step_form {
    /**
     * Name of the step.
     *
     * @return string
     */
    public function step_name(): string {
        return 'preview';
    }

    /**
     * Elements of the step.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('html', $this->_customdata['previewhtml'] ?? '');
        $mform->addElement('static', 'stepmessages', '', '');
        $mform->addElement('advcheckbox', 'confirm', get_string('confirmscheme', 'local_ltqassessment'));
        $this->add_step_buttons(false, get_string('savescheme', 'local_ltqassessment'));
    }

    /**
     * The preview changes nothing in the scheme.
     *
     * @param scheme $scheme Scheme of the assistant.
     * @param \stdClass $data Submitted values.
     * @return scheme
     */
    public function update_scheme(scheme $scheme, \stdClass $data): scheme {
        return clone $scheme;
    }

    /**
     * Check the confirmation and, before saving, the whole scheme again (AK3).
     *
     * @param array $data Submitted values.
     * @param array $files Submitted files.
     * @return array Element name to message.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['confirm'])) {
            $errors['confirm'] = get_string('error_confirm', 'local_ltqassessment');
        }
        $messages = $this->get_scheme()->validate($this->get_items());
        if ($messages) {
            $errors['stepmessages'] = implode(' ', $messages);
        }
        return $errors;
    }
}
