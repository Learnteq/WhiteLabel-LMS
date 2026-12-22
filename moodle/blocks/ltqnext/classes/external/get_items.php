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

namespace block_ltqnext\external;

use block_ltqnext\local\compat;
use block_ltqnext\local\finder;
use block_ltqnext\local\hook_callbacks;
use block_ltqnext\local\store;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service block_ltqnext_get_items (US-E02-001, US-E03-001; 07, section 6.2).
 *
 * Returns only the entries of the calling person; there is no parameter for another person. Without a course the
 * entries of the dashboard, with a course those of the course page. Paginated with page and perpage (ADR-0024; 07,
 * section 6.3). Guests are rejected: all guests share one account. On the dashboard courses in which the feature is
 * switched off are left out.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_items extends external_api {
    /** @var int Default page size (07, section 6.3). */
    public const PERPAGE_DEFAULT = 50;

    /** @var int Largest page size (07, section 6.3). */
    public const MAX_PERPAGE = 500;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(
                PARAM_INT,
                'Course id for the entries of a course page, 0 for the dashboard',
                VALUE_DEFAULT,
                0
            ),
            'page' => new external_value(PARAM_INT, 'Page, starting at 0', VALUE_DEFAULT, 0),
            'perpage' => new external_value(
                PARAM_INT,
                'Entries per page, 1 to ' . self::MAX_PERPAGE,
                VALUE_DEFAULT,
                self::PERPAGE_DEFAULT
            ),
        ]);
    }

    /**
     * Entries of the calling person.
     *
     * @param int $courseid Course id or 0.
     * @param int $page Page.
     * @param int $perpage Entries per page.
     * @return array
     */
    public static function execute(int $courseid = 0, int $page = 0, int $perpage = self::PERPAGE_DEFAULT): array {
        global $DB;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['courseid' => $courseid, 'page' => $page, 'perpage' => $perpage]
        );
        if ($params['page'] < 0) {
            throw new \invalid_parameter_exception('The page must not be negative.');
        }
        if ($params['perpage'] < 1 || $params['perpage'] > self::MAX_PERPAGE) {
            throw new \invalid_parameter_exception('The page size must be between 1 and ' . self::MAX_PERPAGE . '.');
        }
        if ($params['courseid'] < 0 || $params['courseid'] == SITEID) {
            throw new \invalid_parameter_exception('Invalid course.');
        }

        if ($params['courseid'] > 0) {
            $course = $DB->get_record('course', ['id' => $params['courseid']]);
            if (!$course) {
                throw new \invalid_parameter_exception('Invalid course.');
            }
            $context = \context_course::instance($course->id);
            self::validate_context($context);
            if (isguestuser()) {
                throw new \require_login_exception('Guests have no entries.');
            }
            if (!compat::feature_enabled(hook_callbacks::FEATURE, $context)) {
                throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
            }
            $data = store::course($course);
            $mode = 'course';
        } else {
            $context = \context_system::instance();
            self::validate_context($context);
            if (isguestuser()) {
                throw new \require_login_exception('Guests have no entries.');
            }
            if (!compat::feature_enabled(hook_callbacks::FEATURE, $context)) {
                throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
            }
            $data = store::dashboard();
            $mode = 'dashboard';
        }

        $items = [];
        foreach (array_slice($data['items'], $params['page'] * $params['perpage'], $params['perpage']) as $item) {
            $items[] = [
                'cmid' => $item['cmid'],
                'courseid' => $item['courseid'],
                'name' => $item['name'],
                'modname' => $item['modname'],
                'url' => $item['url'],
                'timedue' => $item['timedue'],
                'overdue' => $item['timedue'] > 0 && $item['timedue'] < compat::now(),
                'actionname' => $item['actionname'],
                'source' => $item['source'],
            ];
        }
        $courses = [];
        foreach ($data['courses'] as $course) {
            $courses[] = [
                'courseid' => $course['courseid'],
                'fullname' => $course['fullname'],
                'shortname' => $course['shortname'],
                'tracking' => $course['tracking'],
                'percent' => $course['percent'],
                'completed' => $course['completed'],
                'total' => $course['total'],
            ];
        }
        return [
            'mode' => $mode,
            'state' => $data['state'],
            'total' => count($data['items']),
            'items' => $items,
            'courses' => $courses,
            'nextdue' => isset($data['nextdue']['cmid']) ? (int) $data['nextdue']['cmid'] : 0,
            'nextduetime' => isset($data['nextdue']['timedue']) ? (int) $data['nextdue']['timedue'] : 0,
        ];
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'mode' => new external_value(PARAM_ALPHA, 'dashboard or course'),
            'state' => new external_value(PARAM_ALPHA, 'items, alldone, nocourses, nolearning or empty'),
            'total' => new external_value(PARAM_INT, 'Number of all entries'),
            'items' => new external_multiple_structure(new external_single_structure([
                'cmid' => new external_value(PARAM_INT, 'Course module id'),
                'courseid' => new external_value(PARAM_INT, 'Course id'),
                'name' => new external_value(PARAM_TEXT, 'Name of the activity as plain text'),
                'modname' => new external_value(PARAM_PLUGIN, 'Module name'),
                'url' => new external_value(PARAM_URL, 'Link to the activity'),
                'timedue' => new external_value(PARAM_INT, 'Deadline (Unix time, UTC), 0 for none'),
                'overdue' => new external_value(PARAM_BOOL, 'Whether the deadline has passed'),
                'actionname' => new external_value(PARAM_TEXT, 'Next step from the calendar, empty for none'),
                'source' => new external_value(PARAM_ALPHA, 'deadline, continue, start or next'),
            ]), 'Next activities of the user'),
            'courses' => new external_multiple_structure(new external_single_structure([
                'courseid' => new external_value(PARAM_INT, 'Course id'),
                'fullname' => new external_value(PARAM_TEXT, 'Course name as plain text'),
                'shortname' => new external_value(PARAM_TEXT, 'Short name as plain text'),
                'tracking' => new external_value(PARAM_BOOL, 'Whether activity completion applies'),
                'percent' => new external_value(PARAM_INT, 'Completed activities in percent, 0 without completion'),
                'completed' => new external_value(PARAM_INT, 'Completed activities'),
                'total' => new external_value(PARAM_INT, 'Activities with completion'),
            ]), 'Courses with their progress'),
            'nextdue' => new external_value(PARAM_INT, 'Course module of the next deadline of the course, 0 for none'),
            'nextduetime' => new external_value(PARAM_INT, 'Time of the next deadline of the course, 0 for none'),
        ]);
    }
}
