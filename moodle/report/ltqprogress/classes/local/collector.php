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

namespace report_ltqprogress\local;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/grouplib.php');

/**
 * Collects the rows of the course report (US-E10-002): per participant the completion rate, the number of open
 * submissions and the last access to the course.
 *
 * The number of database queries does not depend on the number of participants, except for assignments with team
 * submission (one query per grouping) and for activities with access restrictions (check of the core per activity).
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class collector {
    /** @var int Days without access to the course after which a participant counts as inactive (US-E10-002 AK2). */
    public const INACTIVE_DAYS = 14;

    /** @var int Participants per page of the report. */
    public const PERPAGE = 50;

    /**
     * Time before which the last access counts as inactive.
     *
     * @return int
     */
    public static function inactive_before(): int {
        return compat::now() - self::INACTIVE_DAYS * DAYSECS;
    }

    /**
     * Participants of the course the current person may see, sorted by name. These are the participants the reports
     * of the core track: actively enrolled with moodle/course:isincompletionreports.
     *
     * @param \stdClass $course Course.
     * @param int $groupid Group, 0 for all groups the person may see.
     * @return \stdClass[] User records with the name fields, indexed by user id.
     */
    public static function participants(\stdClass $course, int $groupid = 0): array {
        $context = \context_course::instance($course->id);
        $completion = new \completion_info($course);
        $sort = 'u.lastname ASC, u.firstname ASC, u.id ASC';
        $visible = access::visible_groups($course, $context);
        if ($groupid !== 0 || $visible === null) {
            if ($groupid !== 0 && $visible !== null && !in_array($groupid, $visible, true)) {
                return [];
            }
            return $completion->get_tracked_users('', [], $groupid, $sort);
        }
        $users = [];
        foreach ($visible as $visiblegroup) {
            $users += $completion->get_tracked_users('', [], $visiblegroup, $sort);
        }
        uasort($users, static fn($a, $b) => [$a->lastname, $a->firstname, $a->id] <=> [$b->lastname, $b->firstname, $b->id]);
        return $users;
    }

    /**
     * Rows of the report.
     *
     * @param \stdClass $course Course.
     * @param int $groupid Group, 0 for all groups the person may see.
     * @param bool $inactiveonly Only participants without access for more than INACTIVE_DAYS days.
     * @return \stdClass[] Rows indexed by user id with userid, fullname, completed, total, percent (null without
     *      tracked activities), opensubmissions, lastaccess (0 for never) and inactive.
     */
    public static function rows(\stdClass $course, int $groupid = 0, bool $inactiveonly = false): array {
        global $DB;
        $users = self::participants($course, $groupid);
        if (!$users) {
            return [];
        }
        $context = \context_course::instance($course->id);
        $viewfullnames = has_capability('moodle/site:viewfullnames', $context);

        [$total, $completed] = self::completed($course);
        $open = self::open_submissions($course, $users);
        $lastaccess = $DB->get_records_menu('user_lastaccess', ['courseid' => $course->id], '', 'userid, timeaccess');
        $enrolled = $DB->get_records_sql_menu(
            "SELECT ue.userid, MIN(CASE WHEN ue.timestart > 0 THEN ue.timestart ELSE ue.timecreated END) AS since
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
              WHERE e.courseid = :courseid AND ue.status = :active AND e.status = :enabled
           GROUP BY ue.userid",
            ['courseid' => $course->id, 'active' => ENROL_USER_ACTIVE, 'enabled' => ENROL_INSTANCE_ENABLED]
        );
        $before = self::inactive_before();

        $rows = [];
        foreach ($users as $userid => $user) {
            $access = (int) ($lastaccess[$userid] ?? 0);
            // A participant who never opened the course is inactive once the enrolment is older than the limit.
            $reference = $access ?: (int) ($enrolled[$userid] ?? 0);
            $inactive = $reference < $before;
            if ($inactiveonly && !$inactive) {
                continue;
            }
            $done = min($total, (int) ($completed[$userid] ?? 0));
            $rows[$userid] = (object) [
                'userid' => (int) $userid,
                'fullname' => fullname($user, $viewfullnames),
                'completed' => $done,
                'total' => $total,
                'percent' => $total > 0 ? (int) floor($done * 100 / $total) : null,
                'opensubmissions' => (int) ($open[$userid] ?? 0),
                'lastaccess' => $access,
                'inactive' => $inactive,
            ];
        }
        return $rows;
    }

    /**
     * Number of activities with completion tracking and, per participant, the number of completed ones. As in the
     * progress of the core, "complete" and "complete with pass" count.
     *
     * @param \stdClass $course Course.
     * @return array Total and a list user id to number of completed activities.
     */
    private static function completed(\stdClass $course): array {
        global $DB;
        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return [0, []];
        }
        $cmids = array_keys($completion->get_activities());
        if (!$cmids) {
            return [0, []];
        }
        [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED, 'cm');
        $completed = $DB->get_records_sql_menu(
            "SELECT cmc.userid, COUNT(cmc.id) AS done
               FROM {course_modules_completion} cmc
              WHERE cmc.coursemoduleid $insql AND cmc.completionstate IN (:complete, :pass)
           GROUP BY cmc.userid",
            $params + ['complete' => COMPLETION_COMPLETE, 'pass' => COMPLETION_COMPLETE_PASS]
        );
        return [count($cmids), $completed];
    }

    /**
     * Number of open submissions per participant: visible assignments that expect a submission, whose submission
     * period has started, that the participant can access and that the participant (or the team) has not submitted.
     *
     * @param \stdClass $course Course.
     * @param \stdClass[] $users Participants indexed by user id.
     * @return int[] User id to number of open submissions.
     */
    private static function open_submissions(\stdClass $course, array $users): array {
        global $DB;
        $open = array_fill_keys(array_keys($users), 0);
        $cms = get_fast_modinfo($course)->get_instances_of('assign');
        if (!$cms) {
            return $open;
        }
        $assigns = $DB->get_records(
            'assign',
            ['course' => $course->id],
            '',
            'id, nosubmissions, teamsubmission, teamsubmissiongroupingid, allowsubmissionsfromdate'
        );
        $now = compat::now();
        $relevant = [];
        foreach ($cms as $instanceid => $cm) {
            $assign = $assigns[$instanceid] ?? null;
            if (
                !$assign || !$cm->visible || $cm->deletioninprogress || $assign->nosubmissions
                || $assign->allowsubmissionsfromdate > $now
            ) {
                continue;
            }
            $relevant[$instanceid] = $cm;
        }
        if (!$relevant) {
            return $open;
        }

        [$insql, $params] = $DB->get_in_or_equal(array_keys($relevant), SQL_PARAMS_NAMED, 'assign');
        $byuser = [];
        $bygroup = [];
        $submissions = $DB->get_recordset_select(
            'assign_submission',
            "assignment $insql AND latest = 1 AND status = :status",
            $params + ['status' => 'submitted'],
            '',
            'id, assignment, userid, groupid'
        );
        foreach ($submissions as $submission) {
            if ($submission->userid) {
                $byuser[$submission->assignment][$submission->userid] = true;
            } else {
                $bygroup[$submission->assignment][$submission->groupid] = true;
            }
        }
        $submissions->close();

        $teams = [];
        foreach ($relevant as $instanceid => $cm) {
            $assign = $assigns[$instanceid];
            // The core removes participants who cannot access the activity because of groups, groupings or profile fields.
            $candidates = (new \core_availability\info_module($cm))->filter_user_list($users);
            if ($assign->teamsubmission) {
                $groupingid = (int) $assign->teamsubmissiongroupingid;
                $teams[$groupingid] ??= self::teams($course, $groupingid);
            }
            foreach (array_keys($candidates) as $userid) {
                if ($assign->teamsubmission) {
                    $submitted = isset($bygroup[$instanceid][$teams[$groupingid][$userid] ?? 0]);
                } else {
                    $submitted = isset($byuser[$instanceid][$userid]);
                }
                if (!$submitted) {
                    $open[$userid]++;
                }
            }
        }
        return $open;
    }

    /**
     * Team of every participant for assignments with team submission, as mod_assign decides it: the one group of the
     * participant in the grouping; participants in no group or in several groups belong to the default team 0.
     *
     * @param \stdClass $course Course.
     * @param int $groupingid Grouping of the assignment, 0 for all groups.
     * @return int[] User id to group id, only for participants with exactly one group.
     */
    private static function teams(\stdClass $course, int $groupingid): array {
        $count = [];
        $team = [];
        foreach (groups_get_all_groups($course->id, 0, $groupingid, 'g.id', true, true) as $group) {
            foreach ($group->members as $userid) {
                $count[$userid] = ($count[$userid] ?? 0) + 1;
                $team[$userid] = (int) $group->id;
            }
        }
        foreach ($count as $userid => $number) {
            if ($number !== 1) {
                unset($team[$userid]);
            }
        }
        return $team;
    }
}
