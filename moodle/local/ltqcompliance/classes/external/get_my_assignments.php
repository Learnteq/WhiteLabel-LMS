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
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\report;

/**
 * Web service local_ltqcompliance_get_my_assignments (US-E11-002, US-E11-004, US-E11-007): own mandatory trainings.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_my_assignments extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Own trainings of the current person.
     *
     * @return array
     */
    public static function execute(): array {
        global $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqcompliance:viewown', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqcompliance');
        }
        $items = [];
        foreach (report::my_assignments((int) $USER->id, compat::now()) as $item) {
            $items[] = [
                'id' => $item['id'],
                'ruleidnumber' => $item['ruleidnumber'],
                'training' => $item['training'],
                'courseid' => $item['courseid'],
                'cycle' => $item['cycle'],
                'status' => $item['status'],
                'timedue' => $item['timedue'],
                'timecompleted' => $item['timecompleted'],
                'timeexpires' => $item['timeexpires'],
            ];
        }
        return $items;
    }

    /**
     * Return values.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Assignment'),
            'ruleidnumber' => new external_value(PARAM_RAW, 'ID number of the rule'),
            'training' => new external_value(PARAM_TEXT, 'Name of the training'),
            'courseid' => new external_value(PARAM_INT, 'Course'),
            'cycle' => new external_value(PARAM_INT, 'Cycle'),
            'status' => new external_value(PARAM_ALPHA, 'assigned, inprogress, completed, overdue or expired'),
            'timedue' => new external_value(PARAM_INT, 'Deadline'),
            'timecompleted' => new external_value(PARAM_INT, 'Completion, 0 if open'),
            'timeexpires' => new external_value(PARAM_INT, 'End of the validity, 0 without cycle'),
        ]), 'Own mandatory trainings');
    }
}
