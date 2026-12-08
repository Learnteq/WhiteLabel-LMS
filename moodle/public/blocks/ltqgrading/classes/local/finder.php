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

namespace block_ltqgrading\local;

/**
 * Determines the open grading of a person across courses (US-E02-006).
 *
 * The number of queries does not depend on the number of courses or activities:
 * - the courses with active enrolment come in one query, the course structure from the course cache of the core,
 * - the contexts of all candidate activities are loaded in one query,
 * - each source (assignments, quizzes, forums, sources of other plugins) counts in one query for all its activities.
 *
 * Rules: only courses that the person can see and in which the feature is on; only activities that the person can
 * see (hidden ones only with the right of the core to see hidden activities, see is_visible()) and may grade; in activities with
 * separate groups without moodle/site:accessallgroups only participants of the own groups. The list contains no names
 * of participants.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class finder {
    /** @var string State: there are activities with open grading. */
    public const STATE_ITEMS = 'items';

    /** @var string State: the person grades, but nothing is open. */
    public const STATE_EMPTY = 'empty';

    /** @var string State: the person may not grade in any course; the block is not shown (US-E02-006 AK3). */
    public const STATE_NOTGRADER = 'notgrader';

    /**
     * Visible courses with active enrolment of a person.
     *
     * @param int $userid Person.
     * @return \stdClass[] Indexed by course id, with cacherev.
     */
    public static function get_courses(int $userid): array {
        $courses = enrol_get_all_users_courses($userid, true, 'cacherev, groupmode, groupmodeforce');
        $result = [];
        foreach ($courses as $course) {
            if ((int) $course->id === SITEID) {
                continue;
            }
            $context = \context_course::instance($course->id);
            if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context, $userid)) {
                continue;
            }
            $result[(int) $course->id] = $course;
        }
        return $result;
    }

    /**
     * Signature of a list of courses: changes when a course is added or removed, when a course or its activities
     * change (cache revision), when the feature is switched in a course or its categories, and when the language
     * changes (names are stored formatted).
     *
     * @param \stdClass[] $courses Courses from get_courses().
     * @return string
     */
    public static function signature(array $courses): string {
        $parts = [current_language()];
        foreach ($courses as $course) {
            $enabled = compat::feature_enabled(hook_callbacks::FEATURE, \context_course::instance($course->id));
            $parts[] = $course->id . ':' . ($course->cacherev ?? 0) . ':' . (int) $course->visible . ':' . (int) $enabled;
        }
        return sha1(implode('|', $parts));
    }

    /**
     * Courses of a list in which the feature is on and the person may grade with at least one source.
     *
     * @param \stdClass[] $courses Courses from get_courses().
     * @param int $userid Person.
     * @return \stdClass[] Indexed by course id.
     */
    public static function grader_courses(array $courses, int $userid): array {
        $capabilities = [];
        foreach (sources::all() as $source) {
            $capabilities[] = $source->get_capability();
        }
        if (!$capabilities) {
            return [];
        }
        $result = [];
        foreach ($courses as $courseid => $course) {
            $context = \context_course::instance($courseid);
            if (!compat::feature_enabled(hook_callbacks::FEATURE, $context)) {
                continue;
            }
            if (has_any_capability($capabilities, $context, $userid)) {
                $result[$courseid] = $course;
            }
        }
        return $result;
    }

    /**
     * Open grading of a person.
     *
     * @param \stdClass[] $courses Courses from get_courses().
     * @param int $userid Person.
     * @return array With state, total (open submissions, attempts and participants together) and items (one per
     *         activity, sorted by the oldest open submission, then by deadline and name).
     */
    public static function build(array $courses, int $userid): array {
        $gradercourses = self::grader_courses($courses, $userid);
        if (!$gradercourses) {
            return ['state' => self::STATE_NOTGRADER, 'total' => 0, 'items' => []];
        }
        $sources = sources::all();

        // Candidate activities from the course cache of the core.
        $candidates = [];
        foreach ($gradercourses as $course) {
            $modinfo = get_fast_modinfo($course, $userid);
            foreach (array_keys($sources) as $modname) {
                foreach ($modinfo->get_instances_of($modname) as $cm) {
                    if (empty($cm->deletioninprogress)) {
                        $candidates[(int) $cm->id] = $cm;
                    }
                }
            }
        }
        if (!$candidates) {
            return ['state' => self::STATE_EMPTY, 'total' => 0, 'items' => []];
        }
        self::preload_contexts(array_keys($candidates));

        // Activities the person may see and grade, per source; restricted to own groups where needed.
        $cmids = [];
        $restricted = [];
        foreach ($candidates as $cmid => $cm) {
            $source = $sources[$cm->modname];
            $context = \context_module::instance($cmid);
            if (!self::is_visible($cm, $context, $userid) || !has_capability($source->get_capability(), $context, $userid)) {
                unset($candidates[$cmid]);
                continue;
            }
            $cmids[$cm->modname][] = $cmid;
            if (self::is_restricted($cm, $userid)) {
                $restricted[$cm->modname][] = $cmid;
            }
        }

        $items = [];
        $total = 0;
        foreach ($cmids as $modname => $list) {
            try {
                $counts = $sources[$modname]->count_open($list, $restricted[$modname] ?? [], $userid);
            } catch (\Throwable $e) {
                debugging("Grading source '{$modname}' failed: " . $e->getMessage(), DEBUG_DEVELOPER);
                continue;
            }
            foreach ($counts as $cmid => $count) {
                if (!isset($candidates[$cmid]) || $count['count'] < 1) {
                    continue;
                }
                $cm = $candidates[$cmid];
                $course = $gradercourses[(int) $cm->course];
                $coursecontext = \context_course::instance($course->id);
                $items[] = [
                    'cmid' => (int) $cmid,
                    'courseid' => (int) $course->id,
                    'coursename' => format_string($course->fullname, true, ['context' => $coursecontext, 'escape' => false]),
                    'name' => isset($count['name'])
                        ? format_string($count['name'], true, ['context' => $cm->context, 'escape' => false])
                        : $cm->get_formatted_name(['escape' => false]),
                    'modname' => $modname,
                    'unit' => $sources[$modname]->get_unit(),
                    'count' => (int) $count['count'],
                    'oldest' => (int) $count['oldest'],
                    'timedue' => (int) $count['timedue'],
                    'visible' => (bool) $cm->visible,
                ];
                $total += (int) $count['count'];
            }
        }
        usort($items, [self::class, 'compare']);
        return [
            'state' => $items ? self::STATE_ITEMS : self::STATE_EMPTY,
            'total' => $total,
            'items' => $items,
        ];
    }

    /**
     * Whether a grader sees an activity: visible in a visible section, or hidden with the right of the core to see
     * hidden activities.
     *
     * The dynamic data of the activity (cm_info::$uservisible) are not read, because modules such as mod_assign read
     * the course record for them, one query per activity. Access restrictions apply to participants; graders see
     * restricted activities on the course page as the core shows them to teachers.
     *
     * @param \cm_info $cm Course module.
     * @param \context_module $context Context of the course module.
     * @param int $userid Person.
     * @return bool
     */
    public static function is_visible(\cm_info $cm, \context_module $context, int $userid): bool {
        $section = $cm->get_section_info();
        if ($cm->visible && (!$section || $section->visible)) {
            return true;
        }
        return has_capability('moodle/course:viewhiddenactivities', $context, $userid);
    }

    /**
     * Whether the person sees only the own groups in an activity: separate groups (also when forced by the course)
     * without moodle/site:accessallgroups.
     *
     * @param \cm_info $cm Course module.
     * @param int $userid Person.
     * @return bool
     */
    public static function is_restricted(\cm_info $cm, int $userid): bool {
        return (int) $cm->effectivegroupmode === SEPARATEGROUPS
            && !has_capability('moodle/site:accessallgroups', \context_module::instance($cm->id), $userid);
    }

    /**
     * Order of the entries: oldest open submission first (US-E02-006 AK1), then the earlier deadline (entries without
     * deadline last), then course, activity name and id.
     *
     * @param array $a Entry.
     * @param array $b Entry.
     * @return int
     */
    public static function compare(array $a, array $b): int {
        return [$a['oldest'], $a['timedue'] ?: PHP_INT_MAX, $a['coursename'], $a['name'], $a['cmid']]
            <=> [$b['oldest'], $b['timedue'] ?: PHP_INT_MAX, $b['coursename'], $b['name'], $b['cmid']];
    }

    /**
     * Load the contexts of course modules in one query.
     *
     * @param int[] $cmids Course modules.
     * @return void
     */
    private static function preload_contexts(array $cmids): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED, 'cm');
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
