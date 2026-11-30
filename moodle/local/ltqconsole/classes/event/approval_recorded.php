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
 * Event triggered when an approval for a personal evaluation was recorded.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string feature: feature key.
 *      - string legalbasis: legal basis of the approval.
 * }
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class approval_recorded extends \core\event\base implements documented {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_ltqconsole_approval';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventapprovalrecorded', 'local_ltqconsole');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' recorded the approval with id '$this->objectid' " .
            "for the feature '{$this->other['feature']}'.";
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['feature', 'legalbasis'] as $key) {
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
        return ['db' => 'local_ltqconsole_approval', 'restore' => \core\event\base::NOT_MAPPED];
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
            'required' => ['feature', 'legalbasis'],
            'properties' => [
                'feature' => ['type' => 'string', 'maxLength' => 100],
                'legalbasis' => ['type' => 'string', 'maxLength' => 255],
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
