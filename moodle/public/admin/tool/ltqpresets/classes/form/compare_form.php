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

namespace tool_ltqpresets\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to choose two presets for a comparison.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class compare_form extends \moodleform {
    /**
     * Form definition. Custom data: options, a list of preset names indexed by identifier.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;
        $options = $this->_customdata['options'];
        $mform->addElement('select', 'a', get_string('compare_a', 'tool_ltqpresets'), $options);
        $mform->setType('a', PARAM_ALPHANUMEXT);
        $mform->addElement('select', 'b', get_string('compare_b', 'tool_ltqpresets'), $options);
        $mform->setType('b', PARAM_ALPHANUMEXT);
        $this->add_action_buttons(false, get_string('compare_submit', 'tool_ltqpresets'));
    }
}
