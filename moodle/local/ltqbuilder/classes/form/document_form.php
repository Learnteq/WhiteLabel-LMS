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

use local_ltqbuilder\local\document\invalid_document_exception;
use local_ltqbuilder\local\page_manager;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to edit the JSON document of a page and its media, the transition until the visual editor (Increment 4).
 *
 * Only for people with local/ltqbuilder:managepages. The document is validated against the schema; errors name
 * the field as JSON pointer.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class document_form extends \moodleform {
    /** @var array[] Errors of the last validation, each with path and message. */
    public array $documenterrors = [];

    /** @var string[] File types of the media of a page: images, videos of block B12 and their WebVTT captions. */
    public const MEDIA_TYPES = ['.jpg', '.jpeg', '.png', '.gif', '.webp', '.avif', '.mp4', '.webm', '.vtt'];

    /** @var int Maximum size of one media file in bytes. Images have the smaller budgets of rule R11. */
    public const MEDIA_MAXBYTES = 50 * 1024 * 1024;

    /**
     * Options of the media file manager.
     *
     * @return array
     */
    public static function media_options(): array {
        return [
            'subdirs' => 0,
            'maxfiles' => 50,
            'maxbytes' => self::MEDIA_MAXBYTES,
            'accepted_types' => self::MEDIA_TYPES,
        ];
    }

    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $readonly = !empty($this->_customdata['readonly']);
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'baserevision');
        $mform->setType('baserevision', PARAM_INT);

        $attributes = ['rows' => 28, 'cols' => 100, 'spellcheck' => 'false', 'class' => 'ltq-json', 'autocomplete' => 'off'];
        if ($readonly) {
            $attributes['readonly'] = 'readonly';
        }
        $mform->addElement('textarea', 'document', get_string('document', 'local_ltqbuilder'), $attributes);
        $mform->setType('document', PARAM_RAW);
        $mform->addRule('document', null, 'required', null, 'client');
        $mform->addHelpButton('document', 'document', 'local_ltqbuilder');

        if (!$readonly) {
            $mform->addElement(
                'filemanager',
                'media_filemanager',
                get_string('media', 'local_ltqbuilder'),
                null,
                self::media_options()
            );
            $mform->addHelpButton('media_filemanager', 'media', 'local_ltqbuilder');
            $this->add_action_buttons(true, get_string('savedraft', 'local_ltqbuilder'));
        } else {
            $mform->addElement('cancel', 'cancel', get_string('back'));
        }
    }

    /**
     * Validate the document against the schema.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors per element.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $this->documenterrors = [];
        try {
            page_manager::prepare((string) $data['document'], $this->_customdata['context']);
        } catch (invalid_document_exception $e) {
            $this->documenterrors = $e->errors;
            $errors['document'] = get_string('documentinvalidshort', 'local_ltqbuilder', count($e->errors));
        }
        return $errors;
    }
}
