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

namespace local_ltqa11y\event;

/**
 * Event triggered when a version of the accessibility statement was published (US-E18-005).
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - int version: number of the published version.
 *      - string lang: language of the statement.
 * }
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class statement_published extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Create the event for a published version.
     *
     * @param \stdClass $statement Version.
     * @return self
     */
    public static function create_from_statement(\stdClass $statement): self {
        $event = self::create([
            'context' => \context_system::instance(),
            'objectid' => $statement->id,
            'other' => ['version' => (int) $statement->version, 'lang' => (string) $statement->lang],
        ]);
        $event->add_record_snapshot('local_ltqa11y_statement', $statement);
        return $event;
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_ltqa11y_statement';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventstatementpublished', 'local_ltqa11y');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' published version {$this->other['version']} of the accessibility statement "
            . "in the language '{$this->other['lang']}'.";
    }

    /**
     * Link to the page of the object.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqa11y/statement.php', ['lang' => $this->other['lang']]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['version', 'lang'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for restore: local_ltqa11y_statement is not part of course backups.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_ltqa11y_statement', 'restore' => \core\event\base::NOT_MAPPED];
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
            'required' => ['version', 'lang'],
            'properties' => [
                'version' => ['type' => 'integer', 'minimum' => 1],
                'lang' => ['type' => 'string', 'maxLength' => 30],
            ],
            'additionalProperties' => false,
        ];
    }

    /**
     * Catalogue information: no personal data in other (07, section 7.2).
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
