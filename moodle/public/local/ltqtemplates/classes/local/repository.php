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
 * Storage of templates, versions, category releases and origins (07, section 4.7).
 *
 * All reads of lists use a fixed number of queries, independent of the number of templates (performance budget of
 * the selection).
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class repository {
    /** @var string Table of the templates. */
    public const TPL = 'local_ltqtemplates_tpl';

    /** @var string Table of the versions. */
    public const VER = 'local_ltqtemplates_ver';

    /** @var string Table of the category releases. */
    public const CAT = 'local_ltqtemplates_cat';

    /** @var string Table of the origins of courses. */
    public const USE = 'local_ltqtemplates_use';

    /** @var string Status of a template that is not yet visible in the selection. */
    public const DRAFT = 'draft';

    /** @var string Status of a released template. */
    public const PUBLISHED = 'published';

    /** @var string Status of a template that was taken back. */
    public const RETIRED = 'retired';

    /** @var string[] Statuses of a template (07, section 3: documented enumeration). */
    public const STATUSES = [self::DRAFT, self::PUBLISHED, self::RETIRED];

    /** @var string File area of the backup files, item id is the id of the version. */
    public const AREA_VERSION = 'version';

    /** @var string File area of the preview images, item id is the id of the template. */
    public const AREA_PREVIEW = 'preview';

    /** @var string Component of the file areas. */
    public const COMPONENT = 'local_ltqtemplates';

    /**
     * A template.
     *
     * @param int $id Template id.
     * @param int $strictness MUST_EXIST or IGNORE_MISSING.
     * @return \stdClass|null
     */
    public static function get(int $id, int $strictness = MUST_EXIST): ?\stdClass {
        global $DB;
        $record = $DB->get_record(self::TPL, ['id' => $id], '*', $strictness);
        return $record ?: null;
    }

    /**
     * The template that was published from a course.
     *
     * @param int $courseid Course id.
     * @return \stdClass|null
     */
    public static function get_by_course(int $courseid): ?\stdClass {
        global $DB;
        $records = $DB->get_records(self::TPL, ['sourcecourseid' => $courseid], 'id DESC', '*', 0, 1);
        return $records ? reset($records) : null;
    }

    /**
     * The current version of a template.
     *
     * @param \stdClass $template Template.
     * @return \stdClass|null
     */
    public static function current_version(\stdClass $template): ?\stdClass {
        global $DB;
        if (empty($template->currentversion)) {
            return null;
        }
        return $DB->get_record(self::VER, ['tplid' => $template->id, 'version' => $template->currentversion]) ?: null;
    }

    /**
     * Versions of a template, newest first.
     *
     * @param int $tplid Template id.
     * @return array
     */
    public static function versions(int $tplid): array {
        global $DB;
        return $DB->get_records(self::VER, ['tplid' => $tplid], 'version DESC');
    }

    /**
     * Category releases of a template.
     *
     * @param int $tplid Template id.
     * @return array Records with categoryid and includesub, indexed by category id.
     */
    public static function categories(int $tplid): array {
        global $DB;
        $result = [];
        foreach ($DB->get_records(self::CAT, ['tplid' => $tplid], 'categoryid') as $record) {
            $result[(int) $record->categoryid] = $record;
        }
        return $result;
    }

    /**
     * Replace the category releases of a template.
     *
     * @param int $tplid Template id.
     * @param array $categoryids Category ids, 0 for all categories.
     * @param bool $includesub Release also for the subcategories.
     * @return void
     */
    public static function set_categories(int $tplid, array $categoryids, bool $includesub): void {
        global $DB;
        $categoryids = array_values(array_unique(array_map('intval', $categoryids)));
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records(self::CAT, ['tplid' => $tplid]);
        foreach ($categoryids as $categoryid) {
            if ($categoryid < 0) {
                continue;
            }
            $DB->insert_record(self::CAT, (object) [
                'tplid' => $tplid,
                'categoryid' => $categoryid,
                'includesub' => $includesub ? 1 : 0,
            ]);
        }
        $transaction->allow_commit();
    }

    /**
     * Whether an id number is used by another template.
     *
     * @param string $idnumber Id number.
     * @param int $exceptid Template that may use it.
     * @return bool
     */
    public static function idnumber_taken(string $idnumber, int $exceptid = 0): bool {
        global $DB;
        if ($idnumber === '') {
            return false;
        }
        return $DB->record_exists_select(self::TPL, 'idnumber = :idnumber AND id <> :id', [
            'idnumber' => $idnumber,
            'id' => $exceptid,
        ]);
    }

    /**
     * All templates with their current version, for the library. Two queries for any number of templates.
     *
     * @return array Template records with the fields sectioncount, activitycount and verid, and the field
     *     categories (array of category release records).
     */
    public static function all_with_versions(): array {
        global $DB;
        $sql = 'SELECT t.*, v.id AS verid, v.sectioncount, v.activitycount, v.timecreated AS versiontime
                  FROM {' . self::TPL . '} t
             LEFT JOIN {' . self::VER . '} v ON v.tplid = t.id AND v.version = t.currentversion
              ORDER BY t.name, t.id';
        $templates = $DB->get_records_sql($sql);
        foreach ($templates as $template) {
            $template->categories = [];
        }
        if ($templates) {
            foreach ($DB->get_records(self::CAT, null, 'categoryid') as $release) {
                if (isset($templates[$release->tplid])) {
                    $templates[$release->tplid]->categories[(int) $release->categoryid] = $release;
                }
            }
        }
        return $templates;
    }

    /**
     * Released templates with a version, with their category releases. Two queries for any number of templates.
     *
     * @return array Template records as in all_with_versions(), only with the status published.
     */
    public static function published(): array {
        global $DB;
        $sql = 'SELECT t.*, v.id AS verid, v.sectioncount, v.activitycount, v.timecreated AS versiontime
                  FROM {' . self::TPL . '} t
                  JOIN {' . self::VER . '} v ON v.tplid = t.id AND v.version = t.currentversion
                 WHERE t.status = :status
              ORDER BY t.name, t.id';
        $templates = $DB->get_records_sql($sql, ['status' => self::PUBLISHED]);
        foreach ($templates as $template) {
            $template->categories = [];
        }
        if ($templates) {
            $sql = 'SELECT c.*
                      FROM {' . self::CAT . '} c
                      JOIN {' . self::TPL . '} t ON t.id = c.tplid
                     WHERE t.status = :status';
            foreach ($DB->get_records_sql($sql, ['status' => self::PUBLISHED]) as $release) {
                if (isset($templates[$release->tplid])) {
                    $templates[$release->tplid]->categories[(int) $release->categoryid] = $release;
                }
            }
        }
        return $templates;
    }

    /**
     * Whether the category releases of a template cover a category.
     *
     * @param array $releases Release records of the template, indexed by category id.
     * @param \core_course_category $category Target category.
     * @return bool
     */
    public static function released_for(array $releases, \core_course_category $category): bool {
        if (isset($releases[0]) || isset($releases[$category->id])) {
            return true;
        }
        $parents = $category->get_parents();
        foreach ($parents as $parentid) {
            if (isset($releases[(int) $parentid]) && !empty($releases[(int) $parentid]->includesub)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Preview images of all templates, indexed by template id. One query for any number of templates.
     *
     * @return array
     */
    public static function preview_files(): array {
        $fs = get_file_storage();
        $files = $fs->get_area_files(
            \context_system::instance()->id,
            self::COMPONENT,
            self::AREA_PREVIEW,
            false,
            'itemid, filepath, filename',
            false
        );
        $result = [];
        foreach ($files as $file) {
            $result[(int) $file->get_itemid()] = $file;
        }
        return $result;
    }

    /**
     * URL of a preview image.
     *
     * @param \stored_file $file Preview image.
     * @return \moodle_url
     */
    public static function preview_url(\stored_file $file): \moodle_url {
        return \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            self::COMPONENT,
            self::AREA_PREVIEW,
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * Backup file of a version.
     *
     * @param int $verid Version id.
     * @return \stored_file|null
     */
    public static function version_file(int $verid): ?\stored_file {
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            self::COMPONENT,
            self::AREA_VERSION,
            $verid,
            'id',
            false
        );
        return $files ? reset($files) : null;
    }

    /**
     * Change the status of a template and trigger the events of the event catalogue.
     *
     * @param \stdClass $template Template.
     * @param string $status New status.
     * @return \stdClass The changed template.
     */
    public static function set_status(\stdClass $template, string $status): \stdClass {
        global $DB, $USER;
        if (!in_array($status, self::STATUSES, true)) {
            throw new \invalid_parameter_exception('Unknown status.');
        }
        if ($status === self::PUBLISHED && empty($template->currentversion)) {
            throw new \moodle_exception('noversion', 'local_ltqtemplates');
        }
        if ($template->status === $status) {
            return $template;
        }
        $template->status = $status;
        $template->usermodified = (int) $USER->id;
        $template->timemodified = compat::now();
        $DB->update_record(self::TPL, $template);
        if ($status === self::PUBLISHED) {
            \local_ltqtemplates\event\template_published::create_from_template($template)->trigger();
        } else if ($status === self::RETIRED) {
            \local_ltqtemplates\event\template_retired::create_from_template($template)->trigger();
        }
        return $template;
    }

    /**
     * Delete a template with its versions, releases and files. Courses created from it stay unchanged; their origin
     * records stay as long as the course exists (07, section 5).
     *
     * @param int $tplid Template id.
     * @return void
     */
    public static function delete(int $tplid): void {
        global $DB;
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $transaction = $DB->start_delegated_transaction();
        foreach ($DB->get_fieldset_select(self::VER, 'id', 'tplid = ?', [$tplid]) as $verid) {
            $fs->delete_area_files($contextid, self::COMPONENT, self::AREA_VERSION, (int) $verid);
        }
        $fs->delete_area_files($contextid, self::COMPONENT, self::AREA_PREVIEW, $tplid);
        $DB->delete_records(self::CAT, ['tplid' => $tplid]);
        $DB->delete_records(self::VER, ['tplid' => $tplid]);
        $DB->delete_records(self::TPL, ['id' => $tplid]);
        $transaction->allow_commit();
    }
}
