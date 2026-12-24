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

namespace local_ltqteamview\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqteamview\local\access;
use local_ltqteamview\local\compat;
use local_ltqteamview\local\status;

/**
 * Web service local_ltqteamview_get_team_status (US-E10-003, US-E19-015 AK4): the duty trainings of the team members
 * of the current line manager with state and deadline, only for the fields of the approval. A person outside the team
 * gets no data; the attempt is logged (AK2). Every successful call triggers team_status_viewed. No grades, attempts or
 * access times are part of the structure (AK3). Only for AJAX with session key, not in the mobile service
 * (QA-TV0.1.0-007).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_team_status extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Only this member, 0 for the whole team', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Team status.
     *
     * @param int $userid Member or 0.
     * @return array
     */
    public static function execute(int $userid = 0): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['userid' => $userid]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqteamview:view', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqteamview');
        }
        $userid = (int) $params['userid'];
        if ($userid > 0 && !access::is_visible_member((int) $USER->id, $userid)) {
            access::log_denied($userid, 'ws');
            throw new \moodle_exception('notinteam', 'local_ltqteamview');
        }
        $team = status::team((int) $USER->id, compat::now(), $userid);
        // Every read of employee data leaves a trace, as on the page (QA-TV0.1.0-004).
        \local_ltqteamview\event\team_status_viewed::create_for($team['size'], $userid, 'ws')->trigger();
        $members = [];
        foreach ($team['members'] as $member) {
            $courses = [];
            foreach ($member['courses'] as $course) {
                $courses[] = [
                    'courseid' => $course['courseid'],
                    'coursename' => $course['coursename'],
                    'origin' => $course['origin'],
                    'status' => $course['status'],
                    'timedue' => $course['timedue'],
                ];
            }
            $members[] = ['userid' => $member['userid'], 'fullname' => $member['fullname'], 'courses' => $courses];
        }
        return ['members' => $members, 'visiblefields' => $team['fields']];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'members' => new external_multiple_structure(new external_single_structure([
                'userid' => new external_value(PARAM_INT, 'Member'),
                'fullname' => new external_value(PARAM_NOTAGS, 'Full name'),
                'courses' => new external_multiple_structure(new external_single_structure([
                    'courseid' => new external_value(PARAM_INT, 'Course'),
                    'coursename' => new external_value(PARAM_TEXT, 'Name of the course'),
                    'origin' => new external_value(PARAM_ALPHA, 'compliance (mandatory training) or enrolment'),
                    'status' => new external_value(PARAM_ALPHA, 'assigned, inprogress, completed or overdue'),
                    'timedue' => new external_value(PARAM_INT, 'Deadline, 0 without one or without the field duedate'),
                ]), 'Duty trainings, empty without the field completionstate'),
            ]), 'Members of the team'),
            'visiblefields' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUMEXT, 'Field of the approval'),
                'Fields the approval makes visible'
            ),
        ]);
    }
}
