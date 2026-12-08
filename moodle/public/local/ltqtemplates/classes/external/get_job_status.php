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
use local_ltqtemplates\local\access;
use local_ltqtemplates\local\compat;
use local_ltqtemplates\local\repository;

/**
 * Web service local_ltqtemplates_get_job_status (US-E05-001; 07, section 6.2).
 *
 * In version 0.1.0 a course is created synchronously, so a job is identified by the id of the created course. The
 * function returns done with the origin (template and version) for a course created from a template, and none for
 * other courses. Only persons who can see the course get an answer.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_job_status extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Id of the course returned by local_ltqtemplates_create_course'),
        ]);
    }

    /**
     * State of the creation of a course.
     *
     * @param int $courseid Course id.
     * @return array
     */
    public static function execute(int $courseid): array {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);
        if ($params['courseid'] <= 0 || $params['courseid'] == SITEID) {
            throw new \invalid_parameter_exception('Invalid course id.');
        }
        // Unknown and inaccessible courses give the same answer (QA-T0.1.0-011).
        $course = $DB->get_record('course', ['id' => $params['courseid']], '*', IGNORE_MISSING);
        if (!$course) {
            throw new \require_login_exception('Course or activity not accessible.');
        }
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        if (!compat::feature_enabled(access::FEATURE, $context)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqtemplates');
        }
        $categorycontext = \context_coursecat::instance((int) $course->category);
        if (!has_capability(access::CAP_USE, $categorycontext)) {
            require_capability('moodle/course:update', $context);
        }
        $sql = 'SELECT u.id, u.timecreated, t.uuid, v.version
                  FROM {' . repository::USE . '} u
             LEFT JOIN {' . repository::TPL . '} t ON t.id = u.tplid
             LEFT JOIN {' . repository::VER . '} v ON v.id = u.verid
                 WHERE u.courseid = :courseid';
        $origin = $DB->get_record_sql($sql, ['courseid' => $course->id]);
        return [
            'status' => $origin ? 'done' : 'none',
            'courseid' => (int) $course->id,
            'tpluuid' => (string) ($origin->uuid ?? ''),
            'version' => (int) ($origin->version ?? 0),
            'timecreated' => (int) ($origin->timecreated ?? 0),
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_ALPHA, 'done for a course created from a template, none otherwise'),
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'tpluuid' => new external_value(PARAM_RAW, 'Portable identifier of the template, empty if deleted or none'),
            'version' => new external_value(PARAM_INT, 'Version of the template, 0 if unknown'),
            'timecreated' => new external_value(PARAM_INT, 'Time of the creation, 0 if none'),
        ]);
    }
}
