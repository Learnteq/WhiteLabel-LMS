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

namespace local_ltqteamview\form;

use local_ltqteamview\local\importer;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');
require_once($CFG->libdir . '/csvlib.class.php');

/**
 * Form of the import of line managers: CSV file, encoding, delimiter, preview or import.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_form extends \moodleform {
    /**
     * Elements of the form.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'csvfile', get_string('import:file', 'local_ltqteamview'), null, [
            'accepted_types' => ['.csv', '.txt'],
            'maxbytes' => importer::MAX_BYTES,
        ]);
        $mform->addRule('csvfile', null, 'required');
        $mform->addHelpButton('csvfile', 'import:file', 'local_ltqteamview');

        $mform->addElement('select', 'encoding', get_string('import:encoding', 'local_ltqteamview'), \core_text::get_encodings());
        $mform->setDefault('encoding', 'UTF-8');

        $mform->addElement(
            'select',
            'delimiter',
            get_string('import:delimiter', 'local_ltqteamview'),
            \csv_import_reader::get_delimiter_list()
        );
        $mform->setDefault('delimiter', 'comma');

        $buttons = [
            $mform->createElement('submit', 'preview', get_string('import:preview', 'local_ltqteamview')),
            $mform->createElement('submit', 'apply', get_string('import:apply', 'local_ltqteamview')),
        ];
        $mform->addGroup($buttons, 'buttons', get_string('import:actions', 'local_ltqteamview'), ' ', false);
        $mform->closeHeaderBefore('buttons');
    }
}
