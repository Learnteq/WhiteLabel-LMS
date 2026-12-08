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

namespace block_ltqgrading\local\source;

/**
 * Open grading of assignments (mod_assign).
 *
 * A submission is open as in the core (assign::count_submissions_need_grading_with_groups()): the latest attempt has
 * the status submitted, and the grade of that attempt is missing, older than the submission, or not set in an
 * assignment graded with a scale (an assignment graded with points and only feedback given counts as graded, as in the
 * core). This also covers further attempts (reopened submissions). In team submissions the submission of the group
 * counts once; it is open as long as no member of the group has a current grade for the attempt and at least one
 * member is an active participant who does not grade.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign extends source {
    /** @var string Status of a submitted submission (ASSIGN_SUBMISSION_STATUS_SUBMITTED). */
    private const STATUS_SUBMITTED = 'submitted';

    /** @var int Grade that is not set (ASSIGN_GRADE_NOT_SET). */
    private const GRADE_NOT_SET = -1;

    /**
     * Name of the activity module.
     *
     * @return string
     */
    public function get_modname(): string {
        return 'assign';
    }

    /**
     * Capability that allows grading.
     *
     * @return string
     */
    public function get_capability(): string {
        return 'mod/assign:grade';
    }

    /**
     * Unit of the count.
     *
     * @return string
     */
    public function get_unit(): string {
        return self::UNIT_SUBMISSIONS;
    }

    /**
     * Open submissions of assignments, in one query.
     *
     * @param int[] $cmids Course modules the grader may grade and see.
     * @param int[] $restrictedcmids Course modules among them in which the grader sees only own groups.
     * @param int $userid Grader.
     * @return array Course module id to name, count, oldest and timedue.
     */
    public function count_open(array $cmids, array $restrictedcmids, int $userid): array {
        global $DB;
        if (!$cmids) {
            return [];
        }
        [$where, $params] = $this->open_sql($cmids, $restrictedcmids, $userid);
        $sql = "SELECT cm.id AS cmid, a.name, COUNT(1) AS opencount, MIN(s.timemodified) AS oldest, MAX(a.duedate) AS timedue
                  FROM {course_modules} cm
                  JOIN {assign} a ON a.id = cm.instance
                  JOIN {assign_submission} s ON s.assignment = a.id
             LEFT JOIN {assign_grades} g ON g.assignment = s.assignment AND g.userid = s.userid
                       AND g.attemptnumber = s.attemptnumber
                 WHERE {$where}
              GROUP BY cm.id, a.name";
        $result = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $result[(int) $row->cmid] = [
                'name' => (string) $row->name,
                'count' => (int) $row->opencount,
                'oldest' => (int) $row->oldest,
                'timedue' => (int) $row->timedue,
            ];
        }
        return $result;
    }

    /**
     * Grading view of the first open submission: the grader of the assignment with the person, a member of the team or
     * the participant number under anonymous submissions; the list of submissions if nothing is open.
     *
     * @param \cm_info $cm Course module.
     * @param bool $restricted Whether the grader sees only own groups.
     * @param int $userid Grader.
     * @return \moodle_url
     */
    public function get_grading_url(\cm_info $cm, bool $restricted, int $userid): \moodle_url {
        global $CFG, $DB;
        [$where, $params] = $this->open_sql([$cm->id], $restricted ? [$cm->id] : [], $userid);
        $sql = "SELECT s.id, s.userid, s.groupid, a.blindmarking, a.revealidentities, a.course
                  FROM {course_modules} cm
                  JOIN {assign} a ON a.id = cm.instance
                  JOIN {assign_submission} s ON s.assignment = a.id
             LEFT JOIN {assign_grades} g ON g.assignment = s.assignment AND g.userid = s.userid
                       AND g.attemptnumber = s.attemptnumber
                 WHERE {$where}
              ORDER BY s.timemodified ASC, s.id ASC";
        $first = $DB->get_records_sql($sql, $params, 0, 1);
        if (!$first) {
            return new \moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grading']);
        }
        $first = reset($first);
        $participant = (int) $first->userid;
        if ($participant === 0 && (int) $first->groupid > 0) {
            [$enrolled, $eparams] = $this->enrolled_sql('gm.userid', ':courseid');
            $participant = (int) $DB->get_field_sql(
                "SELECT MIN(gm.userid) FROM {groups_members} gm WHERE gm.groupid = :groupid AND {$enrolled}",
                ['groupid' => $first->groupid, 'courseid' => $first->course] + $eparams
            );
        }
        $params = ['id' => $cm->id, 'action' => 'grader'];
        if ($participant > 0) {
            if ($first->blindmarking && !$first->revealidentities) {
                require_once($CFG->dirroot . '/mod/assign/locallib.php');
                $params['blindid'] = \assign::get_uniqueid_for_user_static($cm->instance, $participant);
            } else {
                $params['userid'] = $participant;
            }
        }
        return new \moodle_url('/mod/assign/view.php', $params);
    }

    /**
     * Conditions of an open submission.
     *
     * @param int[] $cmids Course modules.
     * @param int[] $restrictedcmids Restricted course modules.
     * @param int $userid Grader.
     * @return array SQL and parameters.
     */
    private function open_sql(array $cmids, array $restrictedcmids, int $userid): array {
        [$cmsql, $params] = $this->cm_sql($cmids);
        [$enrolled, $eparams] = $this->enrolled_sql('s.userid', 'a.course');
        [$notgrader, $nparams] = $this->not_grader_sql('s.userid', 'a.course');
        [$groups, $gparams] = $this->group_sql('s.userid', 'a.course', $restrictedcmids, $userid);
        [$teamgroups, $tparams] = $this->team_group_sql('s.groupid', 'a.course', $restrictedcmids, $userid);
        [$tenrolled, $teparams] = $this->enrolled_sql('tm.userid', 'a.course');
        [$tnotgrader, $tnparams] = $this->not_grader_sql('tm.userid', 'a.course');
        [$denrolled, $deparams] = $this->enrolled_sql('due.userid', 'a.course');
        [$dnotgrader, $dnparams] = $this->not_grader_sql('due.userid', 'a.course');
        $where = "{$cmsql}
                  AND s.latest = 1
                  AND s.status = :submitted
                  AND s.timemodified IS NOT NULL
                  AND (
                      (a.teamsubmission = 0 AND s.userid > 0
                          AND (g.id IS NULL OR g.grade IS NULL OR (a.grade < 0 AND g.grade = :notset)
                              OR s.timemodified >= g.timemodified)
                          AND {$enrolled} AND {$notgrader} AND {$groups})
                      OR
                      (a.teamsubmission = 1 AND s.userid = 0
                          AND (s.groupid = 0 OR EXISTS (SELECT 1 FROM {groups} sg WHERE sg.id = s.groupid))
                          AND NOT EXISTS (
                              SELECT 1
                                FROM {assign_grades} tg
                               WHERE tg.assignment = s.assignment
                                 AND tg.attemptnumber = s.attemptnumber
                                 AND tg.grade IS NOT NULL
                                 AND tg.grade <> :teamnotset
                                 AND tg.timemodified > s.timemodified
                                 AND ((s.groupid > 0 AND EXISTS (
                                          SELECT 1 FROM {groups_members} tgm
                                           WHERE tgm.groupid = s.groupid AND tgm.userid = tg.userid))
                                      OR (s.groupid = 0 AND NOT EXISTS (
                                          SELECT 1 FROM {groups_members} tgm2
                                            JOIN {groups} tgg ON tgg.id = tgm2.groupid
                                           WHERE tgm2.userid = tg.userid AND tgg.courseid = a.course)))
                          )
                          AND (
                              (s.groupid > 0 AND EXISTS (
                                  SELECT 1 FROM {groups_members} tm
                                   WHERE tm.groupid = s.groupid AND {$tenrolled} AND {$tnotgrader}))
                              OR (s.groupid = 0 AND EXISTS (
                                  SELECT 1
                                    FROM {user_enrolments} due
                                    JOIN {enrol} de ON de.id = due.enrolid AND de.courseid = a.course
                                   WHERE {$denrolled} AND {$dnotgrader}
                                     AND NOT EXISTS (
                                         SELECT 1 FROM {groups_members} dgm
                                           JOIN {groups} dg ON dg.id = dgm.groupid
                                          WHERE dgm.userid = due.userid AND dg.courseid = a.course)))
                          )
                          AND {$teamgroups})
                  )";
        $params += $eparams + $nparams + $gparams + $tparams + $teparams + $tnparams + $deparams + $dnparams + [
            'submitted' => self::STATUS_SUBMITTED,
            'notset' => self::GRADE_NOT_SET,
            'teamnotset' => self::GRADE_NOT_SET,
        ];
        return [$where, $params];
    }
}
