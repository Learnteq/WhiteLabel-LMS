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

namespace local_ltqterms\event;

/**
 * Event triggered when an administrator activated or removed a terminology set (US-E15-006).
 *
 * @package    local_ltqterms
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class terminology_updated extends \core\event\base implements \local_ltqconsole\event\documented {
    /** @var string[] Actions the event reports. */
    public const ACTIONS = ['applied', 'removed'];

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventterminologyupdated', 'local_ltqterms');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        $set = $this->other['set'];
        $action = $this->other['action'];
        return "The user with id '$this->userid' $action the terminology set '$set'.";
    }

    /**
     * Link to the administration page.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqterms/index.php');
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel != CONTEXT_SYSTEM) {
            throw new \coding_exception('The context must be the system context.');
        }
        foreach (['set', 'action'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
        if (!in_array($this->other['action'], self::ACTIONS, true)) {
            throw new \coding_exception('Unknown action.');
        }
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
            'required' => ['set', 'action'],
            'properties' => [
                'set' => ['type' => 'string', 'maxLength' => 50],
                'action' => ['type' => 'string', 'enum' => self::ACTIONS],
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
            'auditcategory' => 'setting',
            'since' => '0.1.0',
        ];
    }
}
