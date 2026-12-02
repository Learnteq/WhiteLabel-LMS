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
 * Event triggered when a barrier was reported (US-E18-006). An anonymous report has the user id 0; other holds
 * neither the description nor contact details.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string reference: reference number of the report.
 *      - string pagetype: page type of the concerned page, empty when unknown.
 * }
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class barrier_reported extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Create the event for a stored report.
     *
     * @param \stdClass $report Report.
     * @return self
     */
    public static function create_from_report(\stdClass $report): self {
        $userid = (int) $report->userid;
        return self::create([
            'context' => \context_system::instance(),
            'objectid' => $report->id,
            'userid' => $userid,
            'anonymous' => $userid === 0 ? 1 : 0,
            'other' => ['reference' => (string) $report->reference, 'pagetype' => (string) $report->pagetype],
        ]);
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'local_ltqa11y_report';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventbarrierreported', 'local_ltqa11y');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "A barrier was reported with the reference '{$this->other['reference']}'.";
    }

    /**
     * Link to the page of the object.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqa11y/manage.php', ['id' => $this->objectid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['reference', 'pagetype'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for restore: local_ltqa11y_report is not part of course backups.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_ltqa11y_report', 'restore' => \core\event\base::NOT_MAPPED];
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
            'required' => ['reference', 'pagetype'],
            'properties' => [
                'reference' => ['type' => 'string', 'maxLength' => 20],
                'pagetype' => ['type' => 'string', 'maxLength' => 100],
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
