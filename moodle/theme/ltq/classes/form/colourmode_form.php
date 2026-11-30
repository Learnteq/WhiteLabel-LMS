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

namespace theme_ltq\form;

use theme_ltq\local\colour_mode;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Appearance form of the user preferences: light, dark or follow the system setting (US-E12-003 AK6).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class colourmode_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $radios = [];
        foreach (colour_mode::MODES as $mode) {
            $radios[] = $mform->createElement('radio', 'colourmode', '', get_string('colourmode:' . $mode, 'theme_ltq'), $mode);
        }
        $mform->addGroup($radios, 'colourmodegroup', get_string('colourmode', 'theme_ltq'), [' '], false);
        $mform->addHelpButton('colourmodegroup', 'colourmode', 'theme_ltq');
        $mform->setType('colourmode', PARAM_ALPHA);
        $mform->setDefault('colourmode', colour_mode::AUTO);
        $this->add_action_buttons(true);
    }

    /**
     * Validate the choice.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!colour_mode::is_valid($data['colourmode'] ?? null)) {
            $errors['colourmodegroup'] = get_string('required');
        }
        return $errors;
    }
}
