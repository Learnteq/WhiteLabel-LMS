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

namespace local_ltqexam\event;

/**
 * Event triggered when the session of a person was extended during a quiz attempt in exam mode (US-E06-016).
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - int attemptid: id of the quiz attempt.
 *      - int minutes: minutes by which the session was extended (session timeout of the site).
 * }
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class session_extended extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'quiz_attempts';
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventsessionextended', 'local_ltqexam');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The session of the user with id '$this->relateduserid' was extended by {$this->other['minutes']} minutes "
            . "during the quiz attempt with id '{$this->other['attemptid']}' of the course module with id "
            . "'$this->contextinstanceid'.";
    }

    /**
     * Link to the attempt.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/quiz/review.php', ['attempt' => $this->objectid, 'cmid' => $this->contextinstanceid]);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel != CONTEXT_MODULE) {
            throw new \coding_exception('The context must be a module context.');
        }
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The relateduserid must be set.');
        }
        foreach (['attemptid', 'minutes'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for restore.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return ['db' => 'quiz_attempts', 'restore' => 'quiz_attempt'];
    }

    /**
     * Mapping of ids in other for restore.
     *
     * @return array|false
     */
    public static function get_other_mapping() {
        return ['attemptid' => ['db' => 'quiz_attempts', 'restore' => 'quiz_attempt']];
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
            'required' => ['attemptid', 'minutes'],
            'properties' => [
                'attemptid' => ['type' => 'integer', 'minimum' => 1],
                'minutes' => ['type' => 'integer', 'minimum' => 0],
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
            'auditcategory' => '',
            'since' => '0.1.0',
        ];
    }
}
