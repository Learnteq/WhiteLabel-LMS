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
 * Step 3 of the grade scheme assistant: weights of weighted categories in percent, or the pass mark.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class step_weights_form extends wizard_step_form {
    /**
     * Name of the step.
     *
     * @return string
     */
    public function step_name(): string {
        return 'weights';
    }

    /**
     * Elements of the step.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $scheme = $this->get_scheme();
        $max = $scheme->category_max($this->get_items());
        $mform->addElement('static', 'stepmessages', '', '');

        if ($scheme->type === scheme::TYPE_WEIGHTED) {
            $mform->addElement('static', 'weightsintro', '', s(get_string('weights_desc', 'local_ltqassessment')));
            foreach ($scheme->categories as $index => $category) {
                $name = 'weight_' . $index;
                $mform->addElement('text', $name, s(get_string('weightlabel', 'local_ltqassessment', (object) [
                    'name' => $category['name'],
                    'points' => format_float($max[$index], -1),
                ])), ['size' => 6, 'inputmode' => 'decimal']);
                $mform->setType($name, PARAM_RAW_TRIMMED);
                $mform->setDefault($name, format_float($category['weight'], -1));
            }
            $mform->addElement(
                'static',
                'weightsum',
                get_string('weightsum', 'local_ltqassessment'),
                s(get_string('weightsum_value', 'local_ltqassessment', format_float($scheme->weight_sum(), -1)))
            );
        } else {
            $mform->addElement('static', 'weightsintro', '', s(get_string('noweights_desc', 'local_ltqassessment')));
            foreach ($scheme->categories as $index => $category) {
                $mform->addElement(
                    'static',
                    'weight_' . $index,
                    s($category['name']),
                    s(get_string('pointsvalue', 'local_ltqassessment', format_float($max[$index], -1)))
                );
            }
        }
        if ($scheme->type === scheme::TYPE_PASSFAIL || $scheme->letters === 'passfail') {
            $mform->addElement(
                'text',
                'passpercent',
                get_string('passpercent', 'local_ltqassessment'),
                ['size' => 6, 'inputmode' => 'decimal']
            );
            $mform->setType('passpercent', PARAM_RAW_TRIMMED);
            $mform->setDefault('passpercent', format_float($scheme->passpercent, -1));
            $mform->addHelpButton('passpercent', 'passpercent', 'local_ltqassessment');
        }
        $this->add_step_buttons(false, get_string('next'));
    }

    /**
     * Copy weights and pass mark into the scheme. Input with a comma or a point is accepted.
     *
     * @param scheme $scheme Scheme of the assistant.
     * @param \stdClass $data Submitted values.
     * @return scheme
     */
    public function update_scheme(scheme $scheme, \stdClass $data): scheme {
        $result = clone $scheme;
        if ($scheme->type === scheme::TYPE_WEIGHTED) {
            foreach ($result->categories as $index => $category) {
                $raw = (string) ($data->{'weight_' . $index} ?? '');
                $value = unformat_float($raw, true);
                $result->categories[$index]['weight'] = $value === false || $value === null ? -1.0 : (float) $value;
            }
        }
        if (isset($data->passpercent)) {
            $value = unformat_float((string) $data->passpercent, true);
            $result->passpercent = $value === false || $value === null ? -1.0 : (float) $value;
        }
        return $result;
    }
}
