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
use local_ltqcompliance\local\evaluator;
use local_ltqcompliance\local\rule;

/**
 * Web service local_ltqcompliance_preview_rule (US-E11-001 AK3): number of matching persons before saving. Returns only
 * the number, no names (data minimisation).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preview_rule extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'matchmode' => new external_value(PARAM_ALPHA, 'all or any condition group', VALUE_DEFAULT, 'all'),
            'conditions' => new external_multiple_structure(structures::condition(true), 'Conditions'),
        ]);
    }

    /**
     * Count the matching persons.
     *
     * @param string $matchmode Match mode.
     * @param array $conditions Conditions.
     * @return array
     */
    public static function execute(string $matchmode, array $conditions): array {
        $params = self::validate_parameters(self::execute_parameters(), ['matchmode' => $matchmode,
            'conditions' => $conditions]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqcompliance:managerules', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqcompliance');
        }
        if (!in_array($params['matchmode'], rule::MATCHMODES, true)) {
            throw new \invalid_parameter_exception('matchmode');
        }
        foreach ($params['conditions'] as $cond) {
            $error = rule::validate_condition((object) $cond);
            if ($error !== null) {
                throw new \invalid_parameter_exception($error);
            }
        }
        $data = structures::rule_data($params);
        return ['count' => evaluator::count($data)];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'count' => new external_value(PARAM_INT, 'Number of matching persons'),
        ]);
    }
}
