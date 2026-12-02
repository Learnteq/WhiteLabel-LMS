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

namespace local_ltqtemplates\event;

/**
 * Event triggered when a new version of a course template was created (US-E05-002).
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string tpluuid: portable identifier of the template.
 *      - int version: number of the version.
 * }
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class template_version_created extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Create the event for a template.
     *
     * @param \stdClass $template Template record.
     * @return self
     */
    public static function create_from_template(\stdClass $template): self {
        $event = self::create([
            'context' => \context_system::instance(),
            'objectid' => $template->id,
            'other' => ['tpluuid' => $template->uuid, 'version' => (int) $template->currentversion],
        ]);
        $event->add_record_snapshot('local_ltqtemplates_tpl', $template);
        return $event;
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_ltqtemplates_tpl';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventtemplateversioncreated', 'local_ltqtemplates');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' created a new version of the course template "
            . "with id '$this->objectid' in version {$this->other['version']}.";
    }

    /**
     * Link to the library.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqtemplates/index.php');
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['tpluuid', 'version'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for restore: templates are not part of course backups.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_ltqtemplates_tpl', 'restore' => \core\event\base::NOT_MAPPED];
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
            'required' => ['tpluuid', 'version'],
            'properties' => [
                'tpluuid' => ['type' => 'string', 'maxLength' => 36],
                'version' => ['type' => 'integer', 'minimum' => 1],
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
