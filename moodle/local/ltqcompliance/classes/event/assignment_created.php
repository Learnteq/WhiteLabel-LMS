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
 * Event assignment_created: a mandatory training was assigned to a person.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assignment_created extends assignment_base implements \local_ltqconsole\event\documented {
    /**
     * Object table, kind of change and education level.
     *
     * @return void
     */
    protected function init() {
        parent::init();
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:assignment_created', 'local_ltqcompliance');
    }

    /**
     * Description of the event for the logs.
     *
     * @return string
     */
    public function get_description() {
        return "The mandatory training with assignment id '{$this->objectid}' was assigned to the user with id "
            . "'{$this->relateduserid}'.";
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
            'required' => ['ruleidnumber', 'cycle', 'timedue'],
            'properties' => [
                'ruleidnumber' => ['type' => 'string', 'maxLength' => 100],
                'cycle' => ['type' => 'integer'],
                'timedue' => ['type' => 'integer'],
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
