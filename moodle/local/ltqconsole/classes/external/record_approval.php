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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqconsole\api\features;
use local_ltqconsole\local\contexts;

/**
 * Web service local_ltqconsole_record_approval.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class record_approval extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'feature' => new external_value(PARAM_RAW, 'Feature key'),
            'contextid' => new external_value(PARAM_INT, 'Context of the approval, 0 for the system', VALUE_DEFAULT, 0),
            'legalbasis' => new external_value(PARAM_TEXT, 'Legal basis, for example a works agreement'),
            'responsible' => new external_value(PARAM_TEXT, 'Function of the responsible body'),
            'documentref' => new external_value(PARAM_TEXT, 'Reference to the approval document', VALUE_DEFAULT, ''),
            'approvedat' => new external_value(PARAM_INT, 'Date of the approval, now if 0', VALUE_DEFAULT, 0),
            'scope' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUMEXT, 'Identifier of a field the approval makes visible'),
                'Visible fields',
                VALUE_DEFAULT,
                [],
            ),
        ]);
    }

    /**
     * Record an approval.
     *
     * @param string $feature Feature key.
     * @param int $contextid Context id or 0.
     * @param string $legalbasis Legal basis.
     * @param string $responsible Responsible body.
     * @param string $documentref Document reference.
     * @param int $approvedat Approval date.
     * @param string[] $scope Visible fields.
     * @return array
     */
    public static function execute(
        string $feature,
        int $contextid,
        string $legalbasis,
        string $responsible,
        string $documentref = '',
        int $approvedat = 0,
        array $scope = [],
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'feature' => $feature,
            'contextid' => $contextid,
            'legalbasis' => $legalbasis,
            'responsible' => $responsible,
            'documentref' => $documentref,
            'approvedat' => $approvedat,
            'scope' => $scope,
        ]);
        $context = contexts::get_flag_context($params['contextid']);
        self::validate_context($context);
        require_capability('local/ltqconsole:approve', $context);
        // Approvals are an instance decision (07, section 6.2; ADR-0007), also for category contexts.
        require_capability('local/ltqconsole:approve', \context_system::instance());

        $approval = features::record_approval(
            $params['feature'],
            $context,
            $params['legalbasis'],
            $params['responsible'],
            $params['documentref'],
            $params['approvedat'],
            $params['scope'],
        );
        return ['id' => (int) $approval->get('id')];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Approval id'),
        ]);
    }
}
