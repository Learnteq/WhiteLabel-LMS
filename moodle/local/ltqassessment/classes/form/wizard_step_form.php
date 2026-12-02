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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ltqassessment\local\gradescheme\scheme;

/**
 * Base of the four steps of the grade scheme assistant: buttons "Back", "Next" or "Save scheme" and "Cancel", and the
 * check of the input of a step against the scheme.
 *
 * Custom data: scheme (scheme), items (grade items of the course), canletters (bool).
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class wizard_step_form extends \moodleform {
    /**
     * Name of the step, one of wizard::STEPS.
     *
     * @return string
     */
    abstract public function step_name(): string;

    /**
     * Copy the submitted values of the step into a scheme.
     *
     * @param scheme $scheme Scheme of the assistant.
     * @param \stdClass $data Submitted values.
     * @return scheme Changed copy.
     */
    abstract public function update_scheme(scheme $scheme, \stdClass $data): scheme;

    /**
     * Scheme of the custom data.
     *
     * @return scheme
     */
    protected function get_scheme(): scheme {
        return $this->_customdata['scheme'];
    }

    /**
     * Grade items of the custom data.
     *
     * @return \stdClass[]
     */
    protected function get_items(): array {
        return $this->_customdata['items'];
    }

    /**
     * Add the buttons of the step: the main button, "Back" from the second step on, and "Cancel".
     *
     * @param bool $first Whether this is the first step (no "Back").
     * @param string $submitlabel Text of the main button.
     * @return void
     */
    protected function add_step_buttons(bool $first, string $submitlabel): void {
        $mform = $this->_form;
        // The main button comes first, so the Enter key in a text field submits the step and does not go back.
        $buttons = [$mform->createElement('submit', 'submitbutton', $submitlabel)];
        if (!$first) {
            // Registered first, so the core lets the button skip the checks in the browser.
            $mform->registerNoSubmitButton('back');
            $buttons[] = $mform->createElement('submit', 'back', get_string('back'), null, false);
        }
        $buttons[] = $mform->createElement('cancel');
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Whether "Back" was pressed.
     *
     * @return bool
     */
    public function is_back(): bool {
        return $this->is_submitted() && $this->no_submit_button_pressed() && optional_param('back', '', PARAM_RAW) !== '';
    }

    /**
     * Check the input of the step with the rules of the scheme; the messages name category or activity.
     *
     * @param array $data Submitted values.
     * @param array $files Submitted files.
     * @return array Element name to message.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $scheme = $this->update_scheme(clone $this->get_scheme(), (object) $data);
        foreach ($scheme->validate($this->get_items(), $this->step_name()) as $field => $message) {
            if ($this->_form->elementExists($field)) {
                $errors[$field] = $message;
            } else if ($this->_form->elementExists('stepmessages')) {
                $errors['stepmessages'] = isset($errors['stepmessages']) ? $errors['stepmessages'] . ' ' . $message : $message;
            }
        }
        return $errors;
    }
}
