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

namespace local_ltqpaths\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqpaths\local\access;
use local_ltqpaths\local\sequencer;

/**
 * External function local_ltqpaths_apply_sequence: make the activities of a course a linear learning path
 * (US-E07-004).
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class apply_sequence extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Id of the course'),
            'overwrite' => new external_value(
                PARAM_BOOL,
                'Replace restrictions of activities that differ from the path; without it they stay',
                VALUE_DEFAULT,
                false
            ),
        ]);
    }

    /**
     * Set the restrictions of the path.
     *
     * @param int $courseid Course.
     * @param bool $overwrite Whether other restrictions are replaced.
     * @return array
     */
    public static function execute(int $courseid, bool $overwrite = false): array {
        [
            'courseid' => $courseid,
            'overwrite' => $overwrite,
        ] = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'overwrite' => $overwrite,
        ]);
        $course = get_course($courseid);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        access::require_manage($context);

        return sequencer::apply($course, $overwrite);
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'set' => new external_value(PARAM_INT, 'Number of activities that got the restriction of the path'),
            'replaced' => new external_value(PARAM_INT, 'Number of activities whose other restriction was replaced'),
            'kept' => new external_value(PARAM_INT, 'Number of activities whose other restriction stayed'),
            'unchanged' => new external_value(PARAM_INT, 'Number of activities that already had the restriction of the path'),
        ]);
    }
}
