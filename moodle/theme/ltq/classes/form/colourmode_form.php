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

use theme_ltq\local\appearance;
use theme_ltq\local\colour_mode;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Appearance form of the user preferences: text size, colour mode, font and motion (US-E01-008, US-E12-003 AK6).
 *
 * The colour mode is offered while colour modes are available on the site.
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
        $sizes = [];
        foreach (appearance::FONTSCALES as $size) {
            $sizes[$size] = get_string('appearance:fontscale:' . $size, 'theme_ltq');
        }
        $this->add_choice('fontscale', get_string('appearance:fontscale', 'theme_ltq'), $sizes);
        if (colour_mode::is_enabled()) {
            $modes = [];
            foreach (colour_mode::MODES as $mode) {
                $modes[$mode] = get_string('colourmode:' . $mode, 'theme_ltq');
            }
            $this->add_choice('colourmode', get_string('colourmode', 'theme_ltq'), $modes);
            $mform->addHelpButton('colourmodegroup', 'colourmode', 'theme_ltq');
            $mform->setDefault('colourmode', colour_mode::AUTO);
        }
        $this->add_choice('readablefont', get_string('appearance:font', 'theme_ltq'), [
            '0' => get_string('appearance:font:theme', 'theme_ltq'),
            '1' => get_string('appearance:font:readable', 'theme_ltq'),
        ]);
        $this->add_choice('motion', get_string('appearance:motion', 'theme_ltq'), [
            'system' => get_string('appearance:motion:system', 'theme_ltq'),
            'reduce' => get_string('appearance:motion:reduce', 'theme_ltq'),
        ]);
        $this->add_action_buttons(true);
    }

    /**
     * Add a group of radio buttons.
     *
     * @param string $name Name of the field; the group is named <name>group.
     * @param string $label Label of the group.
     * @param array $choices Value => label.
     */
    protected function add_choice(string $name, string $label, array $choices): void {
        $mform = $this->_form;
        $radios = [];
        foreach ($choices as $value => $text) {
            $radios[] = $mform->createElement('radio', $name, '', $text, (string) $value);
        }
        $mform->addGroup($radios, $name . 'group', $label, [' '], false);
        $mform->setType($name, PARAM_ALPHANUM);
    }

    /**
     * Validate the choices.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (colour_mode::is_enabled() && !colour_mode::is_valid($data['colourmode'] ?? null)) {
            $errors['colourmodegroup'] = get_string('required');
        }
        $fields = [
            'fontscale' => appearance::PREF_FONTSCALE,
            'readablefont' => appearance::PREF_READABLEFONT,
            'motion' => appearance::PREF_MOTION,
        ];
        foreach ($fields as $field => $preference) {
            if (!appearance::is_valid($preference, (string) ($data[$field] ?? ''))) {
                $errors[$field . 'group'] = get_string('required');
            }
        }
        return $errors;
    }
}
