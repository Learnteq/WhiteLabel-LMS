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
 * Step 2 of the grade scheme assistant: assignment of the graded activities to the categories.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class step_assignment_form extends wizard_step_form {
    /**
     * Name of the step.
     *
     * @return string
     */
    public function step_name(): string {
        return 'assignment';
    }

    /**
     * Elements of the step.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $scheme = $this->get_scheme();
        $options = [];
        if ($scheme->type !== scheme::TYPE_WEIGHTED || !$scheme->categories) {
            $options[scheme::NO_CATEGORY] = get_string('nocategory', 'local_ltqassessment');
        }
        foreach ($scheme->categories as $index => $category) {
            $options[$index] = $category['name'];
        }
        $mform->addElement('static', 'stepmessages', '', s(get_string('assignment_desc', 'local_ltqassessment')));
        foreach ($this->get_items() as $item) {
            $identifier = empty($item->excluded) ? 'itemlabel' : 'itemlabel_excluded';
            $label = get_string($identifier, 'local_ltqassessment', (object) [
                'name' => $item->name,
                'points' => format_float($item->max, -1),
            ]);
            $name = 'item_' . $item->id;
            $mform->addElement('select', $name, s($label), $options);
            $default = $scheme->category_of((int) $item->id);
            $mform->setDefault($name, isset($options[$default]) ? $default : array_key_first($options));
        }
        $this->add_step_buttons(false, get_string('next'));
    }

    /**
     * Copy the assignment into the scheme.
     *
     * @param scheme $scheme Scheme of the assistant.
     * @param \stdClass $data Submitted values.
     * @return scheme
     */
    public function update_scheme(scheme $scheme, \stdClass $data): scheme {
        $result = clone $scheme;
        foreach ($this->get_items() as $item) {
            $value = $data->{'item_' . $item->id} ?? scheme::NO_CATEGORY;
            $index = (int) $value;
            $result->assignment[(int) $item->id] = isset($scheme->categories[$index]) ? $index : scheme::NO_CATEGORY;
        }
        return $result;
    }
}
