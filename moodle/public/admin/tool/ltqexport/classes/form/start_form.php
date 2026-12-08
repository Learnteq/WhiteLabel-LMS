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

namespace tool_ltqexport\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use tool_ltqexport\local\access;

/**
 * Form to start an export of courses (US-E20-002): courses of a category or a list of courses, with or without user
 * data. Only normal selection fields are used, so that the form works with assistive technology and on narrow screens.
 *
 * Custom data: categories (id to name, 0 for all courses of the site), categoryid (preselected category), userdata
 * (bool, whether the person may export user data).
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class start_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->updateAttributes(['class' => $mform->getAttribute('class') . ' tool-ltqexport-form']);
        $mform->addElement('hidden', 'contextcategory', (int) ($this->_customdata['contextcategory'] ?? 0));
        $mform->setType('contextcategory', PARAM_INT);

        $mform->addElement('select', 'scope', get_string('scope', 'tool_ltqexport'), [
            access::SCOPE_CATEGORY => get_string('scope_category', 'tool_ltqexport'),
            access::SCOPE_LIST => get_string('scope_list', 'tool_ltqexport'),
        ]);
        $mform->addHelpButton('scope', 'scope', 'tool_ltqexport');

        // The field has its own name: the page parameter categoryid of the category page is a hidden field of the form,
        // and hideIf would switch it off together with a field of the same name.
        $categories = (array) ($this->_customdata['categories'] ?? []);
        $mform->addElement('select', 'exportcategory', get_string('category', 'tool_ltqexport'), $categories);
        if (isset($this->_customdata['categoryid']) && array_key_exists($this->_customdata['categoryid'], $categories)) {
            $mform->setDefault('exportcategory', (int) $this->_customdata['categoryid']);
        }
        $mform->hideIf('exportcategory', 'scope', 'neq', access::SCOPE_CATEGORY);

        $mform->addElement(
            'advcheckbox',
            'includesub',
            get_string('includesub', 'tool_ltqexport'),
            get_string('includesub_label', 'tool_ltqexport')
        );
        $mform->setDefault('includesub', 1);
        $mform->hideIf('includesub', 'scope', 'neq', access::SCOPE_CATEGORY);

        $mform->addElement(
            'textarea',
            'courselist',
            get_string('courselist', 'tool_ltqexport'),
            ['rows' => 6, 'cols' => 50]
        );
        $mform->setType('courselist', PARAM_TEXT);
        $mform->addHelpButton('courselist', 'courselist', 'tool_ltqexport');
        $mform->hideIf('courselist', 'scope', 'neq', access::SCOPE_LIST);

        if (!empty($this->_customdata['userdata'])) {
            $mform->addElement(
                'advcheckbox',
                'userdata',
                get_string('userdata', 'tool_ltqexport'),
                get_string('userdata_label', 'tool_ltqexport')
            );
            $mform->setDefault('userdata', 0);
            $mform->addHelpButton('userdata', 'userdata', 'tool_ltqexport');
        } else {
            $mform->addElement('hidden', 'userdata', 0);
            $mform->setType('userdata', PARAM_BOOL);
            $mform->addElement(
                'static',
                'nouserdata',
                get_string('userdata', 'tool_ltqexport'),
                get_string('userdata_none', 'tool_ltqexport')
            );
        }

        $this->add_action_buttons(false, get_string('startexport', 'tool_ltqexport'));
    }

    /**
     * Check the selection with the rights of the current person.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors by field name.
     */
    public function validation($data, $files) {
        global $USER;
        $errors = parent::validation($data, $files);
        if (!empty($data['userdata']) && empty($this->_customdata['userdata'])) {
            $errors['scope'] = get_string('error_nopermissionuserdata', 'tool_ltqexport', '');
        }
        [, , $requesterrors] = access::check_request(self::to_request((object) $data), (int) $USER->id);
        if (isset($requesterrors['categoryid'])) {
            $requesterrors['exportcategory'] = $requesterrors['categoryid'];
            unset($requesterrors['categoryid']);
        }
        return $errors + $requesterrors;
    }

    /**
     * Request for access::check_request() and access::start() from the submitted data of the form.
     *
     * @param \stdClass $data Submitted data.
     * @return \stdClass Request with scope, categoryid, includesub, courselist and userdata.
     */
    public static function to_request(\stdClass $data): \stdClass {
        return (object) [
            'scope' => (string) ($data->scope ?? access::SCOPE_CATEGORY),
            'categoryid' => (int) ($data->exportcategory ?? 0),
            'includesub' => !empty($data->includesub),
            'courselist' => (string) ($data->courselist ?? ''),
            'userdata' => !empty($data->userdata),
        ];
    }
}
