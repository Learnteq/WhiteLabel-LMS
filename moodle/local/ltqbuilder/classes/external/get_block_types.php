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

namespace local_ltqbuilder\external;

use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service local_ltqbuilder_get_block_types: list the registered block types with name, category and properties schema.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_block_types extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the page, 0 for the system', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * List the block types.
     *
     * @param int $contextid Context id or 0.
     * @return array
     */
    public static function execute(int $contextid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), ['contextid' => $contextid]);
        $context = $params['contextid'] ? \context::instance_by_id($params['contextid']) : \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqbuilder:edit', $context);
        \local_ltqbuilder\local\feature::require_enabled($context);
        $types = [];
        foreach (\local_ltqbuilder\local\registry::get_types() as $type) {
            $types[] = [
                'name' => $type->get_name(),
                'component' => $type->get_component(),
                'version' => $type->get_version(),
                'category' => $type->get_category(),
                'title' => $type->get_title(),
                'description' => $type->get_description(),
                'icon' => $type->get_icon(),
                'dynamic' => $type->is_dynamic(),
                'rules' => $type->get_rules(),
                'schema' => json_encode($type->get_props_schema()),
            ];
        }
        return ['types' => $types];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'types' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_ALPHANUMEXT, 'Type name'),
                'component' => new external_value(PARAM_COMPONENT, 'Providing component'),
                'version' => new external_value(PARAM_INT, 'Current version'),
                'category' => new external_value(PARAM_ALPHA, 'Category of the library'),
                'title' => new external_value(PARAM_TEXT, 'Localised name'),
                'description' => new external_value(PARAM_TEXT, 'Localised description'),
                'icon' => new external_value(PARAM_RAW, 'Pix icon of the core'),
                'dynamic' => new external_value(PARAM_BOOL, 'Whether the block is rendered per request'),
                'rules' => new external_multiple_structure(new external_value(PARAM_ALPHANUMEXT, 'Rule')),
                'schema' => new external_value(PARAM_RAW, 'JSON Schema of the properties'),
            ])),
        ]);
    }
}
