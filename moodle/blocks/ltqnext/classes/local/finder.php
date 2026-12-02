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

namespace block_ltqnext\local;

/**
 * Determines the next activities of the current person, without caching (see store).
 *
 * Rules (US-E02-001 AK1, US-E03-001 AK1 to AK3):
 * - Dashboard: first the open activities with a deadline from the action events of the calendar (core_calendar), sorted
 *   by the time of the deadline, so overdue ones come first; then for each course with activity completion the next
 *   open activity in the order of the course page ("continue learning"), in the order of the courses on the dashboard;
 *   for courses without activity completion the activity visited last or the first activity of the course.
 * - Course: the activity where the person left off (last visited open activity from the log store), otherwise the next
 *   open activity after it in the order of the course page; without any visit and without completed activities the
 *   first activity of the course ("start course"). Without activity completion the last visited activity.
 * - Only activities that the person can see and open (visible, available, not hidden on the course page), only active
 *   enrolments in visible courses, only courses in which the person is a learner (moodle/course:isincompletionreports,
 *   the same capability the core uses for tracked users) and in which the feature is on.
 *
 * Queries do not grow with the number of courses: courses, completion states, last visits and action events are read
 * with one query each over all courses; the activity structure comes from the course cache of the core (modinfo).
 * Only activities whose access restrictions contain conditions on groups, groupings or user profile fields need the
 * check of the core for the progress (see counts_for_progress()).
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class finder {
    /** @var string Entry from an action event with a deadline. */
    public const SOURCE_DEADLINE = 'deadline';

    /** @var string Entry where the person left off in a course. */
    public const SOURCE_CONTINUE = 'continue';

    /** @var string First activity of a course the person has not started yet. */
    public const SOURCE_START = 'start';

    /** @var string Further open activity in the order of the course page. */
    public const SOURCE_NEXT = 'next';

    /** @var string State with at least one entry. */
    public const STATE_ITEMS = 'items';

    /** @var string State without open activities (US-E02-001 AK2). */
    public const STATE_ALLDONE = 'alldone';

    /** @var string State without any course. */
    public const STATE_NOCOURSES = 'nocourses';

    /** @var string State with courses, but none in which the person is a learner (for example only teaching). */
    public const STATE_NOLEARNING = 'nolearning';

    /** @var string Course state without any activity the person can open. */
    public const STATE_EMPTY = 'empty';

    /** @var int Overdue deadlines stay in the list for this time after the deadline (design question 2 of screen 02). */
    public const OVERDUE_WINDOW = 7 * DAYSECS;

    /** @var int Number of action events read per page and of deadline entries kept at most. */
    public const EVENT_LIMIT = 12;

    /**
     * @var int Pages of action events read at most. Events that the block leaves out (courses in which the person
     *     teaches, activities hidden on the course page) must not hide later deadlines; the limit keeps the number of
     *     queries independent of the number of courses.
     */
    public const EVENT_PAGES = 3;

    /** @var int Number of further activities of a course determined at most. */
    public const MAX_COURSE_ITEMS = 10;

    /**
     * Visible courses with an active enrolment of the current person, in the order of the dashboard.
     *
     * @return \stdClass[] Indexed by course id.
     */
    public static function get_courses(): array {
        global $USER;
        if (!isloggedin() || isguestuser()) {
            return [];
        }
        $courses = enrol_get_all_users_courses((int) $USER->id, true, 'cacherev, enablecompletion');
        $result = [];
        foreach ($courses as $course) {
            if ((int) $course->id === SITEID) {
                continue;
            }
            $context = \context_course::instance($course->id);
            if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
                continue;
            }
            $result[(int) $course->id] = $course;
        }
        return $result;
    }

    /**
     * Signature of a list of courses: changes when a course is added, removed, reordered or changed (cache revision),
     * when completion or the feature is switched, when the rights or groups of a course changed (stamp), or when the
     * language changes (names are stored formatted).
     *
     * @param \stdClass[] $courses Courses from get_courses().
     * @param array $stamps Stamps of the courses indexed by course id, see store.
     * @return string
     */
    public static function signature(array $courses, array $stamps = []): string {
        $parts = [current_language(), \completion_info::is_enabled_for_site() ? 1 : 0];
        foreach ($courses as $course) {
            $enabled = compat::feature_enabled(hook_callbacks::FEATURE, \context_course::instance($course->id));
            $parts[] = $course->id . ':' . ($course->cacherev ?? 0) . ':' . (int) ($course->enablecompletion ?? 0)
                . ':' . (int) $course->visible . ':' . (int) $enabled . ':' . ($stamps[(int) $course->id] ?? '');
        }
        return sha1(implode('|', $parts));
    }

    /**
     * Courses of a list in which the current person is a learner (the capability the core uses for tracked users)
     * and in which the feature is on (switchable per course and category, ADR-0013).
     *
     * @param \stdClass[] $courses Courses from get_courses().
     * @return \stdClass[] Indexed by course id.
     */
    public static function learner_courses(array $courses): array {
        $learner = [];
        foreach ($courses as $courseid => $course) {
            $context = \context_course::instance($courseid);
            if (
                has_capability('moodle/course:isincompletionreports', $context)
                && compat::feature_enabled(hook_callbacks::FEATURE, $context)
            ) {
                $learner[$courseid] = $course;
            }
        }
        return $learner;
    }

    /**
     * Open activities with a deadline from the action events of the calendar, sorted by the deadline.
     *
     * The calendar asks each activity module for the next step of an event, which costs several queries per event;
     * the number of events is therefore limited (EVENT_LIMIT per page, at most EVENT_PAGES pages) and the result is
     * cached apart from the visits. Further pages are read only while events were left out.
     *
     * @param \stdClass[] $courses Courses from get_courses().
     * @return array Entries.
     */
    public static function deadlines(array $courses): array {
        global $USER;
        $learner = self::learner_courses($courses);
        if (!$learner) {
            return [];
        }
        $tracked = array_filter($learner, [self::class, 'completion_enabled']);
        $states = self::completion_states(array_keys($tracked));
        $items = [];
        $after = null;
        for ($page = 0; $page < self::EVENT_PAGES && count($items) < self::EVENT_LIMIT; $page++) {
            $events = \core_calendar\local\api::get_action_events_by_timesort(
                compat::now() - self::OVERDUE_WINDOW,
                null,
                $after,
                self::EVENT_LIMIT,
                true,
                $USER
            );
            foreach ($events as $event) {
                $after = (int) $event->get_id();
                if (count($items) >= self::EVENT_LIMIT) {
                    break;
                }
                // The activities are checked right after the calendar loaded the structure of their courses, before
                // the structure of other courses replaces it in the request cache of the core.
                $item = self::event_item($event, $learner, $tracked, $states);
                if ($item !== null && !isset($items[$item['cmid']])) {
                    $items[$item['cmid']] = $item;
                }
            }
            if (count($events) < self::EVENT_LIMIT) {
                break;
            }
        }
        return array_values($items);
    }

    /**
     * Entries of the dashboard: the deadlines, then for each course the activity where to continue, in the order of
     * the courses (US-E02-001 AK1). "All done" only when the person learns in a course with activity completion and
     * nothing is open (AK2); without any course in which the person learns the state is STATE_NOLEARNING, without
     * any activity to open in courses without completion STATE_EMPTY (the block is not shown in both cases).
     *
     * @param \stdClass[] $courses Courses from get_courses().
     * @param array|null $deadlines Result of deadlines() if already known.
     * @return array State, entries (ordered) and the courses referenced by the entries with their progress.
     */
    public static function dashboard(array $courses, ?array $deadlines = null): array {
        if (!$courses) {
            return ['state' => self::STATE_NOCOURSES, 'items' => [], 'courses' => []];
        }
        $learner = self::learner_courses($courses);
        if (!$learner) {
            return ['state' => self::STATE_NOLEARNING, 'items' => [], 'courses' => []];
        }
        $items = $deadlines ?? self::deadlines($courses);
        $seen = array_fill_keys(array_column($items, 'cmid'), true);
        $tracked = array_filter($learner, [self::class, 'completion_enabled']);
        $states = self::completion_states(array_keys($tracked));

        $lastviews = self::last_views(array_keys($learner));
        $summaries = [];
        foreach ($learner as $courseid => $course) {
            $summary = self::summarise($course, isset($tracked[$courseid]), $states, $lastviews[$courseid] ?? 0, 0);
            $summaries[$courseid] = $summary['course'];
            $resume = $summary['resume'];
            if ($resume && !isset($seen[$resume['cmid']])) {
                $seen[$resume['cmid']] = true;
                $items[] = $resume;
            }
        }

        $courseinfo = [];
        foreach ($items as $item) {
            $courseinfo[$item['courseid']] = $summaries[$item['courseid']];
        }
        if ($items) {
            $state = self::STATE_ITEMS;
        } else {
            $state = $tracked ? self::STATE_ALLDONE : self::STATE_EMPTY;
        }
        return [
            'state' => $state,
            'items' => $items,
            'courses' => $courseinfo,
        ];
    }

    /**
     * Entries of one course for the course page: where to continue, further open activities and the next deadline.
     *
     * @param \stdClass $course Course record with cacherev and enablecompletion.
     * @return array
     */
    public static function course(\stdClass $course): array {
        $context = \context_course::instance($course->id);
        $learner = has_capability('moodle/course:isincompletionreports', $context);
        $tracked = $learner && self::completion_enabled($course);
        $states = $tracked ? self::completion_states([(int) $course->id]) : [];
        $lastviews = self::last_views([(int) $course->id]);
        $summary = self::summarise($course, $tracked, $states, $lastviews[$course->id] ?? 0, self::MAX_COURSE_ITEMS);

        $nextdue = null;
        if ($learner) {
            $events = \core_calendar\local\api::get_action_events_by_course(
                $course,
                compat::now() - self::OVERDUE_WINDOW,
                null,
                null,
                self::EVENT_LIMIT
            );
            $courses = [(int) $course->id => $course];
            foreach ($events as $event) {
                $nextdue = self::event_item($event, $courses, $tracked ? $courses : [], $states);
                if ($nextdue !== null) {
                    break;
                }
            }
        }

        $items = $summary['resume'] ? array_merge([$summary['resume']], $summary['next']) : [];
        if ($items) {
            $state = self::STATE_ITEMS;
        } else if ($summary['course']['tracking'] && $summary['course']['total'] > 0) {
            $state = self::STATE_ALLDONE;
        } else {
            $state = self::STATE_EMPTY;
        }
        return [
            'state' => $state,
            'items' => $items,
            'courses' => [(int) $course->id => $summary['course']],
            'nextdue' => $nextdue,
        ];
    }

    /**
     * Whether activity completion is enabled on the site and in a course.
     *
     * @param \stdClass $course Course record.
     * @return bool
     */
    public static function completion_enabled(\stdClass $course): bool {
        return \completion_info::is_enabled_for_site() && !empty($course->enablecompletion);
    }

    /**
     * Whether a completion state counts as completed (the same states the core counts for the progress).
     *
     * @param int $state Completion state.
     * @return bool
     */
    public static function is_complete_state(int $state): bool {
        return $state === COMPLETION_COMPLETE || $state === COMPLETION_COMPLETE_PASS;
    }

    /**
     * Completion states of the current person in several courses, with one query.
     *
     * @param int[] $courseids Course ids.
     * @return int[] Completion state indexed by course module id; missing means incomplete.
     */
    public static function completion_states(array $courseids): array {
        global $DB, $USER;
        if (!$courseids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $params['userid'] = $USER->id;
        $sql = "SELECT cmc.coursemoduleid, cmc.completionstate
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                 WHERE cmc.userid = :userid AND cm.course {$insql}";
        return array_map('intval', $DB->get_records_sql_menu($sql, $params));
    }

    /**
     * Course module visited last by the current person in each of several courses, from the log store (read only).
     *
     * One query over all courses: the newest log entry of the person per course module of the courses. The condition
     * follows the index of the log store on user, context level and context instance (user-module), so that the cost
     * depends on the log entries of the person only, not on those of the other participants of the courses. Without
     * an enabled log store with SQL access the result is empty and the course order applies.
     *
     * @param int[] $courseids Course ids.
     * @return int[] Course module id indexed by course id.
     */
    public static function last_views(array $courseids): array {
        global $DB, $USER;
        $table = compat::log_table();
        if (!$courseids || $table === null) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $params += ['userid' => $USER->id, 'contextlevel' => CONTEXT_MODULE, 'crud' => 'r', 'anonymous' => 0];
        $sql = "SELECT l.contextinstanceid AS cmid, cm.course, MAX(l.id) AS lastid
                  FROM {course_modules} cm
                  JOIN {{$table}} l ON l.userid = :userid AND l.contextlevel = :contextlevel
                       AND l.contextinstanceid = cm.id AND l.crud = :crud AND l.anonymous = :anonymous
                 WHERE cm.course {$insql}
              GROUP BY l.contextinstanceid, cm.course";
        $result = [];
        $newest = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $courseid = (int) $row->course;
            if (!isset($newest[$courseid]) || (int) $row->lastid > $newest[$courseid]) {
                $newest[$courseid] = (int) $row->lastid;
                $result[$courseid] = (int) $row->cmid;
            }
        }
        return $result;
    }

    /**
     * Activities of a course in the order of the course page; activities of a delegated section (subsection) follow
     * the module that delegates it.
     *
     * @param \course_modinfo $modinfo Course structure.
     * @return \cm_info[]
     */
    public static function ordered_cms(\course_modinfo $modinfo): array {
        $sections = $modinfo->get_sections();
        $result = [];
        $visited = [];
        $visit = function (\section_info $section) use (&$visit, &$result, &$visited, $sections, $modinfo): void {
            if (isset($visited[$section->section])) {
                return;
            }
            $visited[$section->section] = true;
            foreach ($sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if ($cm->deletioninprogress) {
                    continue;
                }
                $result[] = $cm;
                $delegated = compat::delegated_section($cm);
                if ($delegated !== null) {
                    $visit($delegated);
                }
            }
        };
        foreach ($modinfo->get_section_info_all() as $section) {
            if (!compat::section_is_delegated($section)) {
                $visit($section);
            }
        }
        return $result;
    }

    /**
     * Whether an activity type has a page of its own (labels have none), from the static module features only.
     *
     * The dynamic data of an activity (cm_info::$url) are not used here: some modules read the database for them,
     * which would cost queries for every activity of every course.
     *
     * @param \cm_info $cm Activity.
     * @return bool
     */
    public static function has_view(\cm_info $cm): bool {
        return !plugin_supports('mod', $cm->modname, FEATURE_NO_VIEW_LINK, false);
    }

    /**
     * Whether an activity with completion counts for the progress of the current person, as in the core
     * (completion_info::get_user_activities_with_completion()): shown on the course page and not excluded by
     * restrictions that apply to lists of persons (groups, groupings, user profile fields).
     *
     * Activities that are visible, shown on the course page and without restrictions on themselves and their section
     * count without reading their dynamic data. Restrictions without conditions on lists of persons (for example on
     * the completion of another activity or on a date) never exclude a person in the check of the core, so the check
     * of the core, which reads the persons with the right to see hidden activities with one query per activity, is
     * needed only for restrictions on groups, groupings or user profile fields.
     *
     * @param \cm_info $cm Activity with completion.
     * @param \course_modinfo $modinfo Course structure.
     * @return bool
     */
    public static function counts_for_progress(\cm_info $cm, \course_modinfo $modinfo): bool {
        global $CFG, $USER;
        $section = $modinfo->get_section_info($cm->sectionnum);
        if (
            $cm->visible && $cm->visibleoncoursepage && empty($cm->availability)
            && $section && $section->visible && empty($section->availability)
        ) {
            return true;
        }
        if (!$cm->is_visible_on_course_page()) {
            return false;
        }
        if (
            empty($CFG->enableavailability)
            || (!self::restricts_user_lists($cm->availability) && !self::restricts_user_lists($section->availability ?? null))
        ) {
            return true;
        }
        $info = new \core_availability\info_module($cm);
        return (bool) $info->filter_user_list([$USER->id => (object) ['id' => $USER->id]]);
    }

    /**
     * Whether stored access restrictions contain a condition that the core applies to lists of persons (groups,
     * groupings, user profile fields). Restrictions that cannot be read count as such, so the check of the core
     * decides.
     *
     * @param string|null $availability Access restrictions in the stored JSON format, null for none.
     * @return bool
     */
    public static function restricts_user_lists(?string $availability): bool {
        if ($availability === null || $availability === '') {
            return false;
        }
        $structure = json_decode($availability);
        if (!is_object($structure)) {
            return true;
        }
        try {
            $tree = new \core_availability\tree($structure);
        } catch (\coding_exception $e) {
            return true;
        }
        foreach ($tree->get_all_children(\core_availability\condition::class) as $condition) {
            if ($condition->is_applied_to_user_lists()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the current person can open an activity from the course page: it has a page of its own, is visible
     * and available to the person and not hidden on the course page.
     *
     * @param \cm_info $cm Activity.
     * @return bool
     */
    public static function can_open(\cm_info $cm): bool {
        return $cm->url !== null && $cm->visible && $cm->visibleoncoursepage && $cm->uservisible && $cm->available;
    }

    /**
     * Progress, resume point and further open activities of a course.
     *
     * @param \stdClass $course Course record.
     * @param bool $tracked Whether completion applies (enabled and the person is a learner).
     * @param int[] $states Completion states indexed by course module id.
     * @param int $lastcmid Course module visited last, 0 for none.
     * @param int $maxnext Number of further open activities to determine.
     * @return array Keys course (summary), resume (entry or null) and next (entries).
     */
    private static function summarise(\stdClass $course, bool $tracked, array $states, int $lastcmid, int $maxnext): array {
        $modinfo = get_fast_modinfo($course);
        $activities = [];
        foreach (self::ordered_cms($modinfo) as $cm) {
            if (self::has_view($cm)) {
                $activities[] = $cm;
            }
        }

        $completed = 0;
        $total = 0;
        if ($tracked) {
            foreach ($modinfo->get_cms() as $cm) {
                if ((int) $cm->completion === COMPLETION_TRACKING_NONE || $cm->deletioninprogress) {
                    continue;
                }
                if (!self::counts_for_progress($cm, $modinfo)) {
                    continue;
                }
                $total++;
                if (self::is_complete_state($states[$cm->id] ?? COMPLETION_INCOMPLETE)) {
                    $completed++;
                }
            }
        }
        $tracking = $tracked && $total > 0;
        $isopen = function (\cm_info $cm) use ($tracking, $states): bool {
            if (!$tracking) {
                return true;
            }
            return (int) $cm->completion !== COMPLETION_TRACKING_NONE
                && !self::is_complete_state($states[$cm->id] ?? COMPLETION_INCOMPLETE);
        };

        $position = -1;
        foreach ($activities as $index => $cm) {
            if ((int) $cm->id === $lastcmid) {
                $position = $index;
                break;
            }
        }

        $resume = null;
        $resumeindex = -1;
        if ($position >= 0 && $isopen($activities[$position]) && self::can_open($activities[$position])) {
            $resumeindex = $position;
            $source = self::SOURCE_CONTINUE;
        } else if ($position < 0 && $completed === 0) {
            // Never started (US-E03-001 AK2): the first activity of the course, whatever its completion.
            $resumeindex = self::find($activities, 0, fn(\cm_info $cm): bool => self::can_open($cm));
            $source = self::SOURCE_START;
        } else {
            // The activity visited last is done or cannot be opened, or nothing was visited: the next open activity
            // after it. It counts as "continue" only if it is the activity visited last itself.
            $count = count($activities);
            for ($step = 1; $step <= $count; $step++) {
                $index = ($position + $step + $count) % $count;
                $cm = $activities[$index];
                if ($isopen($cm) && self::can_open($cm)) {
                    $resumeindex = $index;
                    break;
                }
            }
            $source = $resumeindex === $position ? self::SOURCE_CONTINUE : self::SOURCE_NEXT;
        }
        if ($resumeindex >= 0) {
            $resume = self::item($activities[$resumeindex], $course, $source);
        }

        $next = [];
        if ($tracking && $resumeindex >= 0 && $maxnext > 0) {
            $count = count($activities);
            for ($step = 1; $step < $count && count($next) < $maxnext; $step++) {
                $cm = $activities[($resumeindex + $step) % $count];
                if ($isopen($cm) && self::can_open($cm)) {
                    $next[] = self::item($cm, $course, self::SOURCE_NEXT);
                }
            }
        }

        $context = \context_course::instance($course->id);
        return [
            'course' => [
                'courseid' => (int) $course->id,
                'fullname' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
                'shortname' => format_string($course->shortname, true, ['context' => $context, 'escape' => false]),
                'tracking' => $tracking,
                'completed' => $completed,
                'total' => $total,
                'percent' => $tracking ? (int) floor($completed * 100 / $total) : 0,
                'started' => $position >= 0 || $completed > 0,
            ],
            'resume' => $resume,
            'next' => $next,
        ];
    }

    /**
     * Index of the first activity from a start index that matches a condition, -1 if none.
     *
     * @param \cm_info[] $activities Activities.
     * @param int $start Start index.
     * @param callable $condition Condition `function(\cm_info $cm): bool`.
     * @return int
     */
    private static function find(array $activities, int $start, callable $condition): int {
        $count = count($activities);
        for ($index = $start; $index < $count; $index++) {
            if ($condition($activities[$index])) {
                return $index;
            }
        }
        return -1;
    }

    /**
     * Entry for an action event, null if the activity is not open for the person.
     *
     * @param \core_calendar\local\event\entities\action_event_interface $event Action event.
     * @param \stdClass[] $courses Courses in which the person is a learner, indexed by id.
     * @param \stdClass[] $tracked Courses with activity completion, indexed by id.
     * @param int[] $states Completion states indexed by course module id.
     * @return array|null
     */
    private static function event_item(
        \core_calendar\local\event\entities\action_event_interface $event,
        array $courses,
        array $tracked,
        array $states
    ): ?array {
        $cmproxy = $event->get_course_module();
        $courseproxy = $event->get_course();
        if (!$cmproxy || !$courseproxy) {
            return null;
        }
        $courseid = (int) $courseproxy->get('id');
        if (!isset($courses[$courseid])) {
            return null;
        }
        $modinfo = get_fast_modinfo($courses[$courseid]);
        $cm = $modinfo->get_cms()[(int) $cmproxy->get('id')] ?? null;
        if ($cm === null || $cm->deletioninprogress || !self::can_open($cm)) {
            return null;
        }
        if (
            isset($tracked[$courseid]) && (int) $cm->completion !== COMPLETION_TRACKING_NONE
            && self::is_complete_state($states[$cm->id] ?? COMPLETION_INCOMPLETE)
        ) {
            return null;
        }
        $action = $event->get_action();
        if (!$action->is_actionable()) {
            return null;
        }
        $sorttime = $event->get_times()->get_sort_time();
        return self::item(
            $cm,
            $courses[$courseid],
            self::SOURCE_DEADLINE,
            $sorttime ? $sorttime->getTimestamp() : 0,
            format_string($action->get_name(), true, ['context' => $cm->context, 'escape' => false])
        );
    }

    /**
     * Entry for an activity. Names are stored as formatted plain text; the templates escape them.
     *
     * @param \cm_info $cm Activity.
     * @param \stdClass $course Course record.
     * @param string $source One of the SOURCE_ constants.
     * @param int $timedue Deadline, 0 for none.
     * @param string $actionname Name of the next step from the action event, empty for none.
     * @return array
     */
    private static function item(
        \cm_info $cm,
        \stdClass $course,
        string $source,
        int $timedue = 0,
        string $actionname = ''
    ): array {
        return [
            'cmid' => (int) $cm->id,
            'courseid' => (int) $course->id,
            'name' => $cm->get_formatted_name(['escape' => false]),
            'modname' => $cm->modname,
            'url' => $cm->url->out(false),
            'timedue' => $timedue,
            'actionname' => $actionname,
            'source' => $source,
        ];
    }
}
