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

use local_ltqassessment\local\gradescheme\letters;
use local_ltqassessment\local\gradescheme\scheme;

/**
 * Step 1 of the grade scheme assistant: type of the scheme, grade letters and names of the categories.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class step_schema_form extends wizard_step_form {
    /**
     * Name of the step.
     *
     * @return string
     */
    public function step_name(): string {
        return 'schema';
    }

    /**
     * Elements of the step.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $scheme = $this->get_scheme();

        $radios = [];
        foreach (scheme::TYPES as $type) {
            $radios[] = $mform->createElement('radio', 'type', '', get_string('type_' . $type, 'local_ltqassessment'), $type);
        }
        $mform->addGroup($radios, 'typegroup', get_string('type', 'local_ltqassessment'), \html_writer::empty_tag('br'), false);
        $mform->addHelpButton('typegroup', 'type', 'local_ltqassessment');
        $mform->setDefault('type', $scheme->type);

        $options = [];
        foreach (letters::SCHEMES as $key) {
            $options[$key] = get_string('letters_' . $key, 'local_ltqassessment');
        }
        if (empty($this->_customdata['canletters'])) {
            $options = [letters::KEEP => $options[letters::KEEP]];
        }
        $mform->addElement('select', 'letters', get_string('letters', 'local_ltqassessment'), $options);
        $mform->addHelpButton('letters', 'letters', 'local_ltqassessment');
        $mform->setDefault('letters', isset($options[$scheme->letters]) ? $scheme->letters : letters::KEEP);

        $mform->addElement(
            'static',
            'categoriesintro',
            get_string('categories', 'local_ltqassessment'),
            s(get_string('categories_desc', 'local_ltqassessment', scheme::MAX_CATEGORIES))
        );
        for ($i = 0; $i < scheme::MAX_CATEGORIES; $i++) {
            $mform->addElement(
                'text',
                'category_' . $i,
                get_string('categoryn', 'local_ltqassessment', $i + 1),
                ['maxlength' => 255, 'size' => 40]
            );
            $mform->setType('category_' . $i, PARAM_TEXT);
            $mform->setDefault('category_' . $i, $scheme->categories[$i]['name'] ?? '');
        }

        $this->add_step_buttons(true, get_string('next'));
    }

    /**
     * Copy type, letters and categories into the scheme. Assignments and weights follow the category names.
     *
     * @param scheme $scheme Scheme of the assistant.
     * @param \stdClass $data Submitted values.
     * @return scheme
     */
    public function update_scheme(scheme $scheme, \stdClass $data): scheme {
        $byname = [];
        foreach ($scheme->categories as $index => $category) {
            $byname[\core_text::strtolower($category['name'])] = $index;
        }
        $categories = [];
        $map = [];
        for ($i = 0; $i < scheme::MAX_CATEGORIES; $i++) {
            $name = trim((string) ($data->{'category_' . $i} ?? ''));
            if ($name === '') {
                continue;
            }
            $old = $byname[\core_text::strtolower($name)] ?? null;
            if ($old !== null) {
                $map[$old] = count($categories);
            }
            $categories[] = ['name' => $name, 'weight' => $old !== null ? $scheme->categories[$old]['weight'] : 0.0];
        }
        $assignment = [];
        foreach ($scheme->assignment as $itemid => $index) {
            $assignment[$itemid] = $map[$index] ?? scheme::NO_CATEGORY;
        }
        return scheme::from_array([
            'type' => (string) ($data->type ?? $scheme->type),
            'letters' => (string) ($data->letters ?? $scheme->letters),
            'passpercent' => $scheme->passpercent,
            'categories' => $categories,
            'assignment' => $assignment,
        ]);
    }

    /**
     * Check the names of the categories on their fields.
     *
     * @param array $data Submitted values.
     * @param array $files Submitted files.
     * @return array Element name to message.
     */
    public function validation($data, $files) {
        $errors = [];
        $seen = [];
        $count = 0;
        for ($i = 0; $i < scheme::MAX_CATEGORIES; $i++) {
            $name = trim((string) ($data['category_' . $i] ?? ''));
            if ($name === '') {
                continue;
            }
            $count++;
            $key = \core_text::strtolower($name);
            if (isset($seen[$key])) {
                $errors['category_' . $i] = get_string('error_categoryduplicate', 'local_ltqassessment', $name);
            }
            $seen[$key] = true;
        }
        if (($data['type'] ?? '') === scheme::TYPE_WEIGHTED && !$count) {
            $errors['category_0'] = get_string('error_nocategories', 'local_ltqassessment');
        }
        if (!in_array($data['type'] ?? '', scheme::TYPES, true)) {
            $errors['typegroup'] = get_string('required');
        }
        return $errors;
    }
}
