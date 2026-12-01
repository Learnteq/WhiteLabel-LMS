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

namespace local_ltqbuilder\event;

/**
 * Event triggered when a builder page was deleted with its revisions and media, for example when the example
 * content of a starter site is removed.
 *
 * The class provides get_other_schema() and get_catalog_info() like the documented events of the suite
 * (ADR-0024 decision 4) without depending on local_ltqconsole.
 *
 * @property-read array $other {
 *      - string pageuuid: portable id of the page.
 *      - string kind: kind of the page.
 *      - string slug: path of the page, empty for slot pages.
 * }
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_deleted extends \core\event\base {
    /** @var string[] Keys required in other. */
    private const REQUIRED = ['pageuuid', 'kind', 'slug'];

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_ltqbuilder_page';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventpagedeleted', 'local_ltqbuilder');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' deleted the builder page with id '$this->objectid' " .
            "of the kind '{$this->other['kind']}'.";
    }

    /**
     * Address of the page administration.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqbuilder/index.php', ['contextid' => $this->contextid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (self::REQUIRED as $key) {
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
        return ['db' => 'local_ltqbuilder_page', 'restore' => \core\event\base::NOT_MAPPED];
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
            'required' => self::REQUIRED,
            'properties' => [
                'pageuuid' => ['type' => 'string', 'maxLength' => 36],
                'kind' => ['type' => 'string', 'enum' => \local_ltqbuilder\persistent\page::KINDS],
                'slug' => ['type' => 'string', 'maxLength' => 100],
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
            'auditcategory' => null,
            'since' => '0.2.0',
        ];
    }
}
