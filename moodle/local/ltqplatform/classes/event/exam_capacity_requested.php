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

namespace local_ltqplatform\event;

/**
 * An exam date of a quiz was sent to the capacity planner (US-E23-014).
 *
 * Other data: reservationuuid, participants, timestart, duration (minutes).
 * Course, quiz and persons are not sent to the platform; the event stays in the log of the instance.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exam_capacity_requested extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Create the event from a registration.
     *
     * @param \stdClass $record Record of local_ltqplatform_examres.
     * @param \context_module $context Context of the quiz.
     * @return self
     */
    public static function create_from_record(\stdClass $record, \context_module $context): self {
        return self::create([
            'context' => $context,
            'objectid' => (int) $record->id,
            'other' => [
                'reservationuuid' => (string) $record->uuid,
                'participants' => (int) $record->participants,
                'timestart' => (int) $record->timestart,
                'duration' => (int) $record->duration,
            ],
        ]);
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'local_ltqplatform_examres';
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_exam_capacity_requested', 'local_ltqplatform');
    }

    /**
     * Description of the event, not translated.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' registered the exam date of the quiz with the course module id " .
            "'{$this->contextinstanceid}' for {$this->other['participants']} participants with the capacity planner.";
    }

    /**
     * Link to the settings of the quiz.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/course/modedit.php', ['update' => $this->contextinstanceid]);
    }

    /**
     * Check the data.
     *
     * @return void
     * @throws \coding_exception If a value is missing or the context is not a module.
     */
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel !== CONTEXT_MODULE) {
            throw new \coding_exception('The context must be a course module.');
        }
        foreach (['reservationuuid', 'participants', 'timestart', 'duration'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * The registration is not part of a backup.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_ltqplatform_examres', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Other data needs no mapping on restore.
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
            'required' => ['reservationuuid', 'participants', 'timestart', 'duration'],
            'properties' => [
                'reservationuuid' => ['type' => 'string', 'maxLength' => 36],
                'participants' => ['type' => 'integer'],
                'timestart' => ['type' => 'integer'],
                'duration' => ['type' => 'integer'],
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
        return ['personaldata' => false, 'auditcategory' => '', 'since' => '0.1.0'];
    }
}
