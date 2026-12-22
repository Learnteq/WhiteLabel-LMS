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
use local_ltqcompliance\local\rule;

/**
 * Web service local_ltqcompliance_save_rule (US-E11-001 to US-E11-005; 07, section 6.2).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_rule extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'rule' => new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Rule, 0 for a new rule', VALUE_DEFAULT, 0),
            ] + structures::rule_fields(true) + [
                'conditions' => new external_multiple_structure(structures::condition(true), 'Conditions'),
            ], 'Rule to create or change'),
        ]);
    }

    /**
     * Create or change the rule.
     *
     * @param array $rule Rule.
     * @return array
     */
    public static function execute(array $rule): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['rule' => $rule]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqcompliance:managerules', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqcompliance');
        }
        $saved = rule::save(structures::rule_data($params['rule']), (int) $USER->id);
        return rule::export($saved);
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return structures::rule();
    }
}
