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
use local_ltqconsole\local\declaration;

/**
 * Web service local_ltqconsole_get_features.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_features extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'System, category or course context, 0 for the system', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * List all declared features with their state in the context.
     *
     * @param int $contextid Context id or 0.
     * @return array
     */
    public static function execute(int $contextid = 0): array {
        ['contextid' => $contextid] = self::validate_parameters(self::execute_parameters(), ['contextid' => $contextid]);
        $context = contexts::get_flag_context($contextid);
        self::validate_context($context);
        require_capability('local/ltqconsole:view', $context);

        $result = [];
        foreach (features::get_declarations() as $declaration) {
            $result[] = self::export_declaration($declaration, $context);
        }
        return [
            'contextid' => $context->id,
            'level' => declaration::level_name($context->contextlevel),
            'features' => $result,
        ];
    }

    /**
     * Export one declaration with its state.
     *
     * @param declaration $declaration Declaration.
     * @param \context $context Context.
     * @return array
     */
    public static function export_declaration(declaration $declaration, \context $context): array {
        $key = $declaration->key;
        return [
            'key' => $key,
            'component' => $declaration->component,
            'title' => $declaration->get_title(),
            'description' => $declaration->get_description(),
            'defaultstate' => $declaration->default,
            'levels' => array_map([declaration::class, 'level_name'], $declaration->levels),
            'dependencies' => $declaration->dependencies,
            'requiresapproval' => $declaration->requiresapproval,
            'approved' => $declaration->requiresapproval ? features::has_valid_approval($key, $context) : true,
            'packageallowed' => features::is_package_allowed($key),
            'levelallowed' => $declaration->allows_level($context->contextlevel),
            'ownstate' => contexts::state_name(features::get_own_state($key, $context)),
            'inheritedstate' => features::get_inherited_state($key, $context),
            'enabled' => features::enabled($key, $context),
        ];
    }

    /**
     * Structure of one exported declaration.
     *
     * @return external_single_structure
     */
    public static function feature_structure(): external_single_structure {
        return new external_single_structure([
            'key' => new external_value(PARAM_RAW, 'Feature key'),
            'component' => new external_value(PARAM_COMPONENT, 'Declaring component'),
            'title' => new external_value(PARAM_TEXT, 'Title'),
            'description' => new external_value(PARAM_TEXT, 'Description'),
            'defaultstate' => new external_value(PARAM_BOOL, 'Declared default'),
            'levels' => new external_multiple_structure(
                new external_value(PARAM_ALPHA, 'system, category or course'),
                'Levels on which the feature can be switched',
            ),
            'dependencies' => new external_multiple_structure(
                new external_value(PARAM_RAW, 'Feature key'),
                'Features this feature needs',
            ),
            'requiresapproval' => new external_value(PARAM_BOOL, 'Personal evaluation that needs an approval'),
            'approved' => new external_value(PARAM_BOOL, 'Valid approval exists or none is needed'),
            'packageallowed' => new external_value(PARAM_BOOL, 'Included in the booked package'),
            'levelallowed' => new external_value(PARAM_BOOL, 'Can be switched in this context'),
            'ownstate' => new external_value(PARAM_ALPHA, 'Stored state in this context: on, off or inherit'),
            'inheritedstate' => new external_value(PARAM_BOOL, 'Configured state without the own entry'),
            'enabled' => new external_value(PARAM_BOOL, 'Effective state'),
        ]);
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'contextid' => new external_value(PARAM_INT, 'Context id'),
            'level' => new external_value(PARAM_ALPHA, 'system, category or course'),
            'features' => new external_multiple_structure(self::feature_structure(), 'Features of the catalogue'),
        ]);
    }
}
