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
 * Event triggered when applying or reverting a preset failed and all changes were rolled back.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string runuuid: identifier of the failed run.
 *      - string presetid: identifier of the preset.
 *      - string origin: ui or cli.
 *      - int exitcode: exit code of the command line.
 * }
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_failed extends \core\event\base {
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
        return get_string('event_preset_failed', 'tool_ltqpresets');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "A run of the preset '{$this->other['presetid']}' by the user with id '{$this->userid}' failed " .
            "and was rolled back (run '{$this->other['runuuid']}').";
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
        foreach (['runuuid', 'presetid', 'origin', 'exitcode'] as $key) {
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
            'required' => ['runuuid', 'presetid', 'origin', 'exitcode'],
            'properties' => [
                'runuuid' => ['type' => 'string', 'maxLength' => 36],
                'presetid' => ['type' => 'string', 'maxLength' => 64],
                'origin' => ['type' => 'string', 'enum' => ['ui', 'cli']],
                'exitcode' => ['type' => 'integer'],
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
