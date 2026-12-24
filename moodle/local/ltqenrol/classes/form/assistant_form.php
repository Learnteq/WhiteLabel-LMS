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

namespace local_ltqenrol\form;

use local_ltqenrol\local\assistant;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form of the enrolment assistant: one section per enrolment method of the core (US-E16-005).
 *
 * @package    local_ltqenrol
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assistant_form extends \moodleform {
    /**
     * Define the form. Custom data: course (stdClass).
     *
     * @return void
     */
    protected function definition() {
        global $DB;
        $mform = $this->_form;
        $course = $this->_customdata['course'];
        $methods = assistant::methods($course);
        $roles = assistant::roles($course);
        $keyattributes = ['maxlength' => assistant::KEY_MAXLENGTH];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        if (isset($methods['self'])) {
            $mform->addElement('header', 'selfheader', get_string('selfheader', 'local_ltqenrol'));
            $mform->setExpanded('selfheader');
            $mform->addElement('advcheckbox', 'selfenabled', get_string('selfenabled', 'local_ltqenrol'));
            $mform->addHelpButton('selfenabled', 'selfenabled', 'local_ltqenrol');
            $mform->addElement('passwordunmask', 'selfkey', get_string('selfkey', 'local_ltqenrol'), $keyattributes);
            $mform->setType('selfkey', PARAM_RAW);
            $mform->hideIf('selfkey', 'selfenabled', 'notchecked');
            $current = (int) ($this->_customdata['selfrole'] ?? 0);
            $options = $roles;
            if ($current && !isset($options[$current]) && ($role = $DB->get_record('role', ['id' => $current]))) {
                $options[$current] = role_get_name($role, \context_course::instance($course->id), ROLENAME_BOTH);
            }
            $mform->addElement('select', 'selfrole', get_string('role'), $options);
            $mform->setType('selfrole', PARAM_INT);
            $mform->hideIf('selfrole', 'selfenabled', 'notchecked');
        }

        if (isset($methods['guest'])) {
            $mform->addElement('header', 'guestheader', get_string('guestheader', 'local_ltqenrol'));
            $mform->setExpanded('guestheader');
            $mform->addElement('advcheckbox', 'guestenabled', get_string('guestenabled', 'local_ltqenrol'));
            $mform->addHelpButton('guestenabled', 'guestenabled', 'local_ltqenrol');
            $mform->addElement('passwordunmask', 'guestkey', get_string('guestkey', 'local_ltqenrol'), $keyattributes);
            $mform->setType('guestkey', PARAM_RAW);
            $mform->hideIf('guestkey', 'guestenabled', 'notchecked');
        }

        if (isset($methods['cohort'])) {
            $mform->addElement('header', 'cohortheader', get_string('cohortheader', 'local_ltqenrol'));
            $mform->setExpanded('cohortheader');
            $cohorts = assistant::cohorts($course);
            if ($cohorts) {
                $mform->addElement(
                    'select',
                    'cohortid',
                    get_string('cohortid', 'local_ltqenrol'),
                    [0 => get_string('cohortnone', 'local_ltqenrol')] + $cohorts
                );
                $mform->setType('cohortid', PARAM_INT);
                $mform->addHelpButton('cohortid', 'cohortid', 'local_ltqenrol');
                $mform->addElement('select', 'cohortrole', get_string('role'), [0 => get_string('none')] + $roles);
                $mform->setType('cohortrole', PARAM_INT);
            } else {
                $mform->addElement('static', 'cohortempty', '', get_string('cohortempty', 'local_ltqenrol'));
            }
        }

        if (isset($methods['meta'])) {
            $mform->addElement('header', 'metaheader', get_string('metaheader', 'local_ltqenrol'));
            $mform->setExpanded('metaheader');
            $mform->addElement('course', 'metacourse', get_string('metacourse', 'local_ltqenrol'), [
                'multiple' => false,
                'exclude' => [$course->id, SITEID],
                'requiredcapabilities' => ['enrol/meta:selectaslinked'],
            ]);
            $mform->addHelpButton('metacourse', 'metacourse', 'local_ltqenrol');
        }

        if ($methods) {
            $this->add_action_buttons(true, get_string('savechanges'));
        }
    }

    /**
     * Check the data with the rules of the enrolment plugins of the core.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        return parent::validation($data, $files) + assistant::validate($this->_customdata['course'], $data);
    }
}
