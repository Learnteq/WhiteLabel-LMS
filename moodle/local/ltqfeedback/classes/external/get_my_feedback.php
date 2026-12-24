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

namespace local_ltqfeedback\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqfeedback\local\access;
use local_ltqfeedback\local\listing;

/**
 * Web service local_ltqfeedback_get_my_feedback (US-E06-007, US-E04-011; 07, section 6.2).
 *
 * Returns only the released grades and feedback of the calling person; there is no parameter for another person.
 * Filters for course and period, paginated with page and perpage (ADR-0024; 07, section 6.3). The function only reads:
 * entries are marked as new, but the time of the last visit is set by the page and the app view, not here.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_my_feedback extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id to filter by, 0 for all courses', VALUE_DEFAULT, 0),
            'timefrom' => new external_value(PARAM_INT, 'Start of the period (Unix time, UTC), 0 without start', VALUE_DEFAULT, 0),
            'timeto' => new external_value(PARAM_INT, 'End of the period (Unix time, UTC), 0 without end', VALUE_DEFAULT, 0),
            'page' => new external_value(PARAM_INT, 'Page, starting at 0', VALUE_DEFAULT, 0),
            'perpage' => new external_value(
                PARAM_INT,
                'Entries per page, 1 to ' . listing::MAX_PERPAGE,
                VALUE_DEFAULT,
                listing::PERPAGE_DEFAULT
            ),
        ]);
    }

    /**
     * Released grades and feedback of the calling person.
     *
     * @param int $courseid Course filter.
     * @param int $timefrom Start of the period.
     * @param int $timeto End of the period.
     * @param int $page Page.
     * @param int $perpage Entries per page.
     * @return array
     */
    public static function execute(
        int $courseid = 0,
        int $timefrom = 0,
        int $timeto = 0,
        int $page = 0,
        int $perpage = listing::PERPAGE_DEFAULT
    ): array {
        global $DB, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'timefrom' => $timefrom,
            'timeto' => $timeto,
            'page' => $page,
            'perpage' => $perpage,
        ]);
        if ($params['courseid'] < 0 || $params['courseid'] == SITEID) {
            throw new \invalid_parameter_exception('The course id must be 0 or the id of a course.');
        }
        if ($params['timefrom'] < 0 || $params['timeto'] < 0) {
            throw new \invalid_parameter_exception('Times must not be negative.');
        }
        if ($params['timeto'] > 0 && $params['timefrom'] > $params['timeto']) {
            throw new \invalid_parameter_exception('The start of the period must not be after its end.');
        }
        if ($params['page'] < 0) {
            throw new \invalid_parameter_exception('The page must not be negative.');
        }
        if ($params['perpage'] < 1 || $params['perpage'] > listing::MAX_PERPAGE) {
            throw new \invalid_parameter_exception('The page size must be between 1 and ' . listing::MAX_PERPAGE . '.');
        }

        $context = \context_system::instance();
        self::validate_context($context);
        access::require_view();
        if ($params['courseid'] > 0) {
            if (!$DB->record_exists('course', ['id' => $params['courseid']])) {
                throw new \invalid_parameter_exception('The course does not exist.');
            }
            // Login and access to the course, as for every function with a course parameter.
            self::validate_context(\context_course::instance($params['courseid']));
        }

        $data = listing::get(
            (int) $USER->id,
            $params['courseid'],
            $params['timefrom'],
            $params['timeto'],
            $params['page'],
            $params['perpage'],
            true
        );
        return [
            'total' => $data['total'],
            'newcount' => $data['newcount'],
            'lastseen' => (int) ($data['lastseen'] ?? 0),
            'courses' => $data['courses'],
            'items' => $data['items'],
        ];
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Number of all entries that match the filters'),
            'newcount' => new external_value(PARAM_INT, 'Number of new entries that match the filters'),
            'lastseen' => new external_value(PARAM_INT, 'Time of the last visit of the page (Unix time, UTC), 0 for never'),
            'courses' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Course id'),
                'name' => new external_value(PARAM_TEXT, 'Course name as plain text'),
            ]), 'Courses with entries, for the course filter'),
            'items' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Id of the grade in the gradebook'),
                'courseid' => new external_value(PARAM_INT, 'Course id'),
                'coursename' => new external_value(PARAM_TEXT, 'Course name as plain text'),
                'cmid' => new external_value(PARAM_INT, 'Course module id, 0 for a grade item of the gradebook'),
                'modname' => new external_value(PARAM_ALPHANUMEXT, 'Module name, empty for a grade item of the gradebook'),
                'typename' => new external_value(PARAM_TEXT, 'Type of the activity or grade item as plain text'),
                'name' => new external_value(PARAM_TEXT, 'Name of the activity or grade item as plain text'),
                'url' => new external_value(PARAM_URL, 'Link to the activity or to the grades of the course'),
                'grade' => new external_value(PARAM_TEXT, 'Grade as text as the gradebook shows it, empty without grade'),
                'feedback' => new external_value(PARAM_RAW, 'Feedback as HTML, filtered and cleaned, empty without feedback'),
                'files' => new external_multiple_structure(new external_single_structure([
                    'filename' => new external_value(PARAM_FILE, 'File name'),
                    'url' => new external_value(PARAM_URL, 'Link to the file'),
                    'filesize' => new external_value(PARAM_INT, 'Size in bytes'),
                    'mimetype' => new external_value(PARAM_RAW, 'Media type'),
                    'timemodified' => new external_value(PARAM_INT, 'Time of the last change (Unix time, UTC)'),
                ]), 'Feedback files of an assignment'),
                'grader' => new external_value(PARAM_TEXT, 'Name of the grader if the activity shows it, else empty'),
                'time' => new external_value(PARAM_INT, 'Time of the grade or feedback (Unix time, UTC)'),
                'isnew' => new external_value(PARAM_BOOL, 'Whether the entry is newer than the last visit of the page'),
            ]), 'Feedback entries'),
        ]);
    }
}
