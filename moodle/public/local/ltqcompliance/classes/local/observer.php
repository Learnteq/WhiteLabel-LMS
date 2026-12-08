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

namespace local_ltqcompliance\local;

/**
 * Event observers of local_ltqcompliance.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * A course completion completes the open assignments of the person in that course. The event exists unchanged in
     * Moodle 5.1, 5.2 and 5.3 (public/lib/classes/event/course_completed.php).
     *
     * @param \core\event\course_completed $event Event.
     * @return void
     */
    public static function course_completed(\core\event\course_completed $event): void {
        global $DB;
        if (!compat::feature_enabled()) {
            return;
        }
        $userid = (int) $event->relateduserid;
        $courseid = (int) $event->courseid;
        [$in, $params] = $DB->get_in_or_equal(assignment::OPEN, SQL_PARAMS_NAMED);
        $params += ['userid' => $userid, 'courseid' => $courseid];
        $records = $DB->get_records_select(
            assignment::TABLE,
            "userid = :userid AND courseid = :courseid AND status {$in}",
            $params
        );
        if (!$records) {
            return;
        }
        $timecompleted = (int) ($event->other['timecompleted'] ?? 0) ?: (int) $DB->get_field_select(
            'course_completions',
            'timecompleted',
            'userid = :userid AND course = :courseid AND timecompleted IS NOT NULL',
            ['userid' => $userid, 'courseid' => $courseid]
        ) ?: $event->timecreated;
        $now = compat::now();
        foreach ($records as $asg) {
            $rule = rule::get((int) $asg->ruleid);
            $previous = assignment::previous($asg);
            if ($rule && assignment::completion_counts($rule, $asg, $timecompleted, $previous, max($now, $timecompleted))) {
                assignment::complete($asg, $timecompleted, 'course', 0, $rule, $previous);
            }
        }
        \cache::make('local_ltqcompliance', 'navigation')->delete($userid);
    }

    /**
     * A new or changed account, or a change of cohort membership, queues a recalculation of the person.
     *
     * @param \core\event\base $event Event.
     * @return void
     */
    public static function user_changed(\core\event\base $event): void {
        $userid = (int) ($event->relateduserid ?: $event->objectid);
        if ($event instanceof \core\event\cohort_member_added || $event instanceof \core\event\cohort_member_removed) {
            $userid = (int) $event->relateduserid;
        }
        sync::queue_user($userid);
    }

    /**
     * A role in the system context is a possible condition of rules; a change queues a recalculation of the person.
     *
     * @param \core\event\base $event Event role_assigned or role_unassigned.
     * @return void
     */
    public static function role_changed(\core\event\base $event): void {
        if ((int) $event->contextid !== (int) \context_system::instance()->id) {
            return;
        }
        sync::queue_user((int) $event->relateduserid);
    }
}
