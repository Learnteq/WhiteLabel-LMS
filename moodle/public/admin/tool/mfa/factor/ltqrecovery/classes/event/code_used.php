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

namespace factor_ltqrecovery\event;

/**
 * Event triggered when a person signed in with a recovery code (US-E16-006 AK2). The code is used up.
 *
 * The event never contains a code or a hash.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - int remaining: Number of codes that remain after the use.
 * }
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class code_used extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Create the event for a person.
     *
     * @param int $userid Id of the person.
     * @param int $remaining Number of codes that remain after the use.
     * @return self
     */
    public static function create_for_user(int $userid, int $remaining): self {
        return self::create([
            'context' => \context_user::instance($userid),
            'relateduserid' => $userid,
            'other' => ['remaining' => $remaining],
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
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventcodeused', 'factor_ltqrecovery');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' used a recovery code for the user with id '$this->relateduserid' "
            . "({$this->other['remaining']}).";
    }

    /**
     * Link to the preferences of multi-factor authentication.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/admin/tool/mfa/user_preferences.php');
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception("The 'relateduserid' must be set.");
        }
        if (!isset($this->other['remaining']) || !is_int($this->other['remaining']) || $this->other['remaining'] < 0) {
            throw new \coding_exception("The 'remaining' value must be set in other.");
        }
        if (array_diff(array_keys($this->other), ['remaining'])) {
            throw new \coding_exception('Only remaining is allowed in other.');
        }
    }

    /**
     * Mapping of the object id for restore: the event has no object.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return false;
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
            'required' => ['remaining'],
            'properties' => [
                'remaining' => ['type' => 'integer', 'minimum' => 0],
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
            'personaldata' => true,
            'auditcategory' => 'auth',
            'since' => '0.1.0',
        ];
    }
}
