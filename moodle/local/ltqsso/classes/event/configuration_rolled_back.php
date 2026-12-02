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

namespace local_ltqsso\event;

/**
 * Event triggered when the assistant restored the authentication settings from before the single sign-on
 * (US-E01-002). The event contains no setting values.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - int backuptime: time of the backup that was restored.
 * }
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class configuration_rolled_back extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Create the event.
     *
     * @param int $backuptime Time of the restored backup.
     * @return self
     */
    public static function create_for_backup(int $backuptime): self {
        return self::create([
            'context' => \context_system::instance(),
            'other' => ['backuptime' => $backuptime],
        ]);
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventconfigurationrolledback', 'local_ltqsso');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' restored the authentication settings from before the single sign-on.";
    }

    /**
     * Link to the assistant.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqsso/index.php');
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['backuptime']) || !is_int($this->other['backuptime'])) {
            throw new \coding_exception("The 'backuptime' value must be set in other.");
        }
    }

    /**
     * Mapping of the object id for restore: the event has no object.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return false;
    }

    /**
     * Mapping of ids in other: other holds no ids.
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
            'required' => ['backuptime'],
            'properties' => [
                'backuptime' => ['type' => 'integer'],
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
            'auditcategory' => 'setting',
            'since' => '0.1.0',
        ];
    }
}
