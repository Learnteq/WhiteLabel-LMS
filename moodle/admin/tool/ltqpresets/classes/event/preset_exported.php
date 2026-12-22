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
 * Event triggered when the configuration of the site or a stored preset was exported as preset file.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string type: configuration for an export of the site, preset for the download of a stored preset.
 *      - string presetid: identifier of the exported preset.
 *      - string presetversion: version of the exported preset.
 *      - string schemaversion: schema version of the file.
 *      - string origin: ui or cli.
 * }
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_exported extends \core\event\base {
    /**
     * Create the event in the system context.
     *
     * @param string $type configuration or preset.
     * @param string $presetid Identifier of the exported preset.
     * @param string $version Version of the exported preset.
     * @param string $origin ui or cli.
     * @return self
     */
    public static function create_for(string $type, string $presetid, string $version, string $origin): self {
        return self::create([
            'context' => \context_system::instance(),
            'other' => [
                'type' => $type,
                'presetid' => $presetid,
                'presetversion' => $version,
                'schemaversion' => \tool_ltqpresets\local\preset::SCHEMA_VERSION,
                'origin' => $origin,
            ],
        ]);
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_preset_exported', 'tool_ltqpresets');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        $what = $this->other['type'] === 'configuration' ? 'the configuration of the site' : 'the stored preset';
        return "The user with id '{$this->userid}' exported {$what} as preset '{$this->other['presetid']}' " .
            "in version '{$this->other['presetversion']}' ({$this->other['origin']}).";
    }

    /**
     * Link to the overview of the presets.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/admin/tool/ltqpresets/index.php');
    }

    /**
     * Check the event data.
     *
     * @return void
     * @throws \coding_exception If required data is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['type', 'presetid', 'presetversion', 'schemaversion', 'origin'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
        if (!in_array($this->other['type'], ['configuration', 'preset'], true)) {
            throw new \coding_exception("The 'type' value must be configuration or preset.");
        }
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
            'required' => ['type', 'presetid', 'presetversion', 'schemaversion', 'origin'],
            'properties' => [
                'type' => ['type' => 'string', 'enum' => ['configuration', 'preset']],
                'presetid' => ['type' => 'string', 'maxLength' => 64],
                'presetversion' => ['type' => 'string', 'maxLength' => 30],
                'schemaversion' => ['type' => 'string', 'maxLength' => 20],
                'origin' => ['type' => 'string', 'enum' => ['ui', 'cli']],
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
