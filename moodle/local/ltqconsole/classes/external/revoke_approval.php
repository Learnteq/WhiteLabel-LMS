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

namespace local_ltqconsole\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqconsole\api\features;

/**
 * Web service local_ltqconsole_revoke_approval.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class revoke_approval extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'approvalid' => new external_value(PARAM_INT, 'Approval id'),
        ]);
    }

    /**
     * Revoke an approval.
     *
     * @param int $approvalid Approval id.
     * @return array
     */
    public static function execute(int $approvalid): array {
        global $DB;
        ['approvalid' => $approvalid] = self::validate_parameters(self::execute_parameters(), ['approvalid' => $approvalid]);
        $contextid = $DB->get_field('local_ltqconsole_approval', 'contextid', ['id' => $approvalid]);
        if (!$contextid) {
            throw new \invalid_parameter_exception('Approval does not exist');
        }
        // Approvals of deleted courses or categories are revoked with the right on instance level.
        $context = \context::instance_by_id((int) $contextid, IGNORE_MISSING) ?: \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqconsole:approve', $context);

        $approval = features::revoke_approval($approvalid);
        return ['revokedat' => (int) $approval->get('revokedat')];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'revokedat' => new external_value(PARAM_INT, 'Time of the revocation'),
        ]);
    }
}
