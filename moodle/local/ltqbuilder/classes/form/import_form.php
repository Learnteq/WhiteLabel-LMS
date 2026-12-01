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

namespace local_ltqbuilder\form;

use local_ltqbuilder\local\transfer\importer;

/**
 * Form of the import of a page package (ZIP).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_form extends \moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'package', get_string('importfile', 'local_ltqbuilder'), null, [
            'accepted_types' => ['.zip'],
            'maxbytes' => importer::MAX_TOTAL,
        ]);
        $mform->addRule('package', null, 'required', null, 'client');
        $mform->addHelpButton('package', 'importfile', 'local_ltqbuilder');
        $mform->addElement('select', 'target', get_string('importtarget', 'local_ltqbuilder'), $this->_customdata['targets']);
        $mform->setType('target', PARAM_INT);
        $this->add_action_buttons(true, get_string('import', 'local_ltqbuilder'));
    }
}
