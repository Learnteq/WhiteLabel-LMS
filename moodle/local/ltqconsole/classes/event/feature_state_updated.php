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

namespace local_ltqconsole\event;

/**
 * Event triggered when the state of a feature flag changed in a context.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string feature: feature key.
 *      - int|null oldstate: previous stored state, null if inherited.
 *      - int|null newstate: new stored state, null if inherited.
 *      - string level: system, category or course.
 * }
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feature_state_updated extends \core\event\base implements documented {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_ltqconsole_flag';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventfeaturestateupdated', 'local_ltqconsole');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        $new = $this->other['newstate'] === null ? 'inherit' : $this->other['newstate'];
        return "The user with id '$this->userid' set the feature '{$this->other['feature']}' to '$new' " .
            "in the context with id '$this->contextid'.";
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['feature', 'oldstate', 'newstate', 'level'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
        if (!is_string($this->other['feature']) || $this->other['feature'] === '') {
            throw new \coding_exception("The 'feature' value must be a non-empty string.");
        }
    }

    /**
     * Mapping of the object id for restore.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_ltqconsole_flag', 'restore' => \core\event\base::NOT_MAPPED];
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
            'required' => ['feature', 'oldstate', 'newstate', 'level'],
            'properties' => [
                'feature' => ['type' => 'string', 'maxLength' => 100],
                'oldstate' => ['type' => ['integer', 'null'], 'enum' => [0, 1, null]],
                'newstate' => ['type' => ['integer', 'null'], 'enum' => [0, 1, null]],
                'level' => ['type' => 'string', 'enum' => ['system', 'category', 'course']],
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
            'auditcategory' => 'feature',
            'since' => '0.1.0',
        ];
    }
}
