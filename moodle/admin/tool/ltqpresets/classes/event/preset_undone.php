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

namespace tool_ltqpresets\event;

/**
 * Event triggered when the most recent preset run was reverted.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string runuuid: identifier of the undo run.
 *      - string undonerunuuid: identifier of the reverted run.
 *      - string presetid: identifier of the preset.
 *      - string origin: ui or cli.
 *      - int changecount: number of restored values.
 * }
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_undone extends \core\event\base {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'tool_ltqpresets_run';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_preset_undone', 'tool_ltqpresets');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' reverted the preset run '{$this->other['undonerunuuid']}' " .
            "of the preset '{$this->other['presetid']}' ({$this->other['changecount']} values restored).";
    }

    /**
     * Link to the log of the presets.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/admin/tool/ltqpresets/log.php');
    }

    /**
     * Check the event data.
     *
     * @return void
     * @throws \coding_exception If required data is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['runuuid', 'undonerunuuid', 'presetid', 'origin', 'changecount'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for backup and restore; runs are not part of backups.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'tool_ltqpresets_run', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the data in other; it holds no ids of other objects.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }

    /**
     * JSON Schema of other (ADR-0024 decision 4).
     *
     * @return array
     */
    public static function get_other_schema(): array {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'required' => ['runuuid', 'undonerunuuid', 'presetid', 'origin', 'changecount'],
            'properties' => [
                'runuuid' => ['type' => 'string', 'maxLength' => 36],
                'undonerunuuid' => ['type' => 'string', 'maxLength' => 36],
                'presetid' => ['type' => 'string', 'maxLength' => 64],
                'origin' => ['type' => 'string', 'enum' => ['ui', 'cli']],
                'changecount' => ['type' => 'integer'],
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
        return ['personaldata' => false, 'auditcategory' => 'preset', 'since' => '0.1.0'];
    }
}
