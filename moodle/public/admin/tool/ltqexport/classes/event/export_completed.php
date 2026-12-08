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
 * Event triggered when an export job has ended, with or without package (US-E20-002).
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string jobuuid: portable identifier of the job.
 *      - string status: status of the job, done or failed.
 *      - int filecount: number of exported files.
 *      - string sha256: checksum of the manifest, empty without package.
 * }
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class export_completed extends \core\event\base implements \local_ltqconsole\event\documented {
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
            'other' => ['jobuuid' => (string) $job->uuid, 'status' => (string) $job->status, 'filecount' => (int) $job->filecount,
                'sha256' => (string) ($job->sha256 ?? '')],
        ]);
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'tool_ltqexport_job';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventexportcompleted', 'tool_ltqexport');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The export '{$this->other['jobuuid']}' ended with the status '{$this->other['status']}' and " .
            "{$this->other['filecount']} files.";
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
        foreach (['jobuuid', 'status', 'filecount', 'sha256'] as $key) {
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
            'required' => ['jobuuid', 'status', 'filecount', 'sha256'],
            'properties' => [
                'jobuuid' => ['type' => 'string', 'maxLength' => 36],
                'status' => ['type' => 'string', 'enum' => ['done', 'failed']],
                'filecount' => ['type' => 'integer', 'minimum' => 0],
                'sha256' => ['type' => 'string', 'maxLength' => 64],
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
