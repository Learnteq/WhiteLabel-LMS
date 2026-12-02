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

namespace local_ltqfeedback\local;

/**
 * Determines the released grades and feedback of a person across courses (US-E06-007).
 *
 * Sources are the gradebook of the core (grades and feedback of all activities and of manual grade items) and, for
 * assignments, the data of mod_assign (marking workflow, blind marking, feedback comments, grader). The finder reads
 * only; it copies nothing.
 *
 * Rules:
 * - only courses with an active enrolment that the person can see, in which grades are shown to participants
 *   (course setting showgrades), in which the person has moodle/grade:view and in which the feature is on;
 * - only grade items of activities and manual grade items, without course and category totals and outcomes;
 * - no hidden grade items and no hidden grades (also while hidden until a date), whatever the capabilities of the
 *   person; locked grades are shown, as in the user report of the core;
 * - no grades in a hidden grade category or below one (also while hidden until a date), as the user report of the
 *   core hides such a category completely; the core does not pass the hidden state of a category on to the grade
 *   items of activities that control the visibility of their grades themselves (quiz, assignment), nor to items
 *   moved into the category later;
 * - manual grade items only in courses in which the person may see the own user report (gradereport/user:view),
 *   because the gradebook is the only place that shows them; grades of activities stay, the activity shows them;
 * - for activities only those that the person can see and access (cm_info::$uservisible: visibility, access
 *   restrictions, groups);
 * - assignments with marking workflow only when the grade of the person is released; assignments with blind marking
 *   only after the identities were revealed;
 * - only entries with a grade or a feedback text, or with feedback files of an assignment;
 * - newest first: time of the grade or feedback, or the end of a "hidden until" date, whichever is later.
 *
 * The number of queries does not depend on the number of grades: courses with their contexts, grades, grade
 * categories, module contexts, scales, gradebook settings, grade letters and the data of assignments are each read in
 * one query for all courses. The course structure comes from the course cache of the core; when it builds the
 * structure of a course with grades of activities, the core reads the contexts of that course in one query
 * (context_helper::preload_course() in get_fast_modinfo()), which this plugin cannot avoid.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class finder {
    /** @var string Workflow state of a released grade in mod_assign (ASSIGN_MARKING_WORKFLOW_STATE_RELEASED). */
    private const WORKFLOW_RELEASED = 'released';

    /** @var string Capability of the user report of the core, which shows manual grade items. */
    public const CAP_USERREPORT = 'gradereport/user:view';

    /** @var array Feedback plugins of mod_assign that provide files, with component and file area. */
    public const ASSIGN_FILE_AREAS = [
        'file' => ['assignfeedback_file', 'feedback_files'],
        'editpdf' => ['assignfeedback_editpdf', 'download'],
    ];

    /**
     * Visible courses with an active enrolment of a person in which the person may see the own grades and the feature is
     * on. Every course gets the field userreport: whether the person may see the own user report of the core.
     *
     * @param int $userid Person.
     * @return \stdClass[] Indexed by course id.
     */
    public static function get_courses(int $userid): array {
        $courses = enrol_get_all_users_courses($userid, true, 'cacherev, showgrades');
        $userreport = get_capability_info(self::CAP_USERREPORT) !== null;
        $result = [];
        foreach ($courses as $course) {
            // The core reads the course contexts with the courses; without this the context of every course would
            // need a query of its own.
            \context_helper::preload_from_record($course);
            if ((int) $course->id === SITEID || empty($course->showgrades)) {
                continue;
            }
            $context = \context_course::instance($course->id);
            if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context, $userid)) {
                continue;
            }
            if (!has_capability('moodle/grade:view', $context, $userid)) {
                continue;
            }
            if (!compat::feature_enabled(hook_callbacks::FEATURE, $context)) {
                continue;
            }
            $course->userreport = $userreport && has_capability(self::CAP_USERREPORT, $context, $userid);
            $result[(int) $course->id] = $course;
        }
        return $result;
    }

    /**
     * Released grades and feedback of a person, newest first.
     *
     * @param int $userid Person.
     * @return array[] Entries, see build_entry().
     */
    public static function get_entries(int $userid): array {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');

        $courses = self::get_courses($userid);
        if (!$courses) {
            return [];
        }
        $courseids = array_keys($courses);
        $regrade = self::courses_to_regrade($courseids);
        foreach ($regrade as $courseid) {
            // Rare: the gradebook of the course waits for a recalculation. The user report of the core does the same.
            grade_regrade_final_grades_if_required($courses[$courseid]);
        }
        $records = self::load_grades($userid, $courseids);
        if (!$records) {
            return [];
        }
        $categories = self::load_categories($courseids);

        $now = compat::now();
        $candidates = [];
        $cmids = [];
        $assignids = [];
        $modinfos = [];
        foreach ($records as $record) {
            if (self::is_hidden((int) $record->itemhidden, $now) || self::is_hidden((int) $record->gradehidden, $now)) {
                continue;
            }
            $categoryhidden = self::category_hidden($categories, (int) $record->categoryid, $now);
            if ($categoryhidden === null) {
                continue;
            }
            $record->categoryhidden = $categoryhidden;
            $course = $courses[(int) $record->courseid];
            if ($record->itemtype === 'manual' && empty($course->userreport)) {
                continue;
            }
            $cm = null;
            if ($record->itemtype === 'mod') {
                if (!isset($modinfos[$course->id])) {
                    $modinfos[$course->id] = get_fast_modinfo($course, $userid);
                }
                $instances = $modinfos[$course->id]->get_instances_of((string) $record->itemmodule);
                $cm = $instances[(int) $record->iteminstance] ?? null;
                if (!$cm || !empty($cm->deletioninprogress)) {
                    continue;
                }
                $cmids[] = (int) $cm->id;
                if ($record->itemmodule === 'assign' && (int) $record->itemnumber === 0) {
                    $assignids[] = (int) $record->iteminstance;
                }
            }
            $candidates[] = [$record, $cm];
        }
        if (!$candidates) {
            return [];
        }
        if ($cmids) {
            self::preload_contexts($cmids);
        }

        $assigns = $assignids ? self::load_assigns($userid, $assignids) : [];
        $display = new grade_display($candidates, $courses);
        $entries = [];
        foreach ($candidates as [$record, $cm]) {
            if ($cm && !$cm->uservisible) {
                continue;
            }
            $assign = null;
            if ($cm && $record->itemmodule === 'assign' && (int) $record->itemnumber === 0) {
                $assign = $assigns[(int) $record->iteminstance] ?? null;
                if (!$assign || !self::is_assign_released($assign)) {
                    continue;
                }
            }
            $entry = self::build_entry($record, $cm, $courses[(int) $record->courseid], $assign, $display, $now);
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }
        usort($entries, [self::class, 'compare']);
        return $entries;
    }

    /**
     * Whether a hidden value of the gradebook hides: 1 hides, a time hides until it is reached.
     *
     * @param int $hidden Value of the field hidden.
     * @param int $now Current time.
     * @return bool
     */
    public static function is_hidden(int $hidden, int $now): bool {
        return $hidden === 1 || $hidden > $now;
    }

    /**
     * Hidden state of the grade categories that contain a grade item: null when the category or a category above it is
     * hidden (also while hidden until a date), else the latest "hidden until" date that has passed, 0 without one.
     *
     * @param array $categories Categories from load_categories().
     * @param int $categoryid Category of the grade item.
     * @param int $now Current time.
     * @return int|null
     */
    public static function category_hidden(array $categories, int $categoryid, int $now): ?int {
        if (!isset($categories[$categoryid])) {
            return 0;
        }
        $until = 0;
        foreach ($categories[$categoryid]['path'] as $id) {
            $hidden = $categories[$id]['hidden'] ?? 0;
            if (self::is_hidden($hidden, $now)) {
                return null;
            }
            if ($hidden > 1) {
                $until = max($until, $hidden);
            }
        }
        return $until;
    }

    /**
     * Whether the grade of a person in an assignment is released: with marking workflow only in the state released,
     * with blind marking only after the identities were revealed.
     *
     * @param \stdClass $assign Record from load_assigns().
     * @return bool
     */
    public static function is_assign_released(\stdClass $assign): bool {
        if (!empty($assign->markingworkflow) && ($assign->workflowstate ?? '') !== self::WORKFLOW_RELEASED) {
            return false;
        }
        if (!empty($assign->blindmarking) && empty($assign->revealidentities)) {
            return false;
        }
        return true;
    }

    /**
     * Order of the entries: newest first, then course name, name and grade id.
     *
     * @param array $a Entry.
     * @param array $b Entry.
     * @return int
     */
    public static function compare(array $a, array $b): int {
        return [$b['time'], $a['coursename'], $a['name'], $a['id']] <=> [$a['time'], $b['coursename'], $b['name'], $b['id']];
    }

    /**
     * Courses among a list whose gradebook waits for a recalculation (one query).
     *
     * @param int[] $courseids Courses.
     * @return int[]
     */
    private static function courses_to_regrade(array $courseids): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        $ids = $DB->get_fieldset_select('grade_items', 'DISTINCT courseid', "needsupdate = 1 AND courseid {$insql}", $params);
        return array_map('intval', $ids);
    }

    /**
     * Grade categories of courses with the hidden value of their total and the ids on their path (one query).
     *
     * @param int[] $courseids Courses.
     * @return array Indexed by category id, each with path (category ids from the top) and hidden.
     */
    private static function load_categories(array $courseids): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        [$typesql, $typeparams] = $DB->get_in_or_equal(['course', 'category'], SQL_PARAMS_NAMED, 't');
        $sql = "SELECT gc.id, gc.path, gi.hidden
                  FROM {grade_categories} gc
                  JOIN {grade_items} gi ON gi.iteminstance = gc.id AND gi.courseid = gc.courseid AND gi.itemtype {$typesql}
                 WHERE gc.courseid {$insql}";
        $result = [];
        foreach ($DB->get_records_sql($sql, $params + $typeparams) as $record) {
            $path = array_map('intval', array_filter(explode('/', (string) $record->path), 'strlen'));
            $result[(int) $record->id] = [
                'path' => $path ?: [(int) $record->id],
                'hidden' => (int) $record->hidden,
            ];
        }
        return $result;
    }

    /**
     * Grades of a person in grade items of activities and manual grade items of courses (one query).
     *
     * @param int $userid Person.
     * @param int[] $courseids Courses.
     * @return \stdClass[]
     */
    private static function load_grades(int $userid, array $courseids): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        [$typesql, $typeparams] = $DB->get_in_or_equal(['mod', 'manual'], SQL_PARAMS_NAMED, 't');
        $sql = "SELECT gg.id, gg.itemid, gg.finalgrade, gg.feedback, gg.feedbackformat, gg.hidden AS gradehidden,
                       gg.timecreated, gg.timemodified,
                       gi.courseid, gi.categoryid, gi.itemtype, gi.itemmodule, gi.iteminstance, gi.itemnumber,
                       gi.itemname,
                       gi.gradetype, gi.grademax, gi.grademin, gi.scaleid, gi.display, gi.decimals,
                       gi.hidden AS itemhidden
                  FROM {grade_grades} gg
                  JOIN {grade_items} gi ON gi.id = gg.itemid
                 WHERE gg.userid = :userid
                       AND gi.courseid {$insql}
                       AND gi.itemtype {$typesql}
                       AND gi.outcomeid IS NULL
                       AND (gg.finalgrade IS NOT NULL OR gg.feedback IS NOT NULL OR gi.itemmodule = :assign)";
        return $DB->get_records_sql($sql, $params + $typeparams + ['userid' => $userid, 'assign' => 'assign']);
    }

    /**
     * Data of assignments for a person (one query): settings for release and grader, the latest grade of the person
     * with grader, workflow state and feedback comment, and which feedback plugins are enabled.
     *
     * @param int $userid Person.
     * @param int[] $assignids Assignments.
     * @return \stdClass[] Indexed by assignment id, with the fields of the assignment, assigngradeid, workflowstate,
     *         commenttext, commentformat, grader (name or empty) and plugins (enabled feedback plugins).
     */
    private static function load_assigns(int $userid, array $assignids): array {
        global $DB;
        $assignids = array_values(array_unique($assignids));
        [$insql, $params] = $DB->get_in_or_equal($assignids, SQL_PARAMS_NAMED, 'a');
        $names = \core_user\fields::for_name()->get_sql('gu', true, 'gu_', '', false);
        $comments = self::assign_plugin_installed('comments');
        $commentfields = $comments ? 'fc.commenttext, fc.commentformat' : 'NULL AS commenttext, NULL AS commentformat';
        $commentjoin = $comments ? 'LEFT JOIN {assignfeedback_comments} fc ON fc.grade = ag.id' : '';
        $sql = "SELECT a.id, a.markingworkflow, a.blindmarking, a.revealidentities, a.hidegrader,
                       ag.id AS assigngradeid, ag.grader AS graderid, uf.workflowstate, {$commentfields},
                       gu.id AS gu_id, {$names->selects}
                  FROM {assign} a
             LEFT JOIN {assign_grades} ag
                       ON ag.assignment = a.id AND ag.userid = :userid1
                       AND ag.attemptnumber = (SELECT MAX(ag2.attemptnumber)
                                                 FROM {assign_grades} ag2
                                                WHERE ag2.assignment = a.id AND ag2.userid = :userid2)
             LEFT JOIN {assign_user_flags} uf ON uf.assignment = a.id AND uf.userid = :userid3
                       {$commentjoin}
             LEFT JOIN {user} gu ON gu.id = ag.grader AND gu.deleted = 0
                 WHERE a.id {$insql}";
        $records = $DB->get_records_sql(
            $sql,
            $params + $names->params + ['userid1' => $userid, 'userid2' => $userid, 'userid3' => $userid]
        );

        // Feedback plugins enabled per assignment and on the site.
        $plugins = [];
        foreach (array_merge(['comments'], array_keys(self::ASSIGN_FILE_AREAS)) as $plugin) {
            if (self::assign_plugin_installed($plugin) && !get_config('assignfeedback_' . $plugin, 'disabled')) {
                $plugins[] = $plugin;
            }
        }
        $enabled = [];
        if ($plugins) {
            [$pluginsql, $pluginparams] = $DB->get_in_or_equal($plugins, SQL_PARAMS_NAMED, 'p');
            $select = "assignment {$insql} AND subtype = :subtype AND name = :name AND plugin {$pluginsql} AND value = :value";
            $rows = $DB->get_records_select(
                'assign_plugin_config',
                $select,
                $params + $pluginparams + ['subtype' => 'assignfeedback', 'name' => 'enabled', 'value' => '1'],
                '',
                'id, assignment, plugin'
            );
            foreach ($rows as $row) {
                $enabled[(int) $row->assignment][] = $row->plugin;
            }
        }

        $namefields = \core_user\fields::get_name_fields();
        foreach ($records as $id => $record) {
            $record->plugins = $enabled[(int) $id] ?? [];
            $record->grader = '';
            $anonymous = !empty($record->hidegrader) || (!empty($record->blindmarking) && empty($record->revealidentities));
            if (!$anonymous && !empty($record->gu_id)) {
                $grader = new \stdClass();
                $grader->id = (int) $record->gu_id;
                foreach ($namefields as $field) {
                    $grader->$field = $record->{'gu_' . $field} ?? '';
                }
                $record->grader = fullname($grader);
            }
        }
        return $records;
    }

    /**
     * Whether a feedback plugin of mod_assign is installed.
     *
     * @param string $plugin Name of the plugin without prefix.
     * @return bool
     */
    private static function assign_plugin_installed(string $plugin): bool {
        return \core_component::get_component_directory('assignfeedback_' . $plugin) !== null;
    }

    /**
     * Build one entry.
     *
     * @param \stdClass $record Grade from load_grades().
     * @param \cm_info|null $cm Course module, null for manual grade items.
     * @param \stdClass $course Course.
     * @param \stdClass|null $assign Assignment data from load_assigns() for assignments.
     * @param grade_display $display Display of grades.
     * @param int $now Current time.
     * @return array|null Entry, null without grade and feedback.
     */
    private static function build_entry(
        \stdClass $record,
        ?\cm_info $cm,
        \stdClass $course,
        ?\stdClass $assign,
        grade_display $display,
        int $now
    ): ?array {
        $coursecontext = \context_course::instance($course->id);
        $context = $cm ? \context_module::instance($cm->id) : $coursecontext;
        $gradetext = $display->format($record);

        // Feedback text of the gradebook; for assignments the feedback comment if the gradebook has none.
        $feedback = trim((string) $record->feedback) !== '' ? (string) $record->feedback : '';
        $feedbackformat = (int) $record->feedbackformat;
        $feedbackarea = ['grade', 'feedback', (int) $record->id];
        $fileplugins = [];
        $assigngradeid = 0;
        $grader = '';
        if ($assign) {
            $assigngradeid = (int) ($assign->assigngradeid ?? 0);
            $grader = (string) $assign->grader;
            $plugins = $assign->plugins;
            if ($feedback === '' && in_array('comments', $plugins, true) && trim((string) $assign->commenttext) !== '') {
                $feedback = (string) $assign->commenttext;
                $feedbackformat = (int) $assign->commentformat;
                $feedbackarea = ['assignfeedback_comments', 'feedback', $assigngradeid];
            }
            if ($assigngradeid) {
                $fileplugins = array_values(array_intersect(array_keys(self::ASSIGN_FILE_AREAS), $plugins));
            }
        }
        if ($gradetext === '' && $feedback === '' && !$fileplugins) {
            return null;
        }

        $time = (int) ($record->timemodified ?: $record->timecreated ?: 0);
        foreach ([(int) $record->itemhidden, (int) $record->gradehidden, (int) ($record->categoryhidden ?? 0)] as $hidden) {
            if ($hidden > 1 && $hidden <= $now) {
                $time = max($time, $hidden);
            }
        }

        if ($cm) {
            $name = (int) $record->itemnumber === 0 || trim((string) $record->itemname) === ''
                ? $cm->get_formatted_name(['escape' => false])
                : format_string($record->itemname, true, ['context' => $context, 'escape' => false]);
            $url = $cm->url ?? new \moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $cm->id]);
            $modname = $cm->modname;
            $typename = get_string('modulename', $cm->modname);
        } else {
            $name = format_string((string) $record->itemname, true, ['context' => $coursecontext, 'escape' => false]);
            $url = new \moodle_url('/grade/report/user/index.php', ['id' => $course->id]);
            $modname = '';
            $typename = get_string('type_manual', 'local_ltqfeedback');
        }

        return [
            'id' => (int) $record->id,
            'itemid' => (int) $record->itemid,
            'courseid' => (int) $course->id,
            'coursename' => format_string($course->fullname, true, ['context' => $coursecontext, 'escape' => false]),
            'cmid' => $cm ? (int) $cm->id : 0,
            'modname' => $modname,
            'typename' => $typename,
            'name' => $name,
            'url' => $url->out(false),
            'contextid' => (int) $context->id,
            'gradetext' => $gradetext,
            'feedback' => $feedback,
            'feedbackformat' => $feedbackformat,
            'feedbackarea' => $feedbackarea,
            'assigngradeid' => $assigngradeid,
            'fileplugins' => $fileplugins,
            'grader' => $grader,
            'time' => $time,
        ];
    }

    /**
     * Load the contexts of course modules in one query.
     *
     * @param int[] $cmids Course modules.
     * @return void
     */
    private static function preload_contexts(array $cmids): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(array_values(array_unique($cmids)), SQL_PARAMS_NAMED, 'cm');
        $fields = \context_helper::get_preload_record_columns_sql('ctx');
        $sql = "SELECT {$fields}
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :level AND ctx.instanceid {$insql}";
        // One statement; a record set would need three on PostgreSQL (cursor).
        foreach ($DB->get_records_sql($sql, $params + ['level' => CONTEXT_MODULE]) as $record) {
            \context_helper::preload_from_record($record);
        }
    }
}
