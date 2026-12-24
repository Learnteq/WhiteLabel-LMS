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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqcontent\api\content;
use local_ltqcontent\local\compat;

/**
 * Web service local_ltqcontent_get_course_structure (EP-06, US-E28-003, US-E28-006).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_course_structure extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'page' => new external_value(PARAM_INT, 'Page of the activities, from 0', VALUE_DEFAULT, 0),
            'perpage' => new external_value(
                PARAM_INT,
                'Activities per page, 1 to 500',
                VALUE_DEFAULT,
                content::PERPAGE_DEFAULT
            ),
        ]);
    }

    /**
     * Sections and one page of activities of a course that the caller may see.
     *
     * @param int $courseid Course id.
     * @param int $page Page.
     * @param int $perpage Activities per page.
     * @return array
     */
    public static function execute(int $courseid, int $page = 0, int $perpage = content::PERPAGE_DEFAULT): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'page' => $page,
            'perpage' => $perpage,
        ]);
        // The key exists on instance level only: check it before the record is loaded (US-E17-011 AK4).
        if (!compat::feature_enabled(content::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        $context = \context_course::instance($params['courseid']);
        self::validate_context($context);
        return content::get_course_structure(
            (int) $params['courseid'],
            (int) $params['page'],
            (int) $params['perpage'],
            '',
            'local_ltqcontent_get_course_structure'
        );
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'course' => structures::course(),
            'sections' => new external_multiple_structure(structures::section(), 'Sections the caller may see'),
            'total' => new external_value(PARAM_INT, 'Number of activities the caller may see'),
            'page' => new external_value(PARAM_INT, 'Page'),
            'perpage' => new external_value(PARAM_INT, 'Activities per page'),
            'items' => new external_multiple_structure(structures::activity(), 'Activities of the page'),
        ]);
    }
}
