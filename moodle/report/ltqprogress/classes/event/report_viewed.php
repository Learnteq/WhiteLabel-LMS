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

namespace report_ltqprogress\event;

/**
 * Event triggered when a person viewed the course report (US-E10-002).
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_viewed extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventreportviewed', 'report_ltqprogress');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' viewed the course progress report of the course with id '$this->courseid'.";
    }

    /**
     * Link to the report.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/report/ltqprogress/index.php', ['id' => $this->courseid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel != CONTEXT_COURSE) {
            throw new \coding_exception('The context must be a course context.');
        }
    }

    /**
     * JSON Schema of other: the event has no further data.
     *
     * @return array
     */
    public static function get_other_schema(): array {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => ['object', 'null'],
            'properties' => (object) [],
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
