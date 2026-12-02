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

namespace local_ltqtemplates\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqtemplates\local\creator;

/**
 * Web service local_ltqtemplates_create_course (US-E05-001; 07, section 6.2).
 *
 * Creates a course from the current version of a released template in a category, after checking the feature,
 * local/ltqtemplates:use and moodle/course:create in the category and the release of the template for it. The
 * creation runs synchronously; the status is done when the function returns.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_course extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'templateid' => new external_value(PARAM_INT, 'Template id'),
            'categoryid' => new external_value(PARAM_INT, 'Target category'),
            'fullname' => new external_value(PARAM_TEXT, 'Full name of the new course'),
            'shortname' => new external_value(
                PARAM_TEXT,
                'Short name, empty to derive it from the full name',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Create the course.
     *
     * @param int $templateid Template id.
     * @param int $categoryid Target category.
     * @param string $fullname Full name.
     * @param string $shortname Short name or empty.
     * @return array
     */
    public static function execute(int $templateid, int $categoryid, string $fullname, string $shortname = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'templateid' => $templateid,
            'categoryid' => $categoryid,
            'fullname' => $fullname,
            'shortname' => $shortname,
        ]);
        if ($params['templateid'] <= 0 || $params['categoryid'] <= 0) {
            throw new \invalid_parameter_exception('Template and category must be positive ids.');
        }
        if (trim($params['fullname']) === '' || \core_text::strlen($params['fullname']) > 254) {
            throw new \invalid_parameter_exception('The full name must have 1 to 254 characters.');
        }
        if (\core_text::strlen($params['shortname']) > 100) {
            throw new \invalid_parameter_exception('The short name must have at most 100 characters.');
        }
        $context = \context_coursecat::instance($params['categoryid']);
        self::validate_context($context);
        $result = creator::create(
            $params['templateid'],
            $params['fullname'],
            $params['shortname'],
            $params['categoryid']
        );
        return [
            'status' => 'done',
            'courseid' => (int) $result['course']->id,
            'shortname' => $result['course']->shortname,
            'version' => (int) $result['version']->version,
            'sections' => (int) $result['sections'],
            'activities' => (int) $result['activities'],
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_ALPHA, 'done'),
            'courseid' => new external_value(PARAM_INT, 'Id of the new course'),
            'shortname' => new external_value(PARAM_TEXT, 'Short name of the new course'),
            'version' => new external_value(PARAM_INT, 'Version of the template'),
            'sections' => new external_value(PARAM_INT, 'Number of sections without the general section'),
            'activities' => new external_value(PARAM_INT, 'Number of activities'),
        ]);
    }
}
