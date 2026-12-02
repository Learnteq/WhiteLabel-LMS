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

namespace local_ltqtemplates\local;

/**
 * Create a course from the current version of a template (US-E05-001 AK1, AK2).
 *
 * The course is created with the course API of the core (create_course(), as the form "Add a new course" does) and
 * filled with the Restore API of the core in import mode, which never restores user data. The person who creates the
 * course is enrolled with the role for course creators of the site, as the core does for new courses. The same way is
 * used by the course upload of the core for template courses (tool_uploadcourse).
 *
 * The creation runs synchronously in the request: templates are courses without user data, the restore takes a few
 * seconds and the person sees the finished course at once (AK1: course created after at most 3 clicks). An ad-hoc
 * task would depend on the cron interval of the site.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class creator {
    /**
     * @var array Restore settings with their safe values: no persons, no enrolment methods, no role assignments or
     * overrides, no comments, no user completion, logs, grade histories or xAPI states (QA-T0.1.0-007).
     */
    private const SAFE_RESTORE_SETTINGS = [
        'users' => 0,
        'enrolments' => 0, // The value of backup::ENROL_NEVER.
        'role_assignments' => 0,
        'permissions' => 0,
        'comments' => 0,
        'userscompletion' => 0,
        'logs' => 0,
        'grade_histories' => 0,
        'xapistate' => 0,
    ];
    /**
     * Create a course after checking the rights of the current person.
     *
     * @param int $tplid Template id.
     * @param string $fullname Full name of the new course.
     * @param string $shortname Short name, empty to derive it from the full name.
     * @param int $categoryid Target category.
     * @return array Keys course (record), template, version, sections and activities.
     */
    public static function create(int $tplid, string $fullname, string $shortname, int $categoryid): array {
        global $USER;
        $template = access::require_use($tplid, $categoryid);
        return self::create_unchecked($template, $fullname, $shortname, $categoryid, (int) $USER->id);
    }

    /**
     * Short name for a new course: the given one, or the full name made unique.
     *
     * @param string $fullname Full name.
     * @param string $shortname Wanted short name, may be empty.
     * @return string
     */
    public static function shortname(string $fullname, string $shortname): string {
        global $DB;
        $shortname = trim($shortname);
        if ($shortname !== '') {
            return $shortname;
        }
        $base = \core_text::substr(trim($fullname), 0, 90);
        $candidate = $base;
        $i = 1;
        while ($DB->record_exists('course', ['shortname' => $candidate])) {
            $i++;
            $candidate = $base . ' (' . $i . ')';
        }
        return $candidate;
    }

    /**
     * Create the course without checking rights.
     *
     * @param \stdClass $template Template.
     * @param string $fullname Full name.
     * @param string $shortname Short name, empty to derive it.
     * @param int $categoryid Target category.
     * @param int $userid Person who creates the course and is enrolled in it.
     * @return array Keys course, template, version, sections and activities.
     */
    public static function create_unchecked(
        \stdClass $template,
        string $fullname,
        string $shortname,
        int $categoryid,
        int $userid
    ): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $fullname = trim($fullname);
        if ($fullname === '') {
            throw new \invalid_parameter_exception('The course name must not be empty.');
        }
        $shortname = self::shortname($fullname, $shortname);
        if ($DB->record_exists('course', ['shortname' => $shortname])) {
            throw new \moodle_exception('shortnametaken', 'moodle', '', s($shortname));
        }
        $version = repository::current_version($template);
        $file = $version ? repository::version_file((int) $version->id) : null;
        if (!$file) {
            throw new \moodle_exception('noversion', 'local_ltqtemplates');
        }

        \core_php_time_limit::raise();
        raise_memory_limit(MEMORY_EXTRA);
        $backupid = \restore_controller::get_tempdir_name(SITEID, $userid);
        $path = make_backup_temp_directory($backupid);
        if (!$file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $path)) {
            fulldelete($path);
            throw new \moodle_exception('restorefailed', 'local_ltqtemplates');
        }

        $startdate = usergetmidnight(compat::now());
        $course = create_course((object) [
            'fullname' => \core_text::substr($fullname, 0, 254),
            'shortname' => \core_text::substr($shortname, 0, 100),
            'category' => $categoryid,
            'startdate' => $startdate,
            'numsections' => 0,
            // No announcements forum of its own: the course settings and the forum come from the template.
            'newsitems' => 0,
            'visible' => (int) get_config('moodlecourse', 'visible'),
        ]);
        try {
            self::enrol_creator((int) $course->id, $userid);
            self::restore($backupid, (int) $course->id, $userid, $course);
        } catch (\Throwable $e) {
            if (is_dir($path)) {
                fulldelete($path);
            }
            delete_course((int) $course->id, false);
            throw new \moodle_exception('restorefailed', 'local_ltqtemplates', '', null, $e->getMessage());
        }

        $visible = (int) get_config('moodlecourse', 'visible');
        if ((int) $DB->get_field('course', 'visible', ['id' => $course->id]) !== $visible) {
            course_change_visibility((int) $course->id, (bool) $visible);
        }
        rebuild_course_cache((int) $course->id, true);
        $course = get_course((int) $course->id);

        $use = (object) [
            'tplid' => $template->id,
            'verid' => $version->id,
            'courseid' => $course->id,
            'userid' => $userid,
            'timecreated' => compat::now(),
        ];
        $use->id = $DB->insert_record(repository::USE, $use);
        \local_ltqtemplates\event\course_created_from_template::create_from_use($use, $template, (int) $version->version)
            ->trigger();

        $counts = publisher::count_content((int) $course->id);
        return [
            'course' => $course,
            'template' => $template,
            'version' => $version,
            'sections' => $counts['sections'],
            'activities' => $counts['activities'],
        ];
    }

    /**
     * Enrol the creator with the role for course creators of the site, as the core does after "Add a new course"
     * (public/course/edit.php), unless the person already holds a role with moodle/role:assign in the course.
     *
     * @param int $courseid Course id.
     * @param int $userid Person.
     * @return void
     */
    private static function enrol_creator(int $courseid, int $userid): void {
        global $CFG;
        if (!$userid) {
            return;
        }
        $context = \context_course::instance($courseid);
        if (!is_enrolled($context, $userid, 'moodle/role:assign')) {
            enrol_try_internal_enrol($courseid, $userid, $CFG->creatornewroleid);
        }
    }

    /**
     * Restore the backup of the template into the new course: import mode (never user data), course settings of the
     * template with the name, short name and start date of the new course.
     *
     * The settings that could bring persons, enrolment methods, role overrides or user data are set to their safe
     * value explicitly, independent of the defaults of the site (QA-T0.1.0-007). If the administration has locked
     * one of them with another value, the creation stops.
     *
     * @param string $backupid Temporary directory of the extracted backup.
     * @param int $courseid New course.
     * @param int $userid Person in whose name the restore runs.
     * @param \stdClass $course New course record.
     * @return void
     */
    private static function restore(string $backupid, int $courseid, int $userid, \stdClass $course): void {
        $controller = new \restore_controller(
            $backupid,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $userid,
            \backup::TARGET_CURRENT_ADDING
        );
        try {
            if ($controller->get_status() == \backup::STATUS_REQUIRE_CONV) {
                $controller->convert();
            }
            $plan = $controller->get_plan();
            $values = [
                'overwrite_conf' => true,
                'course_fullname' => $course->fullname,
                'course_shortname' => $course->shortname,
                'course_startdate' => (int) $course->startdate,
            ];
            foreach ($values as $name => $value) {
                if ($plan->setting_exists($name)) {
                    $setting = $plan->get_setting($name);
                    if ($setting->get_status() == \backup_setting::NOT_LOCKED) {
                        $setting->set_value($value);
                    }
                }
            }
            foreach (self::SAFE_RESTORE_SETTINGS as $name => $value) {
                if (!$plan->setting_exists($name)) {
                    continue;
                }
                $setting = $plan->get_setting($name);
                if ($setting->get_status() == \backup_setting::NOT_LOCKED) {
                    $setting->set_value($value);
                }
                if ((int) $setting->get_value() !== $value) {
                    throw new \moodle_exception('restorefailed', 'local_ltqtemplates', '', null, 'Locked setting ' . $name);
                }
            }
            if (!$controller->execute_precheck()) {
                $results = $controller->get_precheck_results();
                throw new \moodle_exception(
                    'restorefailed',
                    'local_ltqtemplates',
                    '',
                    null,
                    json_encode($results['errors'] ?? [])
                );
            }
            $controller->execute_plan();
        } finally {
            $controller->destroy();
        }
    }
}
