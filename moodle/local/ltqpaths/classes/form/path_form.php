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

namespace local_ltqpaths\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form of the learning path assistant: confirmation and the choice to replace other restrictions (US-E07-004 AK2).
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class path_form extends \moodleform {
    /**
     * Define the form. Custom data: restricted (number of activities with another restriction).
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        if (!empty($this->_customdata['restricted'])) {
            $mform->addElement('advcheckbox', 'overwrite', get_string('overwrite', 'local_ltqpaths'));
            $mform->addHelpButton('overwrite', 'overwrite', 'local_ltqpaths');
        }
        $this->add_action_buttons(true, get_string('apply', 'local_ltqpaths'));
    }
}
