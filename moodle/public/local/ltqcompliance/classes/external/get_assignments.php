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

namespace local_ltqcompliance\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\report;

/**
 * Web service local_ltqcompliance_get_assignments (US-E11-008, US-E25-002): assignments of all persons, current or on
 * a key date (parameter asof).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_assignments extends external_api {
    /** @var int Highest number of records per call. */
    public const MAX_LIMIT = 1000;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'asof' => new external_value(PARAM_INT, 'Key date as Unix time, 0 for the current state', VALUE_DEFAULT, 0),
            'ruleid' => new external_value(PARAM_INT, 'Only this rule, 0 for all', VALUE_DEFAULT, 0),
            'userid' => new external_value(PARAM_INT, 'Only this person, 0 for all', VALUE_DEFAULT, 0),
            'status' => new external_value(PARAM_ALPHA, 'Only this state, empty for all', VALUE_DEFAULT, ''),
            'limitfrom' => new external_value(PARAM_INT, 'First record', VALUE_DEFAULT, 0),
            'limitnum' => new external_value(PARAM_INT, 'Number of records, at most 1000', VALUE_DEFAULT, 100),
        ]);
    }

    /**
     * List the assignments.
     *
     * @param int $asof Key date.
     * @param int $ruleid Rule.
     * @param int $userid Person.
     * @param string $status State.
     * @param int $limitfrom First record.
     * @param int $limitnum Number of records.
     * @return array
     */
    public static function execute(
        int $asof = 0,
        int $ruleid = 0,
        int $userid = 0,
        string $status = '',
        int $limitfrom = 0,
        int $limitnum = 100
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'asof' => $asof, 'ruleid' => $ruleid, 'userid' => $userid, 'status' => $status, 'limitfrom' => $limitfrom,
            'limitnum' => $limitnum,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqcompliance:viewall', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqcompliance');
        }
        if ($params['status'] !== '' && !in_array($params['status'], assignment::STATUSES, true)) {
            throw new \invalid_parameter_exception('status');
        }
        $limitnum = max(1, min(self::MAX_LIMIT, $params['limitnum']));
        [$total, $records] = report::assignments(
            ['ruleid' => $params['ruleid'], 'userid' => $params['userid'], 'status' => $params['status']],
            $params['asof'] > 0 ? $params['asof'] : null,
            max(0, $params['limitfrom']),
            $limitnum
        );
        return [
            'total' => $total,
            'asof' => $params['asof'] > 0 ? $params['asof'] : compat::now(),
            'assignments' => array_map(fn($record) => [
                'id' => (int) $record->id,
                'ruleid' => (int) $record->ruleid,
                'ruleidnumber' => (string) $record->ruleidnumber,
                'userid' => (int) $record->userid,
                'courseid' => (int) $record->courseid,
                'cycle' => (int) $record->cycle,
                'status' => (string) $record->status,
                'timeassigned' => (int) $record->timeassigned,
                'timedue' => (int) $record->timedue,
                'timecompleted' => (int) $record->timecompleted,
                'timeexpires' => (int) $record->timeexpires,
            ], $records),
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Number of matching records'),
            'asof' => new external_value(PARAM_INT, 'Key date of the values'),
            'assignments' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Assignment'),
                'ruleid' => new external_value(PARAM_INT, 'Rule'),
                'ruleidnumber' => new external_value(PARAM_RAW, 'ID number of the rule'),
                'userid' => new external_value(PARAM_INT, 'Person'),
                'courseid' => new external_value(PARAM_INT, 'Course'),
                'cycle' => new external_value(PARAM_INT, 'Cycle'),
                'status' => new external_value(PARAM_ALPHA, 'State on the key date'),
                'timeassigned' => new external_value(PARAM_INT, 'Assignment'),
                'timedue' => new external_value(PARAM_INT, 'Deadline on the key date'),
                'timecompleted' => new external_value(PARAM_INT, 'Completion, 0 if not completed on the key date'),
                'timeexpires' => new external_value(PARAM_INT, 'End of the validity on the key date'),
            ]), 'Assignments'),
        ]);
    }
}
