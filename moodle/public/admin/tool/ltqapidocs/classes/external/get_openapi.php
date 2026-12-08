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

namespace tool_ltqapidocs\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use tool_ltqapidocs\local\catalogue;
use tool_ltqapidocs\local\compat;
use tool_ltqapidocs\local\openapi;

/**
 * Web service tool_ltqapidocs_get_openapi (US-E17-011; 07, section 6.2): the OpenAPI 3.1 document of the web
 * services of the suite, optionally of one component.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_openapi extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(
                PARAM_COMPONENT,
                'Only the functions of this component of the suite, empty for all',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * OpenAPI document.
     *
     * @param string $component Component or empty.
     * @return array
     */
    public static function execute(string $component = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), ['component' => $component]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('tool/ltqapidocs:view', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'tool_ltqapidocs');
        }
        $component = (string) $params['component'];
        if ($component !== '' && !catalogue::is_suite_component($component)) {
            throw new \invalid_parameter_exception('The component does not belong to the suite.');
        }
        $functions = catalogue::functions(catalogue::records($component));
        $text = openapi::to_json(openapi::build($functions));
        return [
            'openapi' => $text,
            'functions' => count($functions),
            'undocumented' => catalogue::count_undocumented($functions),
            'sha256' => hash('sha256', $text),
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'openapi' => new external_value(PARAM_RAW, 'OpenAPI 3.1 document as JSON text'),
            'functions' => new external_value(PARAM_INT, 'Number of described functions'),
            'undocumented' => new external_value(PARAM_INT, 'Number of functions with missing descriptions'),
            'sha256' => new external_value(PARAM_ALPHANUM, 'SHA-256 checksum of the JSON text'),
        ], 'OpenAPI document and its key figures');
    }
}
