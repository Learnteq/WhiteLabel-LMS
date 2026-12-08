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
use local_ltqconsole\local\contexts;

/**
 * Web service local_ltqconsole_set_feature_state.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_feature_state extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'feature' => new external_value(PARAM_RAW, 'Feature key'),
            'contextid' => new external_value(PARAM_INT, 'System, category or course context, 0 for the system'),
            'state' => new external_value(PARAM_ALPHA, 'on, off or inherit'),
            'reason' => new external_value(PARAM_TEXT, 'Optional reason', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Store the state of a feature in a context.
     *
     * @param string $feature Feature key.
     * @param int $contextid Context id or 0.
     * @param string $state on, off or inherit.
     * @param string $reason Optional reason.
     * @return array
     */
    public static function execute(string $feature, int $contextid, string $state, string $reason = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'feature' => $feature,
            'contextid' => $contextid,
            'state' => $state,
            'reason' => $reason,
        ]);
        $context = contexts::get_flag_context($params['contextid']);
        self::validate_context($context);
        require_capability('local/ltqconsole:manageflags', $context);
        $value = contexts::state_value($params['state']);

        $changed = features::set_state($params['feature'], $context, $value, $params['reason']);
        return [
            'changed' => $changed,
            'ownstate' => contexts::state_name(features::get_own_state($params['feature'], $context)),
            'enabled' => features::enabled($params['feature'], $context),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'changed' => new external_value(PARAM_BOOL, 'Whether the stored value changed'),
            'ownstate' => new external_value(PARAM_ALPHA, 'Stored state in this context: on, off or inherit'),
            'enabled' => new external_value(PARAM_BOOL, 'Effective state after the change'),
        ]);
    }
}
