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

namespace tool_ltqexport\local;

/**
 * Rights and the selection of courses for a new export (US-E20-002).
 *
 * Exporting needs tool/ltqexport:export in the category of every course (or in the system context); exporting user
 * data needs tool/ltqexport:exportuserdata as well. The Backup API of the core checks moodle/backup:backupcourse and
 * moodle/backup:userinfo in every course when the course is exported; this plugin also checks
 * moodle/backup:downloadfile there, as the package leaves the server. A course without these rights is skipped and
 * named in the job; the download needs moodle/backup:downloadfile again in every exported course.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string Capability to export courses. */
    public const CAP_EXPORT = 'tool/ltqexport:export';

    /** @var string Capability to export courses with user data. */
    public const CAP_USERDATA = 'tool/ltqexport:exportuserdata';

    /** @var string Selection of the courses of a category. */
    public const SCOPE_CATEGORY = 'category';

    /** @var string Selection by a list of courses. */
    public const SCOPE_LIST = 'list';

    /**
     * Context of a category, or the system context for the category 0 (all courses).
     *
     * @param int $categoryid Category id, 0 for the whole site.
     * @return \context
     */
    public static function category_context(int $categoryid): \context {
        return $categoryid > 0 ? \context_coursecat::instance($categoryid) : \context_system::instance();
    }

    /**
     * Whether a person may export the courses of a context.
     *
     * @param \context $context System or category context.
     * @param int|null $userid Person, null for the current person.
     * @return bool
     */
    public static function can_export(\context $context, ?int $userid = null): bool {
        return has_capability(self::CAP_EXPORT, $context, $userid);
    }

    /**
     * Whether a person may export the courses of a context with user data.
     *
     * @param \context $context System or category context.
     * @param int|null $userid Person, null for the current person.
     * @return bool
     */
    public static function can_export_userdata(\context $context, ?int $userid = null): bool {
        return self::can_export($context, $userid) && has_capability(self::CAP_USERDATA, $context, $userid);
    }

    /**
     * Categories in which a person may export, id to name with path.
     *
     * @return array
     */
    public static function categories(): array {
        return \core_course_category::make_categories_list(self::CAP_EXPORT);
    }

    /**
     * Ids of the courses of a category, without the front page.
     *
     * @param int $categoryid Category id, 0 for all courses of the site.
     * @param bool $includesub Whether courses of subcategories are included.
     * @return int[]
     */
    public static function courses_in_category(int $categoryid, bool $includesub): array {
        global $DB;
        if ($categoryid === 0) {
            return array_map('intval', $DB->get_fieldset_sql('SELECT id FROM {course} WHERE id <> ? ORDER BY id', [SITEID]));
        }
        $categoryids = [$categoryid];
        if ($includesub) {
            $category = \core_course_category::get($categoryid, IGNORE_MISSING, true);
            if ($category) {
                $categoryids = array_merge($categoryids, array_map('intval', $category->get_all_children_ids()));
            }
        }
        [$insql, $params] = $DB->get_in_or_equal($categoryids);
        return array_map('intval', $DB->get_fieldset_sql("SELECT id FROM {course} WHERE category $insql ORDER BY id", $params));
    }

    /**
     * Resolve a list of courses: one entry per line or separated by commas, each a course id, short name or ID number.
     *
     * @param string $list List.
     * @return array Course ids found and the entries that match no course.
     */
    public static function resolve_list(string $list): array {
        global $DB;
        $entries = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[\r\n,]+/', $list)),
            fn($entry) => $entry !== ''
        )));
        $found = [];
        $unknown = [];
        foreach ($entries as $entry) {
            $course = null;
            if (preg_match('/^[0-9]+$/', $entry)) {
                $course = $DB->get_record('course', ['id' => (int) $entry], 'id');
            }
            if (!$course) {
                $course = $DB->get_record('course', ['shortname' => $entry], 'id', IGNORE_MULTIPLE);
            }
            if (!$course) {
                $course = $DB->get_record('course', ['idnumber' => $entry], 'id', IGNORE_MULTIPLE);
            }
            if ($course && (int) $course->id !== (int) SITEID) {
                $found[(int) $course->id] = (int) $course->id;
            } else {
                $unknown[] = $entry;
            }
        }
        return [array_values($found), $unknown];
    }

    /**
     * Courses a person may not export, with or without user data.
     *
     * @param int[] $courseids Courses.
     * @param bool $userdata Whether user data is exported.
     * @param int $userid Person.
     * @return string[] Short names of the forbidden courses.
     */
    public static function forbidden_courses(array $courseids, bool $userdata, int $userid): array {
        global $DB;
        if (!$courseids) {
            return [];
        }
        $forbidden = [];
        [$insql, $params] = $DB->get_in_or_equal($courseids);
        $records = $DB->get_recordset_select('course', "id $insql", $params, 'id', 'id, category, shortname');
        foreach ($records as $course) {
            $context = self::category_context((int) $course->category);
            $allowed = $userdata ? self::can_export_userdata($context, $userid) : self::can_export($context, $userid);
            if (!$allowed) {
                $forbidden[] = (string) $course->shortname;
            }
        }
        $records->close();
        return $forbidden;
    }

    /**
     * Check a request for a new export and find its courses.
     *
     * @param \stdClass $request Fields scope (category or list), categoryid, includesub, courselist (text) or courseids
     *     (list of ids), userdata.
     * @param int $userid Person who starts the export.
     * @return array Course ids, parameters of the job and errors (field name to message).
     */
    public static function check_request(\stdClass $request, int $userid): array {
        $errors = [];
        $scope = (string) ($request->scope ?? self::SCOPE_CATEGORY);
        $userdata = !empty($request->userdata);
        $categoryid = (int) ($request->categoryid ?? 0);
        $includesub = !empty($request->includesub);
        $courseids = [];
        $contextid = \context_system::instance()->id;
        if ($scope === self::SCOPE_LIST) {
            if (!empty($request->courseids) && is_array($request->courseids)) {
                [$courseids, $unknown] = self::resolve_list(implode("\n", array_map('intval', $request->courseids)));
            } else {
                [$courseids, $unknown] = self::resolve_list((string) ($request->courselist ?? ''));
            }
            if ($unknown) {
                $errors['courselist'] = get_string('error_unknowncourses', 'tool_ltqexport', s(implode(', ', $unknown)));
            }
            $categoryid = 0;
        } else if ($scope === self::SCOPE_CATEGORY) {
            if ($categoryid > 0 && !\core_course_category::get($categoryid, IGNORE_MISSING, true)) {
                $errors['categoryid'] = get_string('error_unknowncategory', 'tool_ltqexport');
            } else {
                $context = self::category_context($categoryid);
                $contextid = $context->id;
                if (!self::can_export($context, $userid)) {
                    $errors['categoryid'] = get_string('error_nopermissioncategory', 'tool_ltqexport');
                } else {
                    $courseids = self::courses_in_category($categoryid, $includesub);
                }
            }
        } else {
            $errors['scope'] = get_string('error_scope', 'tool_ltqexport');
        }
        $field = $scope === self::SCOPE_LIST ? 'courselist' : 'categoryid';
        if (!$errors) {
            $forbidden = self::forbidden_courses($courseids, $userdata, $userid);
            if ($forbidden) {
                $errors[$field] = get_string(
                    $userdata ? 'error_nopermissionuserdata' : 'error_nopermissioncourses',
                    'tool_ltqexport',
                    s(implode(', ', array_slice($forbidden, 0, 20)))
                );
            } else if (!$courseids) {
                $errors[$field] = get_string('error_nocourses', 'tool_ltqexport');
            } else if (count($courseids) > job::max_courses()) {
                $errors[$field] = get_string(
                    'error_toomanycourses',
                    'tool_ltqexport',
                    (object) ['count' => count($courseids), 'max' => job::max_courses()]
                );
            } else if (job::count_active($userid) >= job::max_active()) {
                $errors[$field] = get_string('error_toomanyjobs', 'tool_ltqexport', job::max_active());
            }
        }
        $categoryids = [$categoryid];
        if ($scope === self::SCOPE_LIST && !$errors) {
            [$categoryids, $contextid] = self::list_categories($courseids, $userid);
        }
        $params = [
            'scope' => $scope,
            'categoryid' => $categoryid,
            'includesub' => $scope === self::SCOPE_CATEGORY && $includesub,
            'userdata' => $userdata,
            'contextid' => $contextid,
            'categoryids' => $categoryids,
        ];
        return [$courseids, $params, $errors];
    }

    /**
     * Categories of the courses of a list and the deepest common context in which the person may export.
     *
     * @param int[] $courseids Courses.
     * @param int $userid Person.
     * @return array Distinct category ids and the id of the common context (the system context if there is none).
     */
    private static function list_categories(array $courseids, int $userid): array {
        global $DB;
        $contextid = \context_system::instance()->id;
        if (!$courseids) {
            return [[], $contextid];
        }
        [$insql, $params] = $DB->get_in_or_equal($courseids);
        $categoryids = array_map('intval', $DB->get_fieldset_sql(
            "SELECT DISTINCT category FROM {course} WHERE id $insql",
            $params
        ));
        sort($categoryids);
        $common = null;
        foreach ($categoryids as $categoryid) {
            $path = explode('/', trim(self::category_context($categoryid)->path, '/'));
            $common = $common === null ? $path : array_slice($common, 0, count(array_intersect_assoc($common, $path)));
        }
        foreach (array_reverse($common ?? []) as $id) {
            $context = \context::instance_by_id((int) $id, IGNORE_MISSING);
            if ($context && self::can_export($context, $userid)) {
                return [$categoryids, $context->id];
            }
        }
        return [$categoryids, $contextid];
    }

    /**
     * Check a request and start the export.
     *
     * @param \stdClass $request Request, see check_request().
     * @param int $userid Person who starts the export.
     * @return \stdClass The job.
     * @throws \moodle_exception If the feature is off or the request is invalid.
     */
    public static function start(\stdClass $request, int $userid): \stdClass {
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'tool_ltqexport');
        }
        [$courseids, $params, $errors] = self::check_request($request, $userid);
        if ($errors) {
            throw new \moodle_exception('error_request', 'tool_ltqexport', '', implode(' ', $errors));
        }
        return job::create($courseids, $params, $userid);
    }

    /**
     * Whether a person still has moodle/backup:downloadfile of the core in every exported course of a job. The core
     * allows the download of a course backup only with this right; administrations withdraw it so that backups do not
     * leave the server. Deleted courses are not checked.
     *
     * @param \stdClass $job Job.
     * @param int $userid Person.
     * @return bool
     */
    public static function can_download_courses(\stdClass $job, int $userid): bool {
        global $DB;
        $courseids = $DB->get_fieldset_select(
            job::ITEMS,
            'itemid',
            'jobid = ? AND itemtype = ? AND status = ?',
            [$job->id, 'course', job::STATUS_DONE]
        );
        foreach ($courseids as $courseid) {
            $context = \context_course::instance((int) $courseid, IGNORE_MISSING);
            if ($context && !has_capability('moodle/backup:downloadfile', $context, $userid)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether a person may see a job and download its package: only the person who started it, while the right to
     * export (with user data, if the job has user data) still exists in every category of the job.
     *
     * @param \stdClass $job Job.
     * @param int $userid Person.
     * @return bool
     */
    public static function can_access_job(\stdClass $job, int $userid): bool {
        if ((int) $job->userid !== $userid || $userid <= 0) {
            return false;
        }
        $params = job::params($job);
        $userdata = !empty($params['userdata']);
        $contexts = [];
        foreach ((array) ($params['categoryids'] ?? []) as $categoryid) {
            $categoryid = (int) $categoryid;
            if ($categoryid === 0) {
                $contexts[] = \context_system::instance();
            } else if ($context = \context_coursecat::instance($categoryid, IGNORE_MISSING)) {
                $contexts[] = $context;
            }
        }
        if (!$contexts) {
            $contexts[] = job::context($job);
        }
        foreach ($contexts as $context) {
            $allowed = $userdata ? self::can_export_userdata($context, $userid) : self::can_export($context, $userid);
            if (!$allowed) {
                return false;
            }
        }
        return true;
    }
}
