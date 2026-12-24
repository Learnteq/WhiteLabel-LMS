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

namespace report_ltqprogress\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use report_ltqprogress\local\access;
use report_ltqprogress\local\collector;

/**
 * External function report_ltqprogress_get_course_progress: rows of the course report (US-E10-002 AK1 to AK3).
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_course_progress extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Id of the course'),
            'inactiveonly' => new external_value(
                PARAM_BOOL,
                'Only participants without access to the course for more than the number of days in inactivedays',
                VALUE_DEFAULT,
                false
            ),
            'groupid' => new external_value(PARAM_INT, 'Id of a group of the course, 0 for all visible groups', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Rows of the report for the participants the calling person may see.
     *
     * @param int $courseid Course.
     * @param bool $inactiveonly Only inactive participants.
     * @param int $groupid Group, 0 for all.
     * @return array
     */
    public static function execute(int $courseid, bool $inactiveonly = false, int $groupid = 0): array {
        [
            'courseid' => $courseid,
            'inactiveonly' => $inactiveonly,
            'groupid' => $groupid,
        ] = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'inactiveonly' => $inactiveonly,
            'groupid' => $groupid,
        ]);
        $course = get_course($courseid);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        access::require_view($context);
        access::require_group($course, $context, $groupid);

        $participants = [];
        foreach (collector::rows($course, $groupid, $inactiveonly) as $row) {
            $participants[] = (array) $row;
        }
        return [
            'inactivedays' => collector::INACTIVE_DAYS,
            'completionenabled' => (new \completion_info($course))->is_enabled() == COMPLETION_ENABLED,
            'participants' => $participants,
        ];
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'inactivedays' => new external_value(PARAM_INT, 'Days without access after which a participant counts as inactive'),
            'completionenabled' => new external_value(PARAM_BOOL, 'Whether completion tracking is on in the course'),
            'participants' => new external_multiple_structure(
                new external_single_structure([
                    'userid' => new external_value(PARAM_INT, 'Id of the participant'),
                    'fullname' => new external_value(PARAM_TEXT, 'Full name of the participant'),
                    'completed' => new external_value(PARAM_INT, 'Number of completed activities'),
                    'total' => new external_value(PARAM_INT, 'Number of activities with completion tracking'),
                    'percent' => new external_value(
                        PARAM_INT,
                        'Completion rate in percent, rounded down; null without activities with completion tracking',
                        VALUE_REQUIRED,
                        null,
                        NULL_ALLOWED
                    ),
                    'opensubmissions' => new external_value(PARAM_INT, 'Number of open assignments not yet submitted'),
                    'lastaccess' => new external_value(PARAM_INT, 'Last access to the course (Unix time, UTC), 0 for never'),
                    'inactive' => new external_value(PARAM_BOOL, 'Whether the participant counts as inactive'),
                ], 'Row of a participant'),
                'Participants sorted by last name and first name'
            ),
        ]);
    }
}
