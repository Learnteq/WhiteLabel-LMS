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
 * Export of one course as a standard course backup (.mbz) with the Backup API of the core (US-E20-002 AK1, AK2).
 *
 * The backup is a general backup of type course in the format moodle2, as the backup page of the core creates it.
 * Without user data, the settings that carry user data are switched off, also when the administration has locked
 * them (as the course copy of the core does). With user data, they are switched on where the administration has not
 * locked them; the core switches them off when the person lacks moodle/backup:userinfo in the course. The backup file
 * is moved from the backup area of the core into the file area of the job, so that the course backups of the course
 * stay unchanged.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exporter {
    /** @var array Settings that carry user data, parents first. */
    private const USERDATA_SETTINGS = ['users', 'anonymize', 'role_assignments', 'userscompletion', 'logs',
        'grade_histories', 'comments', 'xapistate'];

    /** @var array Settings switched on in a backup with user data (logs stay as the administration set them). */
    private const USERDATA_ON = ['users', 'role_assignments', 'userscompletion', 'grade_histories', 'comments',
        'xapistate'];

    /** @var array Settings of the content, switched on when the administration has not locked them. */
    private const CONTENT_SETTINGS = ['activities', 'blocks', 'files', 'filters', 'calendarevents', 'questionbank',
        'groups', 'competencies', 'customfield', 'contentbankcontent', 'legacyfiles', 'badges'];

    /**
     * Export the course of an item and store the result in the item.
     *
     * Besides the rights of this plugin, the person needs moodle/backup:backupcourse and moodle/backup:downloadfile of
     * the core in the course: the package leaves the server, as a download of a backup of the core does. If the job is
     * deleted while the backup runs (account deleted, privacy request, retention), the backup is deleted and not stored.
     *
     * @param \stdClass $job Job.
     * @param \stdClass $item Item.
     * @return string Status of the item: done, skipped or failed.
     */
    public static function export_item(\stdClass $job, \stdClass $item): string {
        global $DB;
        job::start_item($job, $item);
        $course = $DB->get_record('course', ['id' => $item->itemid], 'id, category, shortname, fullname');
        if (!$course) {
            return self::skip($item, 'skip_coursedeleted');
        }
        $userid = (int) $job->userid;
        $userdata = !empty(job::params($job)['userdata']);
        $user = \core_user::get_user($userid);
        if (!$user || !empty($user->deleted) || !empty($user->suspended)) {
            return self::skip($item, 'skip_nouser');
        }
        if (!empty(access::forbidden_courses([(int) $course->id], $userdata, $userid))) {
            return self::skip($item, 'skip_nopermission');
        }
        $coursecontext = \context_course::instance((int) $course->id);
        if (!has_capability('moodle/backup:backupcourse', $coursecontext, $userid)) {
            return self::skip($item, 'skip_nobackupright');
        }
        if (!has_capability('moodle/backup:downloadfile', $coursecontext, $userid)) {
            return self::skip($item, 'skip_nodownloadright');
        }
        try {
            [$file, $notes, $withusers] = self::run_backup((int) $course->id, $userid, $userdata);
            if (!self::job_exists($job, $item)) {
                $file->delete();
                return job::STATUS_SKIPPED;
            }
            $filename = self::filename($course);
            $stored = get_file_storage()->create_file_from_storedfile([
                'contextid' => \context_system::instance()->id,
                'component' => job::COMPONENT,
                'filearea' => job::AREA_COURSE,
                'itemid' => (int) $job->id,
                'filepath' => '/',
                'filename' => $filename,
                'userid' => $userid,
            ], $file);
            $file->delete();
            if (!self::job_exists($job, $item)) {
                $stored->delete();
                return job::STATUS_SKIPPED;
            }
            $plugins = self::additional_plugins((int) $course->id);
            job::finish_item($item, job::STATUS_DONE, [
                'notes' => $notes,
                'userdata' => $withusers,
                'filename' => 'courses/' . $filename,
                'sha256' => self::sha256($stored),
                'filesize' => (int) $stored->get_filesize(),
                'plugins' => $plugins ? json_encode($plugins) : null,
            ]);
            return job::STATUS_DONE;
        } catch (\Throwable $e) {
            job::finish_item($item, job::STATUS_FAILED, ['notes' => [['fail_backup', self::error_text($e)]]]);
            return job::STATUS_FAILED;
        }
    }

    /**
     * End an item as skipped with a reason.
     *
     * @param \stdClass $item Item.
     * @param string $reason Key of the language string of the reason.
     * @return string Status skipped.
     */
    private static function skip(\stdClass $item, string $reason): string {
        job::finish_item($item, job::STATUS_SKIPPED, ['notes' => [[$reason]]]);
        return job::STATUS_SKIPPED;
    }

    /**
     * Whether the job and the item still exist and the job has not ended.
     *
     * @param \stdClass $job Job.
     * @param \stdClass $item Item.
     * @return bool
     */
    private static function job_exists(\stdClass $job, \stdClass $item): bool {
        global $DB;
        $current = job::get((int) $job->id);
        return $current && !job::is_finished($current)
            && $DB->record_exists(job::ITEMS, ['id' => $item->id, 'jobid' => $job->id]);
    }

    /**
     * Short text of an error without paths of the server.
     *
     * @param \Throwable $e Error.
     * @return string
     */
    private static function error_text(\Throwable $e): string {
        global $CFG;
        $text = $e instanceof \moodle_exception ? $e->getMessage() : get_class($e);
        $text = str_replace([$CFG->dirroot, $CFG->dataroot], '', $text);
        return \core_text::substr(clean_param($text, PARAM_TEXT), 0, 500);
    }

    /**
     * Name of the backup file of a course in the package: course id and short name, safe for every file system.
     *
     * @param \stdClass $course Course with id and shortname.
     * @return string
     */
    public static function filename(\stdClass $course): string {
        $name = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $course->shortname), '-.');
        $name = \core_text::substr($name, 0, 60);
        return 'course-' . (int) $course->id . ($name !== '' ? '-' . $name : '') . '.mbz';
    }

    /**
     * SHA-256 checksum of a stored file, read as a stream.
     *
     * @param \stored_file $file File.
     * @return string
     */
    public static function sha256(\stored_file $file): string {
        $handle = $file->get_content_file_handle();
        $context = hash_init('sha256');
        hash_update_stream($context, $handle);
        fclose($handle);
        return hash_final($context);
    }

    /**
     * Back up a course with the Backup API of the core.
     *
     * @param int $courseid Course id.
     * @param int $userid Person in whose name the backup runs.
     * @param bool $userdata Whether user data is included.
     * @return array The backup file in the backup area of the core (the caller deletes it), notes for the item (key and
     *     parameter) and whether the backup holds user data (value of the setting users after the backup).
     */
    private static function run_backup(int $courseid, int $userid, bool $userdata): array {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        \core_php_time_limit::raise();
        raise_memory_limit(MEMORY_EXTRA);
        $notes = [];
        $controller = new \backup_controller(
            \backup::TYPE_1COURSE,
            $courseid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $userid
        );
        try {
            $plan = $controller->get_plan();
            foreach (self::USERDATA_SETTINGS as $name) {
                if (!$plan->setting_exists($name)) {
                    continue;
                }
                $setting = $plan->get_setting($name);
                $wanted = $userdata && in_array($name, self::USERDATA_ON, true) ? 1 : 0;
                if (!$userdata && (int) $setting->get_value() !== 0) {
                    $setting->set_status(\backup_setting::NOT_LOCKED);
                    $setting->set_value(0);
                } else if ($userdata && $wanted && (int) $setting->get_value() !== 1) {
                    if ($setting->get_status() == \backup_setting::NOT_LOCKED) {
                        $setting->set_value(1);
                    } else if ($name === 'users') {
                        $notes[] = ['note_nouserdata'];
                    }
                }
            }
            foreach (self::CONTENT_SETTINGS as $name) {
                if (!$plan->setting_exists($name)) {
                    continue;
                }
                $setting = $plan->get_setting($name);
                if ((int) $setting->get_value() !== 1) {
                    if ($setting->get_status() == \backup_setting::NOT_LOCKED) {
                        $setting->set_value(1);
                    } else {
                        $notes[] = ['note_settinglocked', $name];
                    }
                }
            }
            $controller->execute_plan();
            $file = $controller->get_results()['backup_destination'] ?? null;
            $withusers = $plan->setting_exists('users') && (int) $plan->get_setting('users')->get_value() === 1;
        } finally {
            $controller->destroy();
            unset($controller, $plan);
            gc_collect_cycles();
        }
        if (!$file instanceof \stored_file) {
            throw new \moodle_exception('fail_nofile', 'tool_ltqexport');
        }
        return [$file, $notes, $withusers];
    }

    /**
     * Additional plugins whose elements a site without them skips when the backup is restored (US-E20-002 AK3): course
     * format, activity modules and blocks of the course that are not part of the standard distribution.
     *
     * @param int $courseid Course id.
     * @return array List of entries with component and count, ordered by component.
     */
    public static function additional_plugins(int $courseid): array {
        global $DB;
        $counts = [];
        $format = (string) $DB->get_field('course', 'format', ['id' => $courseid]);
        if ($format !== '' && !compat::is_standard_plugin('format', $format)) {
            $counts['format_' . $format] = 1;
        }
        $modules = $DB->get_records_sql(
            'SELECT m.name, COUNT(1) AS total
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.course = ?
           GROUP BY m.name',
            [$courseid]
        );
        foreach ($modules as $module) {
            if (!compat::is_standard_plugin('mod', $module->name)) {
                $counts['mod_' . $module->name] = (int) $module->total;
            }
        }
        $context = \context_course::instance($courseid);
        $blocks = $DB->get_records_sql(
            'SELECT bi.blockname, COUNT(1) AS total
               FROM {block_instances} bi
               JOIN {context} ctx ON ctx.id = bi.parentcontextid
              WHERE ctx.id = :contextid OR ' . $DB->sql_like('ctx.path', ':path') . '
           GROUP BY bi.blockname',
            ['contextid' => $context->id, 'path' => $context->path . '/%']
        );
        foreach ($blocks as $block) {
            if (!compat::is_standard_plugin('block', $block->blockname)) {
                $counts['block_' . $block->blockname] = (int) $block->total;
            }
        }
        ksort($counts);
        $result = [];
        foreach ($counts as $component => $count) {
            $result[] = ['component' => $component, 'count' => $count];
        }
        return $result;
    }
}
