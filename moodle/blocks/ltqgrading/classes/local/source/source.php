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
 * Source of open grading for one activity module.
 *
 * A source counts the open grading of many course modules in one query (no query per activity), and finds the first
 * open submission of one course module when a grader opens an entry. The SQL fragments of this class apply the rules
 * that hold for all sources:
 * - only participants with an active enrolment in the course and an account that is neither deleted nor suspended,
 * - no participants who hold a role in the course that may grade the activity (teachers who post or submit),
 * - in course modules with separate groups for graders without moodle/site:accessallgroups only members of the
 *   groups of the grader, within the grouping of the course module.
 *
 * The SQL of a source joins the course module as cm (course_modules) and names the column of the course.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class source {
    /** @var string Unit of the count: submissions. */
    public const UNIT_SUBMISSIONS = 'submissions';

    /** @var string Unit of the count: quiz attempts. */
    public const UNIT_ATTEMPTS = 'attempts';

    /** @var string Unit of the count: participants. */
    public const UNIT_PARTICIPANTS = 'participants';

    /** @var string Component that registered the source. */
    private string $component = '';

    /** @var int Counter for unique names of SQL parameters. */
    private static int $paramcounter = 0;

    /**
     * Name of the activity module, for example assign.
     *
     * @return string
     */
    abstract public function get_modname(): string;

    /**
     * Capability that allows grading in a course module, for example mod/assign:grade.
     *
     * @return string
     */
    abstract public function get_capability(): string;

    /**
     * Unit of the count, one of the UNIT_ constants.
     *
     * @return string
     */
    abstract public function get_unit(): string;

    /**
     * Open grading of course modules of this module, in one query.
     *
     * @param int[] $cmids Course modules the grader may grade and see.
     * @param int[] $restrictedcmids Course modules among them in which the grader sees only own groups.
     * @param int $userid Grader.
     * @return array Course module id to an array with count (open submissions, attempts or participants), oldest (time
     *         of the oldest open submission), timedue (deadline of the activity, 0 for none) and optionally name (name
     *         of the activity as stored, so that the finder needs no dynamic data of the activity); only course
     *         modules with open grading.
     */
    abstract public function count_open(array $cmids, array $restrictedcmids, int $userid): array;

    /**
     * Link to the grading view of the first open submission of a course module, or to the grading overview if
     * nothing is open.
     *
     * @param \cm_info $cm Course module.
     * @param bool $restricted Whether the grader sees only own groups.
     * @param int $userid Grader.
     * @return \moodle_url
     */
    abstract public function get_grading_url(\cm_info $cm, bool $restricted, int $userid): \moodle_url;

    /**
     * Set the component that registered the source. Called by the hook only.
     *
     * @param string $component Frankenstyle component name.
     * @return void
     */
    public function set_component(string $component): void {
        $this->component = $component;
    }

    /**
     * Component that registered the source.
     *
     * @return string
     */
    public function get_component(): string {
        return $this->component;
    }

    /**
     * Unique prefix for named SQL parameters.
     *
     * @return string
     */
    protected static function param_prefix(): string {
        self::$paramcounter++;
        return 'ltqg' . self::$paramcounter . '_';
    }

    /**
     * Condition for the list of course modules.
     *
     * @param int[] $cmids Course modules.
     * @return array SQL with the column cm.id and parameters.
     */
    protected function cm_sql(array $cmids): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(array_values($cmids), SQL_PARAMS_NAMED, self::param_prefix() . 'cm');
        return ['cm.id ' . $insql, $params];
    }

    /**
     * Condition: the participant has an active enrolment in the course, and the account is neither deleted nor
     * suspended.
     *
     * @param string $userfield SQL of the user id of the participant.
     * @param string $coursefield SQL of the course id.
     * @return array SQL and parameters.
     */
    protected function enrolled_sql(string $userfield, string $coursefield): array {
        $p = self::param_prefix();
        $now = \block_ltqgrading\local\compat::now();
        $sql = "EXISTS (
                    SELECT 1
                      FROM {user_enrolments} {$p}ue
                      JOIN {enrol} {$p}e ON {$p}e.id = {$p}ue.enrolid
                      JOIN {user} {$p}u ON {$p}u.id = {$p}ue.userid
                     WHERE {$p}ue.userid = {$userfield}
                       AND {$p}e.courseid = {$coursefield}
                       AND {$p}ue.status = :{$p}active
                       AND {$p}e.status = :{$p}enabled
                       AND {$p}ue.timestart <= :{$p}now1
                       AND ({$p}ue.timeend = 0 OR {$p}ue.timeend > :{$p}now2)
                       AND {$p}u.deleted = 0
                       AND {$p}u.suspended = 0
                )";
        return [$sql, [
            "{$p}active" => ENROL_USER_ACTIVE,
            "{$p}enabled" => ENROL_INSTANCE_ENABLED,
            "{$p}now1" => $now,
            "{$p}now2" => $now,
        ]];
    }

    /**
     * Condition: the participant holds no role in the course whose definition allows the grading capability, so that
     * posts, submissions and attempts of teachers are not counted.
     *
     * @param string $userfield SQL of the user id of the participant.
     * @param string $coursefield SQL of the course id.
     * @return array SQL and parameters.
     */
    protected function not_grader_sql(string $userfield, string $coursefield): array {
        $p = self::param_prefix();
        $sql = "NOT EXISTS (
                    SELECT 1
                      FROM {role_assignments} {$p}ra
                      JOIN {context} {$p}cx ON {$p}cx.id = {$p}ra.contextid AND {$p}cx.contextlevel = :{$p}level
                      JOIN {role_capabilities} {$p}rc ON {$p}rc.roleid = {$p}ra.roleid
                           AND {$p}rc.contextid = :{$p}system AND {$p}rc.capability = :{$p}capability
                           AND {$p}rc.permission = :{$p}allow
                     WHERE {$p}ra.userid = {$userfield}
                       AND {$p}cx.instanceid = {$coursefield}
                )";
        return [$sql, [
            "{$p}level" => CONTEXT_COURSE,
            "{$p}system" => SYSCONTEXTID,
            "{$p}capability" => $this->get_capability(),
            "{$p}allow" => CAP_ALLOW,
        ]];
    }

    /**
     * Condition for separate groups: in restricted course modules only participants who share a group of the course
     * with the grader, within the grouping of the course module.
     *
     * @param string $userfield SQL of the user id of the participant.
     * @param string $coursefield SQL of the course id.
     * @param int[] $restrictedcmids Restricted course modules.
     * @param int $userid Grader.
     * @return array SQL and parameters.
     */
    protected function group_sql(string $userfield, string $coursefield, array $restrictedcmids, int $userid): array {
        return $this->restriction_sql(true, $userfield, $coursefield, $restrictedcmids, $userid);
    }

    /**
     * Condition for separate groups in team submissions: in restricted course modules only the submissions of groups
     * of the grader, within the grouping of the course module. Submissions of the default team (group 0) are left out.
     *
     * @param string $groupfield SQL of the group id of the submission.
     * @param string $coursefield SQL of the course id.
     * @param int[] $restrictedcmids Restricted course modules.
     * @param int $userid Grader.
     * @return array SQL and parameters.
     */
    protected function team_group_sql(string $groupfield, string $coursefield, array $restrictedcmids, int $userid): array {
        return $this->restriction_sql(false, $groupfield, $coursefield, $restrictedcmids, $userid);
    }

    /**
     * Common part of the group conditions.
     *
     * @param bool $member Whether the field is a participant who must share a group with the grader (true) or the
     *        group of a team submission that the grader must belong to (false).
     * @param string $field SQL of the user id of the participant or of the group id of the submission.
     * @param string $coursefield SQL of the course id.
     * @param int[] $restrictedcmids Restricted course modules.
     * @param int $userid Grader.
     * @return array SQL and parameters.
     */
    private function restriction_sql(
        bool $member,
        string $field,
        string $coursefield,
        array $restrictedcmids,
        int $userid
    ): array {
        global $DB;
        if (!$restrictedcmids) {
            return ['1 = 1', []];
        }
        $p = self::param_prefix();
        [$notin, $params] = $DB->get_in_or_equal(array_values($restrictedcmids), SQL_PARAMS_NAMED, $p . 'r', false);
        if ($member) {
            $join = "JOIN {groups_members} {$p}gm ON {$p}gm.groupid = {$p}tm.groupid";
            $match = "{$p}gm.userid = {$field}";
        } else {
            $join = '';
            $match = "{$p}tm.groupid = {$field}";
        }
        $sql = "(cm.id {$notin} OR EXISTS (
                    SELECT 1
                      FROM {groups_members} {$p}tm
                      {$join}
                      JOIN {groups} {$p}g ON {$p}g.id = {$p}tm.groupid
                     WHERE {$p}tm.userid = :{$p}grader
                       AND {$match}
                       AND {$p}g.courseid = {$coursefield}
                       AND (cm.groupingid = 0 OR EXISTS (
                               SELECT 1
                                 FROM {groupings_groups} {$p}gg
                                WHERE {$p}gg.groupid = {$p}g.id AND {$p}gg.groupingid = cm.groupingid
                           ))
                ))";
        $params["{$p}grader"] = $userid;
        return [$sql, $params];
    }
}
