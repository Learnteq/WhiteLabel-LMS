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

namespace local_ltqassessment\event;

/**
 * Event triggered when an activity was saved with the settings of an assessment preset.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - int presetid: id of the preset.
 *      - string modname: activity type, assign or quiz.
 * }
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_applied extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'course_modules';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventpresetapplied', 'local_ltqassessment');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' saved the {$this->other['modname']} with the course module id "
            . "'$this->contextinstanceid' with the assessment preset with id '{$this->other['presetid']}'.";
    }

    /**
     * Link to the activity.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/' . $this->other['modname'] . '/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['presetid', 'modname'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
        if ($this->contextlevel != CONTEXT_MODULE) {
            throw new \coding_exception('The context must be a module context.');
        }
    }

    /**
     * Mapping of the object id for restore.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'course_modules', 'restore' => 'course_module'];
    }

    /**
     * Mapping of ids in other for restore.
     *
     * @return array|false
     */
    public static function get_other_mapping() {
        return false;
    }

    /**
     * JSON Schema of other.
     *
     * @return array
     */
    public static function get_other_schema(): array {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'required' => ['presetid', 'modname'],
            'properties' => [
                'presetid' => ['type' => 'integer', 'minimum' => 1],
                'modname' => ['type' => 'string', 'enum' => ['assign', 'quiz']],
            ],
            'additionalProperties' => false,
        ];
    }

    /**
     * Catalogue information.
     *
     * @return array
     */
    public static function get_catalog_info(): array {
        return [
            'personaldata' => false,
            'auditcategory' => '',
            'since' => '0.1.0',
        ];
    }
}
