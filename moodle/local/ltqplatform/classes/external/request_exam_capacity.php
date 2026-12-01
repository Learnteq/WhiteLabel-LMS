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

namespace local_ltqplatform\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqplatform\local\compat;
use local_ltqplatform\local\exam_form;
use local_ltqplatform\local\platform;
use local_ltqplatform\local\reservations;

/**
 * Web service local_ltqplatform_request_exam_capacity (07, section 6.2): register the exam date of a quiz.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_exam_capacity extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the quiz'),
            'timestart' => new external_value(PARAM_INT, 'Start of the exam'),
            'duration' => new external_value(PARAM_INT, 'Duration in minutes'),
            'participants' => new external_value(PARAM_INT, 'Expected number of participants'),
        ]);
    }

    /**
     * Register the date and return the answer of the planner.
     *
     * @param int $cmid Course module id of the quiz.
     * @param int $timestart Start.
     * @param int $duration Duration in minutes.
     * @param int $participants Expected participants.
     * @return array
     */
    public static function execute(int $cmid, int $timestart, int $duration, int $participants): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid, 'timestart' => $timestart, 'duration' => $duration, 'participants' => $participants,
        ]);
        $cm = get_coursemodule_from_id('quiz', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance((int) $cm->id);
        self::validate_context($context);
        require_capability('local/ltqplatform:reserveexam', $context);
        if (!compat::feature_enabled(exam_form::FEATURE, \context_course::instance((int) $cm->course))) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        if (!platform::is_capacity_configured()) {
            throw new \moodle_exception('error_notconfigured', 'local_ltqplatform');
        }
        if (reservations::is_locked(reservations::get_for_cm((int) $cm->id))) {
            throw new \moodle_exception('exam_locked', 'local_ltqplatform');
        }
        $problems = reservations::validate($params['timestart'], $params['duration'], $params['participants']);
        if ($problems !== []) {
            $field = array_key_first($problems);
            throw new \invalid_parameter_exception($field . ': ' . get_string(
                $problems[$field],
                'local_ltqplatform',
                (object) ['threshold' => platform::threshold(), 'max' => $field === 'duration'
                ? reservations::MAX_DURATION : reservations::MAX_PARTICIPANTS]
            ));
        }
        $record = reservations::register(
            $cm,
            $params['timestart'],
            $params['duration'],
            $params['participants'],
            (int) $USER->id
        );
        return [
            'status' => (string) $record->status,
            'statustext' => reservations::status_text($record),
            'maxallowed' => $record->maxallowed === null ? null : (int) $record->maxallowed,
            'earliest' => empty($record->earliest) ? null : (int) $record->earliest,
        ];
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_ALPHA, 'confirmed, rejected or unconfirmed'),
            'statustext' => new external_value(PARAM_TEXT, 'Readable state'),
            'maxallowed' => new external_value(
                PARAM_INT,
                'Largest reservable number of a refusal',
                VALUE_OPTIONAL,
                null,
                NULL_ALLOWED
            ),
            'earliest' => new external_value(
                PARAM_INT,
                'Earliest reservable start of a refusal',
                VALUE_OPTIONAL,
                null,
                NULL_ALLOWED
            ),
        ]);
    }
}
