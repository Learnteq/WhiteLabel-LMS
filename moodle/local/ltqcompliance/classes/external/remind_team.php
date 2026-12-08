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
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\notifier;

/**
 * Web service local_ltqcompliance_remind_team (US-E11-006 AK2 and AK5): the line manager reminds overdue and soon due
 * members of the own team. A person outside the team gets no reminder; the attempt is logged.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class remind_team extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'userid' => new external_value(
                PARAM_INT,
                'Only this member, 0 for all overdue and soon due members',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Send the reminders.
     *
     * @param int $userid Member or 0.
     * @return array
     */
    public static function execute(int $userid = 0): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['userid' => $userid]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqcompliance:viewteam', $context);
        if (!compat::team_enabled()) {
            throw new \moodle_exception('teamdisabled', 'local_ltqcompliance');
        }
        if (!in_array(compat::FIELD_STATE, compat::team_fields(), true)) {
            throw new \moodle_exception('error:scopenostate', 'local_ltqcompliance');
        }
        $count = notifier::remind_team((int) $USER->id, $params['userid'] > 0 ? $params['userid'] : null, compat::now());
        return ['sent' => $count];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'sent' => new external_value(PARAM_INT, 'Number of sent reminders'),
        ]);
    }
}
