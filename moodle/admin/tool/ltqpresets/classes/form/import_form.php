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

namespace tool_ltqpresets\form;

use tool_ltqpresets\local\preset;
use tool_ltqpresets\local\preset_validator;
use tool_ltqpresets\local\signature;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to import a preset as JSON file or as pasted text.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_form extends \moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition(): void {
        $mform = $this->_form;
        $mform->addElement('static', 'importhint', '', get_string(
            'import_hint',
            'tool_ltqpresets',
            display_size(preset::MAX_BYTES)
        ));
        $mform->addElement('filepicker', 'presetfile', get_string('import_file', 'tool_ltqpresets'), null, [
            'accepted_types' => ['.json'],
            'maxbytes' => preset::MAX_BYTES,
        ]);
        $mform->addElement(
            'textarea',
            'presetjson',
            get_string('import_text', 'tool_ltqpresets'),
            ['rows' => 10, 'cols' => 80, 'class' => 'text-monospace']
        );
        $mform->setType('presetjson', PARAM_RAW);
        $mform->addHelpButton('presetjson', 'import_text', 'tool_ltqpresets');
        if (self::uses_signatures()) {
            $mform->addElement('textarea', 'signature', get_string('import_signature', 'tool_ltqpresets'), [
                'rows' => 3,
                'cols' => 80,
                'class' => 'text-monospace',
            ]);
            $mform->setType('signature', PARAM_RAW);
            $mform->addHelpButton('signature', 'import_signature', 'tool_ltqpresets');
        }
        $this->add_action_buttons(true, get_string('import_submit', 'tool_ltqpresets'));
    }

    /**
     * Check that exactly one source is given and that it is a valid preset.
     *
     * @param array $data Submitted data.
     * @param array $files Uploaded files.
     * @return array Errors by element name.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $json = $this->get_json($data);
        $element = trim((string) ($data['presetjson'] ?? '')) !== '' ? 'presetjson' : 'presetfile';
        if ($json === null) {
            $errors['presetfile'] = get_string('import_nosource', 'tool_ltqpresets');
            return $errors;
        }
        try {
            $preset = preset::from_json($json, preset::ORIGIN_IMPORTED);
        } catch (\moodle_exception $e) {
            $errors[$element] = $e->getMessage();
            return $errors;
        }
        $validation = preset_validator::validate($preset);
        if ($validation['errors']) {
            $messages = array_map(fn(array $error) => $error['message'], array_slice($validation['errors'], 0, 10));
            $errors[$element] = get_string('import_invalid', 'tool_ltqpresets', implode(' ', $messages));
            return $errors;
        }
        $error = signature::check($json, isset($data['signature']) ? (string) $data['signature'] : null);
        if ($error !== null) {
            $errors[self::uses_signatures() ? 'signature' : $element] = $error;
        }
        return $errors;
    }

    /**
     * Whether the form offers the signature field: if signatures are required or trusted keys are configured.
     *
     * @return bool
     */
    public static function uses_signatures(): bool {
        return signature::is_required() || signature::trusted_keys() !== [];
    }

    /**
     * Signature of the submitted preset, null if none was given.
     *
     * @return string|null
     */
    public function get_signature(): ?string {
        $data = $this->get_data();
        $text = trim((string) ($data->signature ?? ''));
        return $text === '' ? null : $text;
    }

    /**
     * JSON text of the submitted source: pasted text wins over the file.
     *
     * The file is read from the draft area directly, because the form API only hands out file contents after the
     * validation, and this method is also used during the validation.
     *
     * @param array|null $data Submitted data, the validated data if null.
     * @return string|null Null if no source was given.
     */
    public function get_json(?array $data = null): ?string {
        global $USER;
        $data = $data ?? (array) $this->get_data();
        $text = trim((string) ($data['presetjson'] ?? ''));
        if ($text !== '') {
            return $text;
        }
        $draftid = (int) ($data['presetfile'] ?? 0);
        if ($draftid <= 0) {
            return null;
        }
        $files = get_file_storage()->get_area_files(
            \context_user::instance($USER->id)->id,
            'user',
            'draft',
            $draftid,
            'id DESC',
            false
        );
        $file = reset($files);
        if (!$file) {
            return null;
        }
        return $file->get_content();
    }
}
