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
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\compat;

/**
 * Web service local_ltqcompliance_set_completion (US-E11-002, US-E20-003): record a completion manually or from an
 * import, for example a training outside the platform.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_completion extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Assignment'),
            'timecompleted' => new external_value(PARAM_INT, 'Time of the completion, 0 for now', VALUE_DEFAULT, 0),
            'source' => new external_value(PARAM_ALPHA, 'manual or import', VALUE_DEFAULT, 'manual'),
        ]);
    }

    /**
     * Complete the assignment.
     *
     * @param int $id Assignment.
     * @param int $timecompleted Time of the completion.
     * @param string $source Source.
     * @return array
     */
    public static function execute(int $id, int $timecompleted = 0, string $source = 'manual'): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['id' => $id, 'timecompleted' => $timecompleted,
            'source' => $source]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqcompliance:manageassignments', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqcompliance');
        }
        if (!in_array($params['source'], ['manual', 'import'], true)) {
            throw new \invalid_parameter_exception('source');
        }
        $asg = assignment::get($params['id']);
        if (!$asg) {
            throw new \invalid_parameter_exception('Unknown assignment.');
        }
        if (!in_array($asg->status, assignment::OPEN, true)) {
            throw new \moodle_exception('error:notopen', 'local_ltqcompliance');
        }
        $now = compat::now();
        $time = $params['timecompleted'] > 0 ? min($params['timecompleted'], $now) : $now;
        $asg = assignment::complete($asg, $time, $params['source'], (int) $USER->id);
        return [
            'id' => (int) $asg->id,
            'status' => (string) $asg->status,
            'timecompleted' => (int) $asg->timecompleted,
            'timeexpires' => (int) $asg->timeexpires,
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Assignment'),
            'status' => new external_value(PARAM_ALPHA, 'New state'),
            'timecompleted' => new external_value(PARAM_INT, 'Completion'),
            'timeexpires' => new external_value(PARAM_INT, 'End of the validity, 0 without cycle'),
        ]);
    }
}
