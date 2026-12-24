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

namespace tool_ltqexport\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use tool_ltqexport\local\access;
use tool_ltqexport\local\compat;

/**
 * Web service tool_ltqexport_start_job (US-E20-002; 07, section 6.2): start an export of courses by category or by
 * a list of course ids. Needs tool/ltqexport:export in the category (or the system context for all courses) and in
 * the category of every listed course, and tool/ltqexport:exportuserdata for user data.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class start_job extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'kind' => new external_value(
                PARAM_ALPHA,
                'Kind of the export, only coursebackup in this version',
                VALUE_DEFAULT,
                'coursebackup'
            ),
            'categoryid' => new external_value(
                PARAM_INT,
                'Category whose courses are exported, 0 for all courses',
                VALUE_DEFAULT,
                0
            ),
            'includesubcategories' => new external_value(
                PARAM_BOOL,
                'Include the courses of subcategories',
                VALUE_DEFAULT,
                true
            ),
            'courseids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Course id'),
                'Courses to export instead of a category',
                VALUE_DEFAULT,
                []
            ),
            'userdata' => new external_value(
                PARAM_BOOL,
                'Include user data (needs tool/ltqexport:exportuserdata)',
                VALUE_DEFAULT,
                false
            ),
        ]);
    }

    /**
     * Start the export.
     *
     * @param string $kind Kind of the export.
     * @param int $categoryid Category, 0 for all courses.
     * @param bool $includesubcategories Include subcategories.
     * @param array $courseids Courses instead of a category.
     * @param bool $userdata Include user data.
     * @return array
     */
    public static function execute(
        string $kind = 'coursebackup',
        int $categoryid = 0,
        bool $includesubcategories = true,
        array $courseids = [],
        bool $userdata = false
    ): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'kind' => $kind,
            'categoryid' => $categoryid,
            'includesubcategories' => $includesubcategories,
            'courseids' => $courseids,
            'userdata' => $userdata,
        ]);
        if ($params['kind'] !== 'coursebackup') {
            throw new \invalid_parameter_exception('Unsupported kind of export.');
        }
        // The key exists on instance level only: check it before the category is loaded (US-E17-011 AK4).
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'tool_ltqexport');
        }
        $list = !empty($params['courseids']);
        $context = $list ? \context_system::instance() : self::category_context($params['categoryid']);
        self::validate_context($context);
        if ($list && !access::categories()) {
            // Without the right in any category the person may not export a single course.
            require_capability(access::CAP_EXPORT, $context);
        } else if (!$list) {
            require_capability(access::CAP_EXPORT, $context);
            if ($params['userdata']) {
                require_capability(access::CAP_USERDATA, $context);
            }
        }
        $request = (object) [
            'scope' => $list ? access::SCOPE_LIST : access::SCOPE_CATEGORY,
            'categoryid' => $params['categoryid'],
            'includesub' => $params['includesubcategories'],
            'courseids' => $params['courseids'],
            'userdata' => $params['userdata'],
        ];
        [, , $errors] = access::check_request($request, (int) $USER->id);
        if ($errors) {
            throw new \invalid_parameter_exception(implode(' ', array_map('strip_tags', $errors)));
        }
        $job = access::start($request, (int) $USER->id);
        return [
            'id' => (int) $job->id,
            'uuid' => (string) $job->uuid,
            'status' => (string) $job->status,
            'itemcount' => (int) $job->itemcount,
        ];
    }

    /**
     * Context of a category; an unknown category is an invalid parameter.
     *
     * @param int $categoryid Category id, 0 for the system.
     * @return \context
     */
    private static function category_context(int $categoryid): \context {
        if ($categoryid > 0 && !\core_course_category::get($categoryid, IGNORE_MISSING, true)) {
            throw new \invalid_parameter_exception('Unknown category.');
        }
        return access::category_context($categoryid);
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Job id'),
            'uuid' => new external_value(PARAM_ALPHANUMEXT, 'Portable identifier of the job'),
            'status' => new external_value(PARAM_ALPHA, 'Status of the job'),
            'itemcount' => new external_value(PARAM_INT, 'Number of courses'),
        ]);
    }
}
