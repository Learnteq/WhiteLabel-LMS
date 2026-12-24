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

namespace local_ltqteamview\event;

/**
 * Event relations_imported: line managers were imported from a CSV file (US-E16-014 AK2). Only numbers are stored;
 * every single change of an assignment is logged by the core with role_assigned and role_unassigned (component
 * local_ltqteamview).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class relations_imported extends \core\event\base implements \local_ltqconsole\event\documented {
    /** @var string[] Numbers in other. */
    private const KEYS = ['rows', 'created', 'changed', 'removed', 'errors'];

    /**
     * Kind of change and education level.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:relations_imported', 'local_ltqteamview');
    }

    /**
     * Description of the event for the logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' imported line managers: {$this->other['rows']} rows, "
            . "{$this->other['created']} created, {$this->other['changed']} changed, {$this->other['removed']} removed, "
            . "{$this->other['errors']} errors.";
    }

    /**
     * Address of the import.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqteamview/import.php');
    }

    /**
     * Check the data.
     *
     * @return void
     * @throws \coding_exception If a number is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (self::KEYS as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The {$key} must be set in other.");
            }
        }
    }

    /**
     * Mapping of other: no ids.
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
            'required' => ['rows', 'created', 'changed', 'removed', 'errors'],
            'properties' => [
                'rows' => ['type' => 'integer'],
                'created' => ['type' => 'integer'],
                'changed' => ['type' => 'integer'],
                'removed' => ['type' => 'integer'],
                'errors' => ['type' => 'integer'],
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
        return ['personaldata' => false, 'auditcategory' => 'role', 'since' => '0.1.0'];
    }
}
