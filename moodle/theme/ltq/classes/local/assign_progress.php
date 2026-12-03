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

namespace theme_ltq\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * Grading progress of an assignment for people who grade (US-E06-009 AK1, package 2a).
 *
 * "x of y graded, z late, n without submission" with links to the grading table filtered by the filters of the core
 * (status=requiregrading, graded, notsubmitted). The counts follow the filters of the core grading table
 * (mod/assign/gradingtable.php) for the active participants of the current group: a submission needs grading when it
 * is submitted and has no grade or was changed after grading; graded are all people whose grade is newer than their
 * latest submission (also a graded draft or a grade without submission, like the filter of the core); without
 * submission are all participants without a submitted submission. A submission is late when it was submitted after
 * the due date that applies to the person: user and group overrides with the rules of the core API of mod_assign
 * (assign::override_exists()) and extensions (assign_user_flags.extensionduedate). The core has no filter
 * for late submissions, so the late count has no link (deviation in the register).
 *
 * Team submissions are left out: the progress of groups is shown by the summary of the core below.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assign_progress {
    /**
     * Whether the current page is the main page of an assignment (view.php without an action).
     *
     * @param \moodle_page $page Page.
     * @return bool
     */
    public static function is_assign_view(\moodle_page $page): bool {
        if ($page->pagetype !== 'mod-assign-view' || !$page->cm || $page->cm->modname !== 'assign') {
            return false;
        }
        $action = optional_param('action', '', PARAM_ALPHA);
        return $action === '' || $action === 'view';
    }

    /**
     * Assignment of the page.
     *
     * @param \moodle_page $page Page.
     * @return \assign
     */
    public static function assign_for_page(\moodle_page $page): \assign {
        $context = \context_module::instance($page->cm->id);
        return new \assign($context, $page->cm, $page->course);
    }

    /**
     * Counts of the grading progress.
     *
     * Each count follows the condition of the filter of the core grading table that its link opens, so the number at
     * a link and the rows of the filtered table agree: needgrading is ASSIGN_FILTER_REQUIRE_GRADING, graded is
     * ASSIGN_FILTER_GRADED (a grade newer than the latest submission, whatever its status, so a graded draft and a
     * grade without submission count), nosubmission is ASSIGN_FILTER_NOT_SUBMITTED. Like the filters of the core,
     * graded and nosubmission can overlap. The number of queries does not grow with the number of participants.
     *
     * @param \assign $assign Assignment.
     * @param int $groupid Group of the participants, 0 for all.
     * @return array Counts total, submitted, needgrading, graded, late and nosubmission.
     */
    public static function counts(\assign $assign, int $groupid = 0): array {
        global $DB;
        $userids = array_map('intval', array_keys($assign->list_participants($groupid, true)));
        $counts = [
            'total' => count($userids), 'submitted' => 0, 'needgrading' => 0, 'graded' => 0, 'late' => 0,
            'nosubmission' => 0,
        ];
        if (!$userids) {
            return $counts;
        }
        $instance = $assign->get_default_instance();
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'ltqu');
        $params += ['assignid' => $instance->id, 'assignid2' => $instance->id, 'assignid3' => $instance->id];
        $sql = "SELECT u.id AS userid, s.status, s.timemodified, g.grade, g.timemodified AS gradetime, uf.extensionduedate
                  FROM {user} u
             LEFT JOIN {assign_submission} s ON s.userid = u.id AND s.assignment = :assignid AND s.latest = 1
             LEFT JOIN {assign_grades} g
                       ON g.assignment = :assignid2 AND g.userid = u.id
                      AND (g.attemptnumber = s.attemptnumber OR s.attemptnumber IS NULL)
             LEFT JOIN {assign_user_flags} uf ON uf.assignment = :assignid3 AND uf.userid = u.id
                 WHERE u.id {$insql}";
        $scale = (int) $instance->grade < 0;
        $dues = self::due_dates($assign, $userids);
        $seen = [];
        $rows = $DB->get_recordset_sql($sql, $params);
        foreach ($rows as $row) {
            $userid = (int) $row->userid;
            if (isset($seen[$userid])) {
                continue;
            }
            $seen[$userid] = true;
            $modified = $row->timemodified === null ? null : (int) $row->timemodified;
            $gradetime = $row->gradetime === null ? null : (int) $row->gradetime;
            $submitted = $modified !== null && $row->status === ASSIGN_SUBMISSION_STATUS_SUBMITTED;
            if (!$submitted) {
                $counts['nosubmission']++;
            }
            if ($modified !== null && $gradetime !== null && $modified < $gradetime && $row->grade !== null) {
                $counts['graded']++;
            }
            if (!$submitted) {
                continue;
            }
            $counts['submitted']++;
            if (
                $gradetime === null || $row->grade === null || $modified >= $gradetime
                || ($scale && (float) $row->grade == ASSIGN_GRADE_NOT_SET)
            ) {
                $counts['needgrading']++;
            }
            $due = $dues[$userid] ?? 0;
            $extension = (int) ($row->extensionduedate ?? 0);
            if ($due > 0 && $extension > $due) {
                $due = $extension;
            }
            if ($due > 0 && $modified > $due) {
                $counts['late']++;
            }
        }
        $rows->close();
        return $counts;
    }

    /**
     * Due dates of the participants before extensions, with a fixed number of queries.
     *
     * Follows assign::override_exists() and assign::update_effective_access() of the core: the override of the
     * person comes first, otherwise the group override with the lowest sort order; a due date that the override
     * leaves empty keeps the date of the assignment. In courses with relative dates the date of the assignment is
     * moved by the start of the person (course_get_course_dates_for_user_ids()), an override is used as it is.
     *
     * @param \assign $assign Assignment.
     * @param int[] $userids User ids.
     * @return array Due date per user id, 0 without due date.
     */
    public static function due_dates(\assign $assign, array $userids): array {
        global $DB;
        $instance = $assign->get_default_instance();
        $base = (int) $instance->duedate;
        $dues = array_fill_keys($userids, $base);
        if (!$userids) {
            return $dues;
        }
        if ($base > 0 && !empty($assign->get_course()->relativedatesmode)) {
            foreach (course_get_course_dates_for_user_ids($assign->get_course(), $userids) as $userid => $dates) {
                if (!empty($dates['start'])) {
                    $dues[$userid] = $base + (int) $dates['startoffset'];
                }
            }
        }
        if (!$DB->record_exists('assign_overrides', ['assignid' => $instance->id])) {
            return $dues;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'ltqo');
        $params['assignid'] = $instance->id;
        $useroverrides = $DB->get_records_select_menu(
            'assign_overrides',
            "assignid = :assignid AND userid {$insql}",
            $params,
            '',
            'userid, duedate'
        );
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'ltqg');
        $params['assignid'] = $instance->id;
        $groupoverrides = $DB->get_recordset_sql(
            "SELECT o.id, gm.userid, o.duedate, o.sortorder
               FROM {assign_overrides} o
               JOIN {groups_members} gm ON gm.groupid = o.groupid
              WHERE o.assignid = :assignid AND o.groupid IS NOT NULL AND gm.userid {$insql}
           ORDER BY o.sortorder ASC, o.id ASC",
            $params
        );
        $override = [];
        foreach ($groupoverrides as $row) {
            if (!array_key_exists((int) $row->userid, $override)) {
                $override[(int) $row->userid] = $row->duedate;
            }
        }
        $groupoverrides->close();
        foreach ($useroverrides as $userid => $duedate) {
            $override[(int) $userid] = $duedate;
        }
        foreach ($override as $userid => $duedate) {
            if ($duedate !== null && array_key_exists($userid, $dues)) {
                $dues[$userid] = (int) $duedate;
            }
        }
        return $dues;
    }

    /**
     * Context of the template theme_ltq/assign_grading_progress, or null when nothing is shown.
     *
     * @param \moodle_page $page Page.
     * @return array|null
     */
    public static function export(\moodle_page $page): ?array {
        if (!self::is_assign_view($page)) {
            return null;
        }
        $assign = self::assign_for_page($page);
        if (!$assign->can_grade() || $assign->get_instance()->teamsubmission || !$assign->is_any_submission_plugin_enabled()) {
            return null;
        }
        $groupid = (int) groups_get_activity_group($page->cm, true);
        $counts = self::counts($assign, $groupid);
        if ($counts['total'] === 0) {
            return null;
        }
        $name = format_string($assign->get_instance()->name, true, ['context' => $assign->get_context()]);
        $cmid = (int) $page->cm->id;
        return [
            'uniqid' => \html_writer::random_id('ltq-grading-progress-'),
            'heading' => get_string('gradingprogress', 'theme_ltq'),
            'name' => $name,
            'summary' => get_string('gradingprogress:summary', 'theme_ltq', (object) $counts),
            'percent' => (int) floor($counts['graded'] * 100 / $counts['total']),
            'graded' => $counts['graded'],
            'total' => $counts['total'],
            'late' => $counts['late'],
            'latetext' => get_string('gradingprogress:late', 'theme_ltq', $counts['late']),
            'links' => [
                self::filter_link($cmid, 'requiregrading', 'needgrading', $counts['needgrading']),
                self::filter_link($cmid, 'graded', 'graded', $counts['graded']),
                self::filter_link($cmid, 'notsubmitted', 'nosubmission', $counts['nosubmission']),
            ],
        ];
    }

    /**
     * Link to the grading table with a filter of the core.
     *
     * @param int $cmid Course module id.
     * @param string $status Filter of the core (status parameter of view.php).
     * @param string $key Key of the count and of the string gradingprogress:<key>.
     * @param int $count Count.
     * @return array Link with url, label, count and status.
     */
    private static function filter_link(int $cmid, string $status, string $key, int $count): array {
        $url = new \moodle_url('/mod/assign/view.php', ['id' => $cmid, 'action' => 'grading', 'status' => $status]);
        return [
            'url' => $url->out(false),
            'label' => get_string('gradingprogress:' . $key, 'theme_ltq', $count),
            'count' => $count,
            'status' => $status,
        ];
    }
}
