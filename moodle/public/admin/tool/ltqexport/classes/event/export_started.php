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

namespace tool_ltqexport\event;

/**
 * Event triggered when an export job was started (US-E20-002).
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string jobuuid: portable identifier of the job.
 *      - string kind: kind of the export.
 *      - int itemcount: number of courses.
 * }
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class export_started extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Create the event for a job.
     *
     * @param \stdClass $job Job.
     * @return self
     */
    public static function create_from_job(\stdClass $job): self {
        return self::create([
            'context' => \tool_ltqexport\local\job::context($job),
            'objectid' => $job->id,
            'userid' => (int) $job->userid,
            'other' => ['jobuuid' => (string) $job->uuid, 'kind' => (string) $job->kind, 'itemcount' => (int) $job->itemcount],
        ]);
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'tool_ltqexport_job';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventexportstarted', 'tool_ltqexport');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' started the export '{$this->other['jobuuid']}' with " .
            "{$this->other['itemcount']} items.";
    }

    /**
     * Link to the status page of the job.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/admin/tool/ltqexport/job.php', ['id' => $this->objectid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['jobuuid', 'kind', 'itemcount'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for restore: export jobs are not part of course backups.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'tool_ltqexport_job', 'restore' => \core\event\base::NOT_MAPPED];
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
            'required' => ['jobuuid', 'kind', 'itemcount'],
            'properties' => [
                'jobuuid' => ['type' => 'string', 'maxLength' => 36],
                'kind' => ['type' => 'string', 'maxLength' => 30],
                'itemcount' => ['type' => 'integer', 'minimum' => 0],
            ],
            'additionalProperties' => false,
        ];
    }

    /**
     * Catalogue information: no personal data in other, audit category export (07, section 7.2).
     *
     * @return array
     */
    public static function get_catalog_info(): array {
        return [
            'personaldata' => false,
            'auditcategory' => 'export',
            'since' => '0.1.0',
        ];
    }
}
