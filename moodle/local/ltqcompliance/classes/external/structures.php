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

use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Structures shared by the web services of local_ltqcompliance.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structures {
    /**
     * Structure of a condition.
     *
     * @param bool $input Whether the structure describes input with defaults.
     * @return external_single_structure
     */
    public static function condition(bool $input): external_single_structure {
        $optional = $input ? VALUE_DEFAULT : VALUE_REQUIRED;
        return new external_single_structure([
            'groupno' => new external_value(
                PARAM_INT,
                'Condition group, conditions of a group are combined with AND',
                $optional,
                1
            ),
            'source' => new external_value(PARAM_ALPHA, 'profile, cohort or role'),
            'field' => new external_value(
                PARAM_ALPHANUMEXT,
                'Field of the account or profile_field_ plus short name',
                $optional,
                ''
            ),
            'operator' => new external_value(PARAM_ALPHA, 'eq, neq, in or contains', $optional, 'eq'),
            'value' => new external_value(PARAM_TEXT, 'Compared value; for in a comma separated list', $optional, ''),
            'cohortid' => new external_value(PARAM_INT, 'Cohort for the source cohort', $optional, 0),
            'roleid' => new external_value(PARAM_INT, 'Role in the system context for the source role', $optional, 0),
        ]);
    }

    /**
     * Fields of a rule without id and conditions.
     *
     * @param bool $input Whether the structure describes input with defaults.
     * @return array
     */
    public static function rule_fields(bool $input): array {
        $optional = $input ? VALUE_DEFAULT : VALUE_REQUIRED;
        return [
            'idnumber' => new external_value(PARAM_RAW_TRIMMED, 'ID number for presets and export', $optional, ''),
            'name' => new external_value(PARAM_TEXT, 'Name'),
            'description' => new external_value(PARAM_TEXT, 'Description', $optional, ''),
            'courseid' => new external_value(PARAM_INT, 'Course of the mandatory training'),
            'enabled' => new external_value(PARAM_BOOL, 'Whether the rule assigns', $optional, false),
            'priority' => new external_value(PARAM_INT, 'Order, lower first', $optional, 0),
            'matchmode' => new external_value(PARAM_ALPHA, 'all or any condition group', $optional, 'all'),
            'duemode' => new external_value(PARAM_ALPHA, 'afterassign, afterhire or fixed', $optional, 'afterassign'),
            'dueoffsetdays' => new external_value(PARAM_INT, 'Days after the assignment or hire date', $optional, 30),
            'duedate' => new external_value(PARAM_INT, 'Fixed deadline as Unix time', $optional, 0),
            'hirefield' => new external_value(
                PARAM_ALPHANUMEXT,
                'Short name of the profile field with the hire date',
                $optional,
                ''
            ),
            'recurmonths' => new external_value(PARAM_INT, 'Validity in months, 0 for no cycle', $optional, 0),
            'recurbase' => new external_value(PARAM_ALPHA, 'completion or duedate', $optional, 'completion'),
            'recurwindowdays' => new external_value(
                PARAM_INT,
                'Days before the expiry from which the renewal starts',
                $optional,
                0
            ),
            'reminderdays' => new external_value(PARAM_SEQUENCE, 'Days before the deadline, for example 14,7,1', $optional, ''),
            'escalation1days' => new external_value(
                PARAM_INT,
                'Days after the deadline for the line manager, 0 for none',
                $optional,
                0
            ),
            'escalation2days' => new external_value(
                PARAM_INT,
                'Days after the deadline for the configured role, 0 for none',
                $optional,
                0
            ),
        ];
    }

    /**
     * Structure of a stored rule.
     *
     * @return external_single_structure
     */
    public static function rule(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Rule'),
            'uuid' => new external_value(PARAM_ALPHANUMEXT, 'Stable identifier'),
        ] + self::rule_fields(false) + [
            'timemodified' => new external_value(PARAM_INT, 'Time of the last change'),
            'conditions' => new external_multiple_structure(self::condition(false), 'Conditions'),
        ]);
    }

    /**
     * Turn the parameters of a rule into the data object of rule::save().
     *
     * @param array $params Parameters.
     * @return \stdClass
     */
    public static function rule_data(array $params): \stdClass {
        $data = (object) $params;
        $data->conditions = array_map(fn($cond) => (object) $cond, $params['conditions'] ?? []);
        return $data;
    }
}
