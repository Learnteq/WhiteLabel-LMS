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
use core_external\external_value;
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\rule;

/**
 * Web service local_ltqcompliance_get_rules (US-E11-001; 07, section 6.2).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_rules extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'onlyenabled' => new external_value(PARAM_BOOL, 'Only enabled rules', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * List the rules.
     *
     * @param bool $onlyenabled Only enabled rules.
     * @return array
     */
    public static function execute(bool $onlyenabled = false): array {
        $params = self::validate_parameters(self::execute_parameters(), ['onlyenabled' => $onlyenabled]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqcompliance:managerules', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqcompliance');
        }
        return array_values(array_map([rule::class, 'export'], rule::get_all($params['onlyenabled'])));
    }

    /**
     * Return values.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(structures::rule(), 'Rules');
    }
}
