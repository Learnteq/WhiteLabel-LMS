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

namespace local_ltqcompliance\event;

/**
 * Event team_access_denied: a line manager requested data or a reminder of a person outside the own team
 * (US-E11-006 AK5). No data of the person were delivered.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class team_access_denied extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Kind of change and education level.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:team_access_denied', 'local_ltqcompliance');
    }

    /**
     * Description of the event for the logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' requested team data of the user with id '{$this->relateduserid}', "
            . "who is not a member of the team.";
    }

    /**
     * Check the data.
     *
     * @return void
     * @throws \coding_exception If the person is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The relateduserid must be set.');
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
            'required' => ['action'],
            'properties' => [
                'action' => ['type' => 'string', 'enum' => ['view', 'remind']],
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
        return ['personaldata' => true, 'auditcategory' => 'compliance', 'since' => '0.1.0'];
    }
}
