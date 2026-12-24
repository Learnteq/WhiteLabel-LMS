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
 * Event member_access_denied: a person requested team data of a person outside the own team, on the page (action
 * view) or through the web service (action ws). No data of the person were delivered (US-E10-003 AK2).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class member_access_denied extends \core\event\base implements \local_ltqconsole\event\documented {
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
        return get_string('event:member_access_denied', 'local_ltqteamview');
    }

    /**
     * Description of the event for the logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' requested team data of the user with id '{$this->relateduserid}', "
            . "who is not a member of the team ({$this->other['action']}).";
    }

    /**
     * Check the data.
     *
     * @return void
     * @throws \coding_exception If the person or the action is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The relateduserid must be set.');
        }
        if (!in_array($this->other['action'] ?? '', ['view', 'ws'], true)) {
            throw new \coding_exception('The action must be view or ws.');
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
                'action' => ['type' => 'string', 'enum' => ['view', 'ws']],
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
