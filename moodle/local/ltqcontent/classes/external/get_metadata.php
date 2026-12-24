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

namespace local_ltqcontent\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqcontent\api\content;
use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\api\metadata;
use local_ltqcontent\local\compat;

/**
 * Web service local_ltqcontent_get_metadata (EP-08, US-E28-005).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_metadata extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of a course or an activity'),
        ]);
    }

    /**
     * Metadata of a course or an activity.
     *
     * @param int $contextid Context id.
     * @return array
     */
    public static function execute(int $contextid): array {
        $params = self::validate_parameters(self::execute_parameters(), ['contextid' => $contextid]);
        // The key exists on instance level only: check it before the record is loaded (US-E17-011 AK4).
        if (!compat::feature_enabled(content::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        $context = self::get_context_from_params(['contextid' => $params['contextid']]);
        if (!metadata::is_supported_context($context)) {
            throw new \invalid_parameter_exception('The context is neither a course nor an activity.');
        }
        self::validate_context($context);
        require_capability('local/ltqcontent:read', $context);
        if ($context->contextlevel == CONTEXT_MODULE) {
            [$course, $cm] = get_course_and_cm_from_cmid((int) $context->instanceid);
            if (!$cm->uservisible) {
                throw new \require_login_exception('Activity is not visible');
            }
        }
        return structures::export_metadata($context, fieldprofile::for_request());
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return structures::metadata();
    }
}
