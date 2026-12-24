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
 * Publish a course as a template or as a new version of its template (US-E05-002 AK1, AK2).
 *
 * Every version is a course backup of the core without user data (Backup API, mode general), stored unchanged in the
 * file area local_ltqtemplates/version with the id of the version as item id. A new version never changes courses
 * that were created from an earlier version.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class publisher {
    /**
     * @var array Backup settings that keep user data out of every version, in this order (parents first). They are
     * switched off also when the administration has locked them, as the course copy of the core does.
     */
    private const USERDATA_SETTINGS = [
        'users' => 0,
        'anonymize' => 0,
        'role_assignments' => 0,
        'userscompletion' => 0,
        'logs' => 0,
        'grade_histories' => 0,
        'comments' => 0,
        'xapistate' => 0,
    ];

    /**
     * @var array Backup settings of the content of a template. They are switched on only when the administration has
     * not locked them (QA-T0.1.0-002); a locked setting keeps the value of the administration.
     */
    private const CONTENT_SETTINGS = [
        'activities' => 1,
        'blocks' => 1,
        'files' => 1,
        'filters' => 1,
        'calendarevents' => 1,
        'questionbank' => 1,
        'groups' => 1,
        'competencies' => 1,
        'customfield' => 1,
        'contentbankcontent' => 1,
        'legacyfiles' => 1,
        'badges' => 1,
    ];

    /** @var string Name of the backup file in the file area. */
    public const FILENAME = 'template.mbz';

    /** @var int Default number of versions per template whose backup file is kept (setting keepversions). */
    public const DEFAULT_KEEPVERSIONS = 10;

    /**
     * Publish a course after checking the rights of the current person: publishing in the course, releasing in
     * every added, removed or released category.
     *
     * @param \stdClass $course Source course.
     * @param \stdClass $data Fields name, description, previewalt (null for a decorative image), categoryids (array,
     *     0 for all categories), includesub, status, changelog and optionally templateid (new version of this
     *     template) and idnumber.
     * @param int $previewdraftid Draft item id of the preview image, 0 to keep the current image.
     * @return \stdClass The template.
     */
    public static function publish(\stdClass $course, \stdClass $data, int $previewdraftid = 0): \stdClass {
        global $USER;
        access::require_publish($course);
        $template = null;
        if (!empty($data->templateid)) {
            $template = repository::get((int) $data->templateid);
        } else {
            $template = repository::get_by_course((int) $course->id);
        }
        if ($template && !access::can_manage_template($template)) {
            throw new \required_capability_exception(
                \context_course::instance((int) $course->id),
                access::CAP_MANAGE,
                'nopermissions',
                ''
            );
        }
        if ($template) {
            access::require_change($template);
        }
        // Releasing needs the right in every target category (QA-T0.1.0-001).
        $old = $template ? array_keys(repository::categories((int) $template->id)) : [];
        $new = isset($data->categoryids) ? (array) $data->categoryids : $old;
        $status = (string) ($data->status ?? ($template->status ?? repository::PUBLISHED));
        access::require_release_change($old, $new, $status);
        return self::store($course, $data, (int) $USER->id, $template, $previewdraftid);
    }

    /**
     * Create the version and store the template, without checking rights (installer of the starter templates).
     *
     * @param \stdClass $course Source course.
     * @param \stdClass $data Fields as in publish().
     * @param int $userid Person who creates the version.
     * @param \stdClass|null $template Existing template for a new version, null for a new template.
     * @param int $previewdraftid Draft item id of the preview image, 0 to keep the current image.
     * @return \stdClass The template.
     */
    public static function store(
        \stdClass $course,
        \stdClass $data,
        int $userid,
        ?\stdClass $template,
        int $previewdraftid = 0
    ): \stdClass {
        global $DB;
        $name = trim((string) ($data->name ?? ''));
        if ($name === '') {
            throw new \invalid_parameter_exception('The name of the template must not be empty.');
        }
        $status = (string) ($data->status ?? ($template->status ?? repository::PUBLISHED));
        if (!in_array($status, repository::STATUSES, true)) {
            throw new \invalid_parameter_exception('Unknown status.');
        }
        $idnumber = trim((string) ($data->idnumber ?? ($template->idnumber ?? '')));
        if (repository::idnumber_taken($idnumber, (int) ($template->id ?? 0))) {
            throw new \moodle_exception('idnumbertaken', 'local_ltqtemplates');
        }

        $backup = self::run_backup((int) $course->id, $userid);
        $now = compat::now();
        $syscontext = \context_system::instance();
        $events = [];
        try {
            $transaction = $DB->start_delegated_transaction();
            $isnew = $template === null;
            $previousstatus = $template->status ?? null;
            if ($isnew) {
                $template = (object) [
                    'uuid' => \core\uuid::generate(),
                    'idnumber' => $idnumber === '' ? null : $idnumber,
                    'name' => \core_text::substr($name, 0, 255),
                    'description' => (string) ($data->description ?? ''),
                    'descriptionformat' => FORMAT_PLAIN,
                    'previewalt' => self::alt_text($data),
                    'status' => repository::DRAFT,
                    'currentversion' => 0,
                    'sourcecourseid' => (int) $course->id,
                    'usermodified' => $userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];
                $template->id = $DB->insert_record(repository::TPL, $template);
            }
            $version = (int) $DB->get_field(repository::VER, 'COALESCE(MAX(version), 0)', ['tplid' => $template->id]) + 1;
            $counts = self::count_content((int) $course->id);
            $ver = (object) [
                'tplid' => $template->id,
                'version' => $version,
                'changelog' => (string) ($data->changelog ?? ''),
                'moodlerelease' => compat::moodle_release(),
                'sha256' => self::sha256($backup),
                'sectioncount' => $counts['sections'],
                'activitycount' => $counts['activities'],
                'userid' => $userid,
                'timecreated' => $now,
            ];
            $ver->id = $DB->insert_record(repository::VER, $ver);
            get_file_storage()->create_file_from_storedfile([
                'contextid' => $syscontext->id,
                'component' => repository::COMPONENT,
                'filearea' => repository::AREA_VERSION,
                'itemid' => $ver->id,
                'filepath' => '/',
                'filename' => self::FILENAME,
                // The person is recorded in the version record; the file carries no user reference (QA-T0.1.0-006).
                'userid' => null,
                'author' => null,
            ], $backup);

            $template->idnumber = $idnumber === '' ? null : $idnumber;
            $template->name = \core_text::substr($name, 0, 255);
            $template->description = (string) ($data->description ?? '');
            $template->descriptionformat = FORMAT_PLAIN;
            $template->previewalt = self::alt_text($data);
            $template->currentversion = $version;
            $template->sourcecourseid = (int) $course->id;
            $template->status = $status;
            $template->usermodified = $userid;
            $template->timemodified = $now;
            $DB->update_record(repository::TPL, $template);

            if (isset($data->categoryids)) {
                repository::set_categories((int) $template->id, (array) $data->categoryids, !empty($data->includesub));
            }
            if ($previewdraftid) {
                self::save_preview($previewdraftid, (int) $template->id);
            }
            self::prune_versions((int) $template->id);
            $transaction->allow_commit();
        } finally {
            $backup->delete();
        }

        $template = repository::get((int) $template->id);
        \local_ltqtemplates\event\template_version_created::create_from_template($template)->trigger();
        if ($status === repository::PUBLISHED && $previousstatus !== repository::PUBLISHED) {
            \local_ltqtemplates\event\template_published::create_from_template($template)->trigger();
        } else if ($status === repository::RETIRED && $previousstatus !== repository::RETIRED) {
            \local_ltqtemplates\event\template_retired::create_from_template($template)->trigger();
        }
        return $template;
    }

    /**
     * Save the preview image of a template from a draft area of the file manager. The image is stored without the
     * user reference and the author of the draft file, so that no file of the plugin points to a person
     * (QA-T0.1.0-006). An empty draft area removes the image.
     *
     * @param int $draftid Draft item id of the current person.
     * @param int $tplid Template id.
     * @return void
     */
    public static function save_preview(int $draftid, int $tplid): void {
        global $USER;
        $fs = get_file_storage();
        $syscontext = \context_system::instance();
        $usercontext = \context_user::instance((int) $USER->id);
        $drafts = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftid, 'id', false);
        $fs->delete_area_files($syscontext->id, repository::COMPONENT, repository::AREA_PREVIEW, $tplid);
        $options = self::preview_options();
        $extensions = array_map(fn($type) => ltrim($type, '.'), $options['accepted_types']);
        foreach ($drafts as $draft) {
            $extension = strtolower(pathinfo($draft->get_filename(), PATHINFO_EXTENSION));
            if (!in_array($extension, $extensions, true) || $draft->get_filesize() > $options['maxbytes']) {
                continue;
            }
            $fs->create_file_from_storedfile([
                'contextid' => $syscontext->id,
                'component' => repository::COMPONENT,
                'filearea' => repository::AREA_PREVIEW,
                'itemid' => $tplid,
                'filepath' => '/',
                'filename' => clean_param($draft->get_filename(), PARAM_FILE),
                'userid' => null,
                'author' => null,
                'source' => null,
            ], $draft);
            // The file manager allows one image.
            break;
        }
    }

    /**
     * Number of versions per template whose backup file is kept, from the setting keepversions; 0 keeps all.
     *
     * @return int
     */
    public static function keep_versions(): int {
        $value = get_config('local_ltqtemplates', 'keepversions');
        return $value === false || $value === '' ? self::DEFAULT_KEEPVERSIONS : max(0, (int) $value);
    }

    /**
     * Remove the backup files of old versions beyond the number of kept versions (QA-T0.1.0-008). The current
     * version is always kept. Version records that are named as origin of a course stay, so that the origin of the
     * course stays traceable; other old version records are removed.
     *
     * @param int $tplid Template id.
     * @return int Number of removed backup files.
     */
    public static function prune_versions(int $tplid): int {
        global $DB;
        $keep = self::keep_versions();
        if ($keep <= 0) {
            return 0;
        }
        $current = (int) $DB->get_field(repository::TPL, 'currentversion', ['id' => $tplid]);
        $versions = $DB->get_records(repository::VER, ['tplid' => $tplid], 'version DESC', 'id, version');
        $old = array_slice($versions, $keep, null, true);
        if (!$old) {
            return 0;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($old));
        $used = $DB->get_fieldset_select(repository::USE, 'DISTINCT verid', 'verid ' . $insql, $params);
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $removed = 0;
        foreach ($old as $version) {
            if ((int) $version->version === $current) {
                continue;
            }
            if (repository::version_file((int) $version->id)) {
                $fs->delete_area_files($contextid, repository::COMPONENT, repository::AREA_VERSION, (int) $version->id);
                $removed++;
            }
            if (!in_array((int) $version->id, array_map('intval', $used), true)) {
                $DB->delete_records(repository::VER, ['id' => $version->id]);
            }
        }
        return $removed;
    }

    /**
     * Content settings of the general backup that the administration has switched off and locked. A template then
     * contains no such content; the publish form names these settings.
     *
     * @return array Names of the settings, as shown in the backup settings of the core.
     */
    public static function locked_content_settings(): array {
        $result = [];
        foreach (array_keys(self::CONTENT_SETTINGS) as $name) {
            $config = 'backup_general_' . $name;
            if (get_config('backup', $config . '_locked') && !get_config('backup', $config)) {
                $key = 'general' . $name;
                $result[$name] = get_string_manager()->string_exists($key, 'backup') ? get_string($key, 'backup') : $name;
            }
        }
        return $result;
    }

    /**
     * Options of the file manager for the preview image.
     *
     * @return array
     */
    public static function preview_options(): array {
        return [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => 2 * 1024 * 1024,
            'accepted_types' => ['.png', '.jpg', '.jpeg', '.gif', '.webp'],
        ];
    }

    /**
     * Alternative text of the preview image from the form data; null marks the image as decorative.
     *
     * @param \stdClass $data Form data.
     * @return string|null
     */
    private static function alt_text(\stdClass $data): ?string {
        if (!empty($data->previewdecorative)) {
            return null;
        }
        $alt = trim((string) ($data->previewalt ?? ''));
        return $alt === '' ? null : \core_text::substr($alt, 0, 255);
    }

    /**
     * Number of sections (without the general section and without sections of subsections) and of activities
     * (without the announcements forum that the core creates in every course).
     *
     * @param int $courseid Course id.
     * @return array Keys sections and activities.
     */
    public static function count_content(int $courseid): array {
        global $DB;
        $sections = $DB->count_records_select(
            'course_sections',
            'course = :course AND section > 0 AND component IS NULL',
            ['course' => $courseid]
        );
        $sql = 'SELECT COUNT(1)
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
             LEFT JOIN {forum} f ON m.name = :forum AND f.id = cm.instance
                 WHERE cm.course = :course AND cm.deletioninprogress = 0 AND m.name <> :subsection
                       AND (f.id IS NULL OR f.type <> :news)';
        $activities = $DB->count_records_sql($sql, [
            'forum' => 'forum',
            'course' => $courseid,
            'subsection' => 'subsection',
            'news' => 'news',
        ]);
        return ['sections' => (int) $sections, 'activities' => (int) $activities];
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
     * Back up a course without user data with the Backup API of the core.
     *
     * The settings that carry user data are switched off, as the course copy of the core does, also when the
     * administration has changed and locked the defaults of the general backup. The content settings are switched on
     * only when they are not locked; a locked content setting keeps the value of the administration
     * (QA-T0.1.0-002).
     *
     * @param int $courseid Course id.
     * @param int $userid Person in whose name the backup runs.
     * @return \stored_file Backup file in the backup area of the core; the caller deletes it.
     */
    private static function run_backup(int $courseid, int $userid): \stored_file {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        \core_php_time_limit::raise();
        raise_memory_limit(MEMORY_EXTRA);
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
            foreach (self::USERDATA_SETTINGS as $name => $value) {
                if (!$plan->setting_exists($name)) {
                    continue;
                }
                $setting = $plan->get_setting($name);
                if ((int) $setting->get_value() !== $value) {
                    $setting->set_status(\backup_setting::NOT_LOCKED);
                    $setting->set_value($value);
                }
            }
            foreach (self::CONTENT_SETTINGS as $name => $value) {
                if (!$plan->setting_exists($name)) {
                    continue;
                }
                $setting = $plan->get_setting($name);
                if ((int) $setting->get_value() !== $value && $setting->get_status() == \backup_setting::NOT_LOCKED) {
                    $setting->set_value($value);
                }
            }
            $controller->execute_plan();
            $file = $controller->get_results()['backup_destination'] ?? null;
        } finally {
            $controller->destroy();
        }
        if (!$file instanceof \stored_file) {
            throw new \moodle_exception('backupfailed', 'local_ltqtemplates');
        }
        return $file;
    }
}
