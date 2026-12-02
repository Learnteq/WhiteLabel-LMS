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

namespace local_ltqa11y\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ltqa11y\local\report;

/**
 * Form for handling a report of a barrier: status, answer and whether the answer is sent (US-E18-006).
 *
 * Custom data: canreply (bool), whether the reporting person can be reached.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manage_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $options = [];
        foreach (report::STATES as $status) {
            $options[$status] = get_string('status:' . $status, 'local_ltqa11y');
        }
        $mform->addElement('select', 'status', get_string('status', 'local_ltqa11y'), $options);
        $mform->addElement(
            'textarea',
            'resolution',
            get_string('resolution', 'local_ltqa11y'),
            ['rows' => 6, 'cols' => 60, 'maxlength' => report::MAX_RESOLUTION]
        );
        $mform->setType('resolution', PARAM_TEXT);
        $mform->addHelpButton('resolution', 'resolution', 'local_ltqa11y');
        if (!empty($this->_customdata['canreply'])) {
            $mform->addElement(
                'advcheckbox',
                'notify',
                get_string('notifyreporter', 'local_ltqa11y'),
                get_string('notifyreporter_label', 'local_ltqa11y')
            );
            $mform->setDefault('notify', 1);
        } else {
            $mform->addElement(
                'static',
                'noreply',
                get_string('notifyreporter', 'local_ltqa11y'),
                get_string('notifyreporter_none', 'local_ltqa11y')
            );
        }
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Check the length of the answer.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (\core_text::strlen(trim((string) ($data['resolution'] ?? ''))) > report::MAX_RESOLUTION) {
            $errors['resolution'] = get_string('error:toolong', 'local_ltqa11y', report::MAX_RESOLUTION);
        }
        if (!in_array($data['status'] ?? '', report::STATES, true)) {
            $errors['status'] = get_string('required');
        }
        return $errors;
    }
}
