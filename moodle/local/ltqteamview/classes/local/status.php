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

namespace local_ltqteamview\local;

use local_ltqteamview\api\relations;

/**
 * Completion state and deadline of the duty trainings of team members (US-E10-003 AK1 and AK3).
 *
 * A training is a duty training when it is a current mandatory training of local_ltqcompliance (through its public
 * interface, weak dependency) or when the person is enrolled by the education management: an active enrolment through
 * a method of the setting dutyenrolmethods (default manual and cohort; self enrolment, guest access and fee are never
 * duty). Mandatory trainings come from api::get_team_assignments() of local_ltqcompliance 0.1.1 with state and
 * deadline; with several rules in one course the most urgent one is shown. Only courses with completion tracking
 * count, only enrolments that have started, and only persons whose completion the course tracks: a role with
 * moodle/course:isincompletionreports in the course context, as the core does (completion_info::is_tracked_user(),
 * public/lib/completionlib.php); a person enrolled as teacher is not shown (QA-TV0.1.0-005). A course that is both
 * appears once, as mandatory training. Nothing else is read: no grades, attempts, access times or last logins.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class status {
    /** @var string Open. */
    public const ASSIGNED = 'assigned';

    /** @var string Started, not completed. */
    public const INPROGRESS = 'inprogress';

    /** @var string Completed. */
    public const COMPLETED = 'completed';

    /** @var string Deadline passed without completion. */
    public const OVERDUE = 'overdue';

    /** @var string[] States in the order of display: overdue first. */
    public const STATUSES = [self::OVERDUE, self::ASSIGNED, self::INPROGRESS, self::COMPLETED];

    /** @var string Origin mandatory training of local_ltqcompliance. */
    public const ORIGIN_COMPLIANCE = 'compliance';

    /** @var string Origin enrolment by the education management. */
    public const ORIGIN_ENROLMENT = 'enrolment';

    /** @var string[] Default enrolment methods of duty trainings. */
    public const DEFAULT_METHODS = ['manual', 'cohort'];

    /** @var string[] Enrolment methods that are never a duty: the person or anybody chooses them. */
    public const NEVER_METHODS = ['self', 'guest', 'fee'];

    /**
     * Enrolment methods of duty trainings (setting dutyenrolmethods).
     *
     * @return string[]
     */
    public static function duty_methods(): array {
        $value = get_config('local_ltqteamview', 'dutyenrolmethods');
        $methods = $value === false ? self::DEFAULT_METHODS : array_filter(array_map('trim', explode(',', (string) $value)));
        return array_values(array_diff($methods, self::NEVER_METHODS));
    }

    /**
     * Roles whose holders the completion of a course tracks: roles with moodle/course:isincompletionreports (in the
     * core only the archetype student). Overrides in single courses are not considered.
     *
     * @return int[]
     */
    public static function tracked_roles(): array {
        $roles = get_roles_with_capability('moodle/course:isincompletionreports', CAP_ALLOW, \context_system::instance());
        return array_map('intval', array_keys($roles));
    }

    /**
     * Name of a state for display, the same wording as local_ltqcompliance.
     *
     * @param string $status State.
     * @return string
     */
    public static function label(string $status): string {
        return get_string('status:' . $status, 'local_ltqteamview');
    }

    /**
     * Icon of a state, shown together with the text (the same icons as local_ltqcompliance).
     *
     * @param string $status State.
     * @return string
     */
    public static function icon(string $status): string {
        return match ($status) {
            self::COMPLETED => 'i/checked',
            self::OVERDUE => 'i/warning',
            self::INPROGRESS => 'i/duration',
            default => 'i/calendar',
        };
    }

    /**
     * Whether a state with deadline is more urgent than another: overdue before open, in progress and completed, then
     * the earlier deadline (0 means none and comes last).
     *
     * @param string $status State.
     * @param int $timedue Deadline.
     * @param string $otherstatus Other state.
     * @param int $othertimedue Other deadline.
     * @return bool
     */
    private static function more_urgent(string $status, int $timedue, string $otherstatus, int $othertimedue): bool {
        $rank = array_search($status, self::STATUSES, true);
        $otherrank = array_search($otherstatus, self::STATUSES, true);
        if ($rank !== $otherrank) {
            return $rank < $otherrank;
        }
        $due = $timedue > 0 ? $timedue : PHP_INT_MAX;
        $otherdue = $othertimedue > 0 ? $othertimedue : PHP_INT_MAX;
        return $due < $otherdue;
    }

    /**
     * Duty trainings of persons with origin, state and deadline.
     *
     * @param int[] $userids Persons.
     * @param int $now Current time.
     * @return array Person to list of trainings with courseid, coursename, origin, status, timedue.
     */
    public static function courses(array $userids, int $now): array {
        global $DB;
        $result = [];
        if (!$userids) {
            return $result;
        }
        $items = [];
        foreach (compat::compliance_assignments($userids, $now) as $row) {
            if (!in_array($row['status'], self::STATUSES, true) || $row['courseid'] <= 0) {
                continue;
            }
            $status = $row['status'];
            if (in_array($status, [self::ASSIGNED, self::INPROGRESS], true) && $row['timedue'] > 0 && $row['timedue'] < $now) {
                $status = self::OVERDUE;
            }
            $current = $items[$row['userid']][$row['courseid']] ?? null;
            if ($current !== null && !self::more_urgent($status, $row['timedue'], $current['status'], $current['timedue'])) {
                // Several rules in one course: the most urgent one is shown.
                continue;
            }
            $items[$row['userid']][$row['courseid']] = [
                'courseid' => $row['courseid'],
                'origin' => self::ORIGIN_COMPLIANCE,
                'status' => $status,
                'timedue' => $row['timedue'],
            ];
        }
        $methods = self::duty_methods();
        $roles = self::tracked_roles();
        if ($methods && $roles) {
            [$userin, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
            [$methodin, $methodparams] = $DB->get_in_or_equal($methods, SQL_PARAMS_NAMED, 'm');
            [$rolein, $roleparams] = $DB->get_in_or_equal($roles, SQL_PARAMS_NAMED, 'r');
            $params += $methodparams + $roleparams + ['now' => $now, 'started' => $now, 'active' => ENROL_USER_ACTIVE,
                'enabled' => ENROL_INSTANCE_ENABLED, 'siteid' => SITEID, 'courselevel' => CONTEXT_COURSE];
            $records = $DB->get_recordset_sql(
                "SELECT ue.id, ue.userid, e.courseid, cc.timecompleted, cc.timestarted,
                        CASE WHEN EXISTS (
                            SELECT 1
                              FROM {course_modules_completion} cmc
                              JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                             WHERE cm.course = e.courseid AND cmc.userid = ue.userid AND cmc.completionstate > 0
                        ) THEN 1 ELSE 0 END AS activitydone
                   FROM {user_enrolments} ue
                   JOIN {enrol} e ON e.id = ue.enrolid
                   JOIN {course} c ON c.id = e.courseid
              LEFT JOIN {course_completions} cc ON cc.userid = ue.userid AND cc.course = e.courseid
                  WHERE ue.userid {$userin} AND e.enrol {$methodin} AND ue.status = :active AND e.status = :enabled
                        AND c.enablecompletion = 1 AND c.id <> :siteid AND (ue.timeend = 0 OR ue.timeend > :now)
                        AND ue.timestart <= :started
                        AND EXISTS (
                            SELECT 1
                              FROM {role_assignments} ra
                              JOIN {context} rctx ON rctx.id = ra.contextid
                             WHERE rctx.contextlevel = :courselevel AND rctx.instanceid = e.courseid
                                   AND ra.userid = ue.userid AND ra.roleid {$rolein}
                        )",
                $params
            );
            foreach ($records as $record) {
                $userid = (int) $record->userid;
                $courseid = (int) $record->courseid;
                if (isset($items[$userid][$courseid])) {
                    continue;
                }
                if ((int) $record->timecompleted > 0) {
                    $status = self::COMPLETED;
                } else if ((int) $record->activitydone > 0 || (int) $record->timestarted > 0) {
                    $status = self::INPROGRESS;
                } else {
                    $status = self::ASSIGNED;
                }
                $items[$userid][$courseid] = [
                    'courseid' => $courseid,
                    'origin' => self::ORIGIN_ENROLMENT,
                    'status' => $status,
                    'timedue' => 0,
                ];
            }
            $records->close();
        }
        $courseids = [];
        foreach ($items as $courses) {
            $courseids += array_fill_keys(array_keys($courses), true);
        }
        if (!$courseids) {
            return $result;
        }
        [$in, $params] = $DB->get_in_or_equal(array_keys($courseids), SQL_PARAMS_NAMED);
        $courses = $DB->get_records_select('course', "id {$in} AND enablecompletion = 1", $params, '', 'id, fullname');
        foreach ($items as $userid => $list) {
            foreach ($list as $courseid => $item) {
                if (!isset($courses[$courseid])) {
                    continue;
                }
                $item['coursename'] = format_string(
                    $courses[$courseid]->fullname,
                    true,
                    ['context' => \context_course::instance($courseid)]
                );
                $result[$userid][] = $item;
            }
        }
        return $result;
    }

    /**
     * Team of a line manager with the duty trainings of its members, limited to the visible fields of the approval.
     *
     * @param int $managerid Line manager.
     * @param int $now Current time.
     * @param int $onlyuserid Only this member, 0 for all.
     * @return array Keys members (userid, fullname, courses), size, fields, summary (state to count, null below the
     *     minimum group size), mingroupsize.
     */
    public static function team(int $managerid, int $now, int $onlyuserid = 0): array {
        global $DB;
        $fields = compat::visible_fields();
        $showstate = in_array(compat::FIELD_STATE, $fields, true);
        $showdue = in_array(compat::FIELD_DUE, $fields, true);
        $memberids = relations::visible_members_of($managerid);
        $users = [];
        if ($memberids) {
            [$in, $params] = $DB->get_in_or_equal($memberids, SQL_PARAMS_NAMED);
            $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
            $users = $DB->get_records_sql("SELECT u.id, {$namefields} FROM {user} u WHERE u.id {$in}", $params);
            $names = array_map(fn($user) => fullname($user), $users);
            \core_collator::asort($names);
            $users = array_replace($names, $users);
        }
        $size = count($users);
        if ($onlyuserid > 0) {
            $users = array_intersect_key($users, [$onlyuserid => true]);
        }
        $courses = $showstate ? self::courses(array_keys($users), $now) : [];
        $members = [];
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($users as $user) {
            $list = [];
            foreach ($courses[(int) $user->id] ?? [] as $item) {
                $counts[$item['status']]++;
                $list[] = [
                    'courseid' => $item['courseid'],
                    'coursename' => $item['coursename'],
                    'origin' => $item['origin'],
                    'status' => $item['status'],
                    'timedue' => $showdue ? $item['timedue'] : 0,
                ];
            }
            \core_collator::asort_array_of_arrays_by_key($list, 'coursename');
            // Sorting is stable since PHP 8.0: the order of the names stays within a state.
            usort($list, fn($a, $b) => array_search($a['status'], self::STATUSES, true)
                <=> array_search($b['status'], self::STATUSES, true));
            $members[] = ['userid' => (int) $user->id, 'fullname' => fullname($user), 'courses' => $list];
        }
        $min = compat::min_group_size();
        return [
            'members' => $members,
            'size' => $size,
            'fields' => $fields,
            'summary' => $showstate && $size >= $min && $onlyuserid === 0 ? $counts : null,
            'mingroupsize' => $min,
        ];
    }

    /**
     * Context of the template local_ltqteamview/team: one row per member and training, overdue first.
     *
     * @param array $team Result of team().
     * @param string $filter State to show, empty for all.
     * @param \moodle_url $url Address of the page.
     * @return array
     */
    public static function export_for_template(array $team, string $filter, \moodle_url $url): array {
        $showstate = in_array(compat::FIELD_STATE, $team['fields'], true);
        $showdue = in_array(compat::FIELD_DUE, $team['fields'], true);
        $filter = in_array($filter, self::STATUSES, true) ? $filter : '';
        $rows = [];
        $empty = [];
        foreach ($team['members'] as $member) {
            if (!$showstate) {
                $empty[] = ['name' => $member['fullname'], 'hascourse' => false];
                continue;
            }
            if (!$member['courses']) {
                if ($filter === '') {
                    $empty[] = ['name' => $member['fullname'], 'hascourse' => false];
                }
                continue;
            }
            foreach ($member['courses'] as $course) {
                if ($filter !== '' && $course['status'] !== $filter) {
                    continue;
                }
                $rows[] = [
                    'rank' => array_search($course['status'], self::STATUSES, true),
                    'name' => $member['fullname'],
                    'hascourse' => true,
                    'course' => $course['coursename'],
                    'origin' => get_string('origin:' . $course['origin'], 'local_ltqteamview'),
                    'status' => $course['status'],
                    'statuslabel' => self::label($course['status']),
                    'icon' => self::icon($course['status']),
                    'due' => $course['timedue'] > 0
                        ? userdate($course['timedue'], get_string('strftimedate', 'langconfig'))
                        : get_string('nodue', 'local_ltqteamview'),
                    'isoverdue' => $course['status'] === self::OVERDUE,
                ];
            }
        }
        // Sorting is stable since PHP 8.0: by course, then name (language-aware, QA-TV0.1.0-018), then state.
        \core_collator::asort_array_of_arrays_by_key($rows, 'course');
        \core_collator::asort_array_of_arrays_by_key($rows, 'name');
        usort($rows, fn($a, $b) => $a['rank'] <=> $b['rank']);
        $summary = [];
        if ($team['summary'] !== null) {
            foreach (self::STATUSES as $status) {
                $summary[] = ['label' => self::label($status), 'count' => $team['summary'][$status], 'status' => $status];
            }
        }
        $options = [['value' => '', 'label' => get_string('filter:all', 'local_ltqteamview'), 'selected' => $filter === '']];
        foreach (self::STATUSES as $status) {
            $options[] = ['value' => $status, 'label' => self::label($status), 'selected' => $filter === $status];
        }
        return [
            'size' => $team['size'],
            'showstate' => $showstate,
            'showdue' => $showdue,
            'nofields' => !$showstate,
            'rows' => array_merge($rows, $empty),
            'hasrows' => (bool) ($rows || $empty),
            'hassummary' => $summary !== [],
            'summary' => $summary,
            'summarysuppressed' => $showstate && $team['size'] < $team['mingroupsize'],
            'mingroupsize' => $team['mingroupsize'],
            'actionurl' => $url->out_omit_querystring(),
            'filteroptions' => $options,
        ];
    }
}
