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
 * Open grading of forums with whole forum grading (mod_forum, grade_forum set).
 *
 * A participant is open if the participant has posted in the forum and has no grade yet, the grade is not set, or a
 * post was written after the last grade. Each participant counts once. Ratings of single posts are not grading in
 * this sense and are not counted.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class forum extends source {
    /** @var int Item number of the whole forum grade (mod_forum\grades\gradeitems, item forum). */
    private const ITEM_FORUM = 1;

    /**
     * Name of the activity module.
     *
     * @return string
     */
    public function get_modname(): string {
        return 'forum';
    }

    /**
     * Capability that allows grading.
     *
     * @return string
     */
    public function get_capability(): string {
        return 'mod/forum:grade';
    }

    /**
     * Unit of the count.
     *
     * @return string
     */
    public function get_unit(): string {
        return self::UNIT_PARTICIPANTS;
    }

    /**
     * Participants of graded forums without a current grade, in one query.
     *
     * The posts are first reduced to one row per forum and participant (posts newer than the grade of the participant);
     * the conditions on enrolment, role and groups are then checked once per participant and forum, not per post.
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
        [$insql, $params] = $DB->get_in_or_equal(array_values($cmids), SQL_PARAMS_NAMED, 'ltqgfcm');
        // The derived table is named cm and has the columns id and groupingid, as the group condition expects.
        [$enrolled, $eparams] = $this->enrolled_sql('cm.userid', 'cm.course');
        [$notgrader, $nparams] = $this->not_grader_sql('cm.userid', 'cm.course');
        [$groups, $gparams] = $this->group_sql('cm.userid', 'cm.course', $restrictedcmids, $userid);
        $sql = "SELECT cm.id AS cmid, MAX(cm.name) AS name, COUNT(1) AS opencount, MIN(cm.firstpost) AS oldest,
                       MAX(cm.timedue) AS timedue
                  FROM (
                        SELECT fcm.id, fcm.groupingid, f.course, p.userid, MAX(f.name) AS name,
                               MIN(p.created) AS firstpost, MAX(f.duedate) AS timedue
                          FROM {course_modules} fcm
                          JOIN {forum} f ON f.id = fcm.instance
                          JOIN {forum_discussions} d ON d.forum = f.id
                          JOIN {forum_posts} p ON p.discussion = d.id
                     LEFT JOIN {forum_grades} fg ON fg.forum = f.id AND fg.userid = p.userid AND fg.itemnumber = :item
                         WHERE fcm.id {$insql}
                               AND f.grade_forum <> 0
                               AND p.deleted = 0
                               AND p.userid > 0
                               AND (fg.id IS NULL OR fg.grade IS NULL OR p.created > fg.timemodified)
                      GROUP BY fcm.id, fcm.groupingid, f.course, p.userid
                       ) cm
                 WHERE {$enrolled} AND {$notgrader} AND {$groups}
              GROUP BY cm.id";
        $params += $eparams + $nparams + $gparams + ['item' => self::ITEM_FORUM];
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
     * The forum, where the core offers the grader of the whole forum ("Grade users"); the grader of the core opens
     * only from that page.
     *
     * @param \cm_info $cm Course module.
     * @param bool $restricted Whether the grader sees only own groups.
     * @param int $userid Grader.
     * @return \moodle_url
     */
    public function get_grading_url(\cm_info $cm, bool $restricted, int $userid): \moodle_url {
        return new \moodle_url('/mod/forum/view.php', ['id' => $cm->id]);
    }
}
