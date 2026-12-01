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

namespace local_ltqcontent\event;

/**
 * Event triggered when the metadata or the origin of a course or an activity changed (07, section 7.2).
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string component: component of the item, core_course.
 *      - string itemtype: course or module.
 *      - string provenance: stored origin after the change, empty if none.
 *      - string previousprovenance: stored origin before the change, empty if none.
 * }
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class metadata_updated extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'local_ltqcontent_meta';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventmetadataupdated', 'local_ltqcontent');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        $description = "The user with id '$this->userid' changed the metadata of the {$this->other['itemtype']} " .
            "in the context with id '$this->contextid'.";
        $before = (string) ($this->other['previousprovenance'] ?? '');
        $after = (string) ($this->other['provenance'] ?? '');
        if ($before !== $after) {
            $description .= " The origin changed from '" . ($before === '' ? 'none' : $before) . "' to '" .
                ($after === '' ? 'none' : $after) . "'.";
        }
        return $description;
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['component', 'itemtype', 'provenance', 'previousprovenance'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
        if (!in_array($this->other['itemtype'], ['course', 'module'], true)) {
            throw new \coding_exception("The 'itemtype' value must be course or module.");
        }
    }

    /**
     * Mapping of the object id for restore.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_ltqcontent_meta', 'restore' => \core\event\base::NOT_MAPPED];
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
            'required' => ['component', 'itemtype', 'provenance', 'previousprovenance'],
            'properties' => [
                'component' => ['type' => 'string', 'maxLength' => 100],
                'itemtype' => ['type' => 'string', 'enum' => ['course', 'module']],
                'provenance' => ['type' => 'string', 'maxLength' => 50],
                'previousprovenance' => ['type' => 'string', 'maxLength' => 50],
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
