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
 * Event triggered when the grade scheme assistant changed the gradebook of a course (US-E06-015).
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string type: type of the scheme, natural, weighted or passfail.
 *      - string letters: grade letter scheme.
 *      - int categories: number of categories of the scheme.
 *      - int items: number of distributed grade items.
 * }
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gradescheme_applied extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'grade_categories';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventgradeschemeapplied', 'local_ltqassessment');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' applied the grade scheme '{$this->other['type']}' with the grade letters "
            . "'{$this->other['letters']}', {$this->other['categories']} categories and {$this->other['items']} grade items "
            . "to the course with id '$this->courseid'.";
    }

    /**
     * Link to the assistant.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqassessment/gradescheme.php', ['id' => $this->courseid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['type', 'letters', 'categories', 'items'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for restore.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'grade_categories', 'restore' => 'grade_category'];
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
            'required' => ['type', 'letters', 'categories', 'items'],
            'properties' => [
                'type' => ['type' => 'string', 'enum' => ['natural', 'weighted', 'passfail']],
                'letters' => ['type' => 'string', 'maxLength' => 20],
                'categories' => ['type' => 'integer', 'minimum' => 0],
                'items' => ['type' => 'integer', 'minimum' => 0],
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
