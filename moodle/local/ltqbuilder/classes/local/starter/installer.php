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

namespace local_ltqbuilder\local\starter;

use local_ltqbuilder\event\starter_installed;
use local_ltqbuilder\local\compat;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\persistent\page;
use local_ltqbuilder\persistent\starter;

/**
 * Installs a starter site package and removes its example content again (US-E12-007).
 *
 * Installation creates categories, empty course shells with a description, example events of the site calendar,
 * the builder pages of the package (published after the checks), menu entries and the brand colour of the token set.
 * Every object it creates or changes is listed in the manifest of the table local_ltqbuilder_starter. Removing the
 * example content deletes only these objects, and only as long as nobody added own content to them: courses with
 * activities or enrolments, categories with other courses or subcategories and pages edited after the installation
 * stay and are reported. Pages that existed before get their previous revision back.
 *
 * Only one starter site is installed at a time. Feature flags of the package are shown as hints and never switched.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class installer {
    /** @var string Format of the stored manifest. */
    public const FORMAT = 'ltq-starter-installed';

    /**
     * @var string[] Capabilities in the system context needed to install or remove a starter site. The installation
     *     creates categories, courses, site events and published pages and changes the site configuration (custom menu
     *     and brand colour), so moodle/site:config is part of it.
     */
    public const CAPABILITIES = ['moodle/category:manage', 'moodle/course:create', 'moodle/course:delete',
        'moodle/calendar:manageentries', 'moodle/site:config', 'local/ltqbuilder:managepages', 'local/ltqbuilder:publish'];

    /** @var int Seconds to wait for another installation or removal. */
    public const LOCK_TIMEOUT = 5;

    /**
     * The installed starter site, or null.
     *
     * @return starter|null
     */
    public static function installed(): ?starter {
        $records = starter::get_records([], 'id');
        return $records ? reset($records) : null;
    }

    /**
     * Check that a person holds every capability of CAPABILITIES in the system context.
     *
     * @param int $userid Person.
     * @return void
     * @throws \required_capability_exception for the first missing capability
     */
    public static function require_capabilities(int $userid): void {
        $context = \context_system::instance();
        foreach (self::CAPABILITIES as $capability) {
            if (!has_capability($capability, $context, $userid)) {
                throw new \required_capability_exception($context, $capability, 'nopermissions', '');
            }
        }
    }

    /**
     * Revisions of a page that the removal of the installed starter site restores: they are kept by the retention
     * while the starter site is installed.
     *
     * @param int $pageid Page id.
     * @return int[]
     */
    public static function kept_revisions(int $pageid): array {
        $starter = self::installed();
        if ($starter === null) {
            return [];
        }
        $data = json_decode((string) $starter->get('manifest'));
        $ids = [];
        foreach ((array) ($data->created->pages ?? []) as $item) {
            $item = (object) $item;
            if ((int) $item->pageid === $pageid) {
                $ids[] = (int) ($item->previouspublished ?? 0);
                $ids[] = (int) ($item->previousdraft ?? 0);
            }
        }
        return array_values(array_filter($ids));
    }

    /**
     * Run a change of the starter site while no other installation or removal runs.
     *
     * @param callable $callback Change.
     * @return mixed Result of the callback.
     * @throws \moodle_exception locktimeout
     */
    private static function exclusive(callable $callback): mixed {
        $lock = \core\lock\lock_config::get_lock_factory('local_ltqbuilder')->get_lock('starter', self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new \moodle_exception('locktimeout', 'local_ltqbuilder');
        }
        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }

    /**
     * Start of an example event: a number of days after the start of the current day, at the time of the package, in
     * the time zone of the current person.
     *
     * @param \stdClass $event Event of the manifest.
     * @param int $now Current time.
     * @return int
     */
    public static function event_time(\stdClass $event, int $now): int {
        [$hours, $minutes] = array_map('intval', explode(':', $event->time));
        $date = new \DateTime('@' . usergetmidnight($now));
        $date->setTimezone(\core_date::get_user_timezone_object());
        $date->modify('+' . (int) $event->days . ' days');
        $date->setTime($hours, $minutes);
        return $date->getTimestamp();
    }

    /**
     * Install a package.
     *
     * @param package $package Package.
     * @param int $userid Person who installs.
     * @param int|null $now Current time, for tests.
     * @return starter Record with the manifest of the created objects.
     * @throws \moodle_exception starterinstalled, documentinvalid, locked, locktimeout
     * @throws \required_capability_exception if the person may not install starter sites
     */
    public static function install(package $package, int $userid, ?int $now = null): starter {
        self::require_capabilities($userid);
        return self::exclusive(fn(): starter => self::install_locked($package, $userid, $now));
    }

    /**
     * Install a package while no other installation runs.
     *
     * @param package $package Package.
     * @param int $userid Person who installs.
     * @param int|null $now Current time, for tests.
     * @return starter
     */
    private static function install_locked(package $package, int $userid, ?int $now): starter {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/calendar/lib.php');
        if (self::installed() !== null) {
            throw new \moodle_exception('starterinstalled', 'local_ltqbuilder');
        }
        $now = $now ?? time();
        $start = microtime(true);
        $system = \context_system::instance();
        // Validate every page before anything is created.
        foreach ($package->manifest->pages as $entry) {
            page_manager::prepare($package->get_document($entry->key, $package->preview_ids()), $system);
        }
        $created = (object) ['categories' => [], 'courses' => [], 'events' => [], 'pages' => [], 'menu' => [],
            'brandcolour' => null];
        try {
            $ids = [];
            foreach ($package->manifest->categories as $item) {
                $category = \core_course_category::create((object) [
                    'name' => package::text($item->name),
                    'parent' => isset($item->parent) ? $ids['category:' . $item->parent] : 0,
                    'description' => isset($item->description) ? '<p>' . s(package::text($item->description)) . '</p>' : '',
                    'descriptionformat' => FORMAT_HTML,
                ]);
                $ids['category:' . $item->key] = (int) $category->id;
                $created->categories[] = ['key' => $item->key, 'id' => (int) $category->id];
            }
            foreach ($package->manifest->courses as $item) {
                $course = create_course((object) [
                    'fullname' => package::text($item->fullname),
                    'shortname' => self::unique_shortname($item->shortname),
                    'category' => $ids['category:' . $item->category],
                    'summary' => '<p>' . s(package::text($item->summary)) . '</p>',
                    'summaryformat' => FORMAT_HTML,
                    'visible' => 1,
                    'startdate' => usergetmidnight($now),
                ]);
                $ids['course:' . $item->key] = (int) $course->id;
                $created->courses[] = ['key' => $item->key, 'id' => (int) $course->id];
            }
            foreach ($package->manifest->events ?? [] as $item) {
                $event = \calendar_event::create((object) [
                    'name' => package::text($item->name),
                    'description' => isset($item->description) ? '<p>' . s(package::text($item->description)) . '</p>' : '',
                    'format' => FORMAT_HTML,
                    'eventtype' => 'site',
                    'courseid' => SITEID,
                    'userid' => $userid,
                    'timestart' => self::event_time($item, $now),
                    'timeduration' => (int) $item->minutes * MINSECS,
                    'location' => package::text($item->location ?? null),
                ], false);
                $created->events[] = ['key' => $item->key, 'id' => (int) $event->id];
            }
            foreach ($package->manifest->pages as $entry) {
                $created->pages[] = self::install_page($package, $entry, $ids, $userid);
            }
            $created->menu = self::add_menu($package);
            if (compat::has_theme_brand_colour()) {
                $previous = compat::get_theme_brand_colour();
                if (compat::set_theme_brand_colour($package->manifest->tokens->brandColour)) {
                    $created->brandcolour = ['previous' => $previous, 'set' => compat::get_theme_brand_colour()];
                }
            }
        } catch (\Throwable $e) {
            self::undo($created, $userid);
            throw $e;
        }
        $record = new starter(0, (object) [
            'starterkey' => $package->get_key(),
            'version' => $package->get_version(),
            'manifest' => json_encode([
                'format' => self::FORMAT,
                'package' => $package->manifest,
                'lang' => current_language(),
                'seconds' => round(microtime(true) - $start, 2),
                'created' => $created,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'installedat' => $now,
        ]);
        $record->create();
        starter_installed::create([
            'context' => $system,
            'objectid' => $record->get('id'),
            'other' => ['starterkey' => $record->get('starterkey'), 'version' => $record->get('version')],
        ])->trigger();
        return $record;
    }

    /**
     * Remove the example content of the installed starter site.
     *
     * @param starter $starter Installed starter site.
     * @param int $userid Person who removes.
     * @return array Keys deleted (number of deleted or restored objects) and kept (descriptions of objects that
     *     stay because they carry own content).
     * @throws \moodle_exception locktimeout
     * @throws \required_capability_exception if the person may not remove starter sites
     */
    public static function remove(starter $starter, int $userid): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/calendar/lib.php');
        self::require_capabilities($userid);
        return self::exclusive(function () use ($starter, $userid): array {
            if (!starter::record_exists((int) $starter->get('id'))) {
                return ['deleted' => 0, 'kept' => []];
            }
            $data = json_decode((string) $starter->get('manifest'));
            $report = self::undo($data->created ?? new \stdClass(), $userid);
            $starter->delete();
            return $report;
        });
    }

    /**
     * Seconds the installation took, from the stored manifest.
     *
     * @param starter $starter Installed starter site.
     * @return float
     */
    public static function seconds(starter $starter): float {
        $data = json_decode((string) $starter->get('manifest'));
        return (float) ($data->seconds ?? 0);
    }

    /**
     * Install one page: create it or add a revision to the existing page of the same kind, copy the media, publish.
     *
     * @param package $package Package.
     * @param \stdClass $entry Page entry of the manifest.
     * @param array $ids Ids by reference.
     * @param int $userid Person who installs.
     * @return array Created or changed objects of the page.
     */
    private static function install_page(package $package, \stdClass $entry, array $ids, int $userid): array {
        $context = \context_system::instance();
        $doc = $package->get_document($entry->key, $ids);
        $slug = $entry->slug ?? '';
        $page = page::get_record(['contextid' => $context->id, 'kind' => $entry->kind, 'slug' => $slug, 'lang' => '']);
        $result = ['key' => $entry->key, 'created' => $page === false, 'pageid' => 0, 'revisionid' => 0,
            'previouspublished' => null, 'previousdraft' => null, 'media' => []];
        if ($page) {
            $result['previouspublished'] = $page->get('publishedrevid');
            $result['previousdraft'] = $page->get('draftrevid');
        } else {
            $page = page_manager::create_page($context, $entry->kind, '', $doc, $userid, $slug);
        }
        $result['pageid'] = (int) $page->get('id');
        try {
            $result['media'] = self::copy_media($package, $page, $doc);
            $revision = page_manager::save_draft($page, $doc, $userid);
            $result['revisionid'] = (int) $revision->get('id');
            page_manager::publish($page, $userid, (int) $revision->get('id'));
            page_manager::release_lock($page, $userid);
        } catch (\Throwable $e) {
            // Undo this page here: it is not listed in the manifest yet.
            if ($result['created']) {
                page_manager::delete_page($page, $userid);
            } else {
                self::delete_working_files($page, $result['media']);
            }
            throw $e;
        }
        return $result;
    }

    /**
     * Copy the media a document uses into the working area of the page, unless a file with the same content exists.
     *
     * @param package $package Package.
     * @param page $page Page.
     * @param \stdClass $doc Document.
     * @return string[] Names of the copied files.
     * @throws \moodle_exception startermediaconflict if the page has another file with the same name.
     */
    private static function copy_media(package $package, page $page, \stdClass $doc): array {
        $fs = get_file_storage();
        $context = $page->get_context();
        $copied = [];
        $names = [];
        $walk = function (mixed $value) use (&$walk, &$names): void {
            if ($value instanceof \stdClass) {
                if (isset($value->file) && is_string($value->file)) {
                    $names[$value->file] = true;
                }
                $value = get_object_vars($value);
            }
            if (is_array($value)) {
                array_walk($value, $walk);
            }
        };
        $walk($doc);
        foreach (array_keys($names) as $name) {
            $path = $package->media_path($name);
            if ($path === null) {
                continue;
            }
            $existing = $fs->get_file($context->id, 'local_ltqbuilder', media::FILEAREA, (int) $page->get('id'), '/', $name);
            if ($existing) {
                if ($existing->get_contenthash() !== sha1_file($path)) {
                    throw new \moodle_exception('startermediaconflict', 'local_ltqbuilder', '', s($name));
                }
                continue;
            }
            $fs->create_file_from_pathname([
                'contextid' => $context->id,
                'component' => 'local_ltqbuilder',
                'filearea' => media::FILEAREA,
                'itemid' => (int) $page->get('id'),
                'filepath' => '/',
                'filename' => $name,
                'author' => null,
                'license' => 'cc0',
            ], $path);
            $copied[] = $name;
        }
        return $copied;
    }

    /**
     * Append the menu entries of the package to the custom menu of the site.
     *
     * @param package $package Package.
     * @return string[] Added lines.
     */
    private static function add_menu(package $package): array {
        global $CFG;
        $lines = preg_split("/\R/", trim((string) ($CFG->custommenuitems ?? ''))) ?: [];
        $lines = array_values(array_filter($lines, fn($line) => trim($line) !== ''));
        $added = [];
        foreach ($package->manifest->menu ?? [] as $item) {
            $line = str_replace('|', '', package::text($item->label)) . '|' . $item->url;
            if (!in_array($line, $lines, true)) {
                $lines[] = $line;
                $added[] = $line;
            }
        }
        if ($added) {
            set_config('custommenuitems', implode("\n", $lines));
        }
        return $added;
    }

    /**
     * Shortname that is not used yet, from the shortname of the package.
     *
     * @param string $shortname Shortname of the package.
     * @return string
     */
    private static function unique_shortname(string $shortname): string {
        global $DB;
        $candidate = $shortname;
        for ($i = 2; $DB->record_exists('course', ['shortname' => $candidate]); $i++) {
            $candidate = $shortname . '-' . $i;
        }
        return $candidate;
    }

    /**
     * Whether a course carries own content: activities other than the announcements forum, or enrolments.
     *
     * @param int $courseid Course id.
     * @return bool
     */
    public static function has_own_content(int $courseid): bool {
        global $DB;
        $modules = "SELECT COUNT(1)
                      FROM {course_modules} cm
                      JOIN {modules} m ON m.id = cm.module
                 LEFT JOIN {forum} f ON m.name = 'forum' AND f.id = cm.instance
                     WHERE cm.course = :course AND (m.name <> 'forum' OR f.type IS NULL OR f.type <> 'news')";
        if ($DB->count_records_sql($modules, ['course' => $courseid]) > 0) {
            return true;
        }
        $enrolments = "SELECT COUNT(1)
                         FROM {user_enrolments} ue
                         JOIN {enrol} e ON e.id = ue.enrolid
                        WHERE e.courseid = :course";
        return $DB->count_records_sql($enrolments, ['course' => $courseid]) > 0;
    }

    /**
     * Delete or restore the listed objects, newest first, and keep objects with own content.
     *
     * @param \stdClass $created Objects of the manifest (categories, courses, events, pages, menu, brandcolour).
     * @param int $userid Person who removes.
     * @return array Keys deleted and kept.
     */
    private static function undo(\stdClass $created, int $userid): array {
        global $CFG, $DB;
        $deleted = 0;
        $kept = [];
        foreach (array_reverse((array) ($created->pages ?? [])) as $item) {
            $item = (object) $item;
            $page = page::get_record(['id' => (int) $item->pageid]);
            if (!$page) {
                continue;
            }
            if ($item->revisionid && (int) $page->get('draftrevid') !== (int) $item->revisionid) {
                $kind = get_string('kind:' . $page->get('kind'), 'local_ltqbuilder');
                $kept[] = get_string('starterkeptpage', 'local_ltqbuilder', $kind);
                continue;
            }
            if (!empty($item->created)) {
                page_manager::delete_page($page, $userid);
            } else {
                self::restore_page($page, $item, $userid);
            }
            $deleted++;
        }
        foreach ((array) ($created->events ?? []) as $item) {
            $item = (object) $item;
            if ($DB->record_exists('event', ['id' => (int) $item->id])) {
                \calendar_event::load((int) $item->id)->delete();
                $deleted++;
            }
        }
        foreach ((array) ($created->courses ?? []) as $item) {
            $item = (object) $item;
            $course = $DB->get_record('course', ['id' => (int) $item->id]);
            if (!$course) {
                continue;
            }
            if (self::has_own_content((int) $course->id)) {
                $kept[] = get_string('starterkeptcourse', 'local_ltqbuilder', format_string($course->fullname));
                continue;
            }
            delete_course($course, false);
            $deleted++;
        }
        foreach (array_reverse((array) ($created->categories ?? [])) as $item) {
            $item = (object) $item;
            $category = \core_course_category::get((int) $item->id, IGNORE_MISSING, true);
            if ($category === null) {
                continue;
            }
            if ($category->has_children() || $category->has_courses()) {
                $kept[] = get_string('starterkeptcategory', 'local_ltqbuilder', $category->get_formatted_name());
                continue;
            }
            $category->delete_full(false);
            $deleted++;
        }
        if (!empty($created->menu)) {
            $remove = array_flip((array) $created->menu);
            $lines = preg_split("/\R/", (string) ($CFG->custommenuitems ?? '')) ?: [];
            $lines = array_filter($lines, fn($line) => !isset($remove[$line]));
            set_config('custommenuitems', implode("\n", $lines));
        }
        if (!empty($created->brandcolour)) {
            $colour = (object) $created->brandcolour;
            if (compat::get_theme_brand_colour() === $colour->set) {
                compat::set_theme_brand_colour((string) $colour->previous);
            }
        }
        return ['deleted' => $deleted, 'kept' => $kept];
    }

    /**
     * Give a page that existed before the installation its previous state back and remove the copied media.
     *
     * @param page $page Page.
     * @param \stdClass $item Page entry of the manifest.
     * @param int $userid Person who removes.
     * @return void
     */
    private static function restore_page(page $page, \stdClass $item, int $userid): void {
        if (!empty($item->previouspublished)) {
            $revision = page_manager::restore($page, (int) $item->previouspublished, $userid);
            page_manager::publish($page, $userid, (int) $revision->get('id'));
            if (!empty($item->previousdraft) && (int) $item->previousdraft !== (int) $item->previouspublished) {
                // The unpublished draft from before the installation becomes the current draft again.
                page_manager::restore($page, (int) $item->previousdraft, $userid);
            }
        } else {
            if (!empty($item->previousdraft)) {
                page_manager::restore($page, (int) $item->previousdraft, $userid);
            }
            page_manager::withdraw($page, $userid);
        }
        self::delete_working_files($page, (array) ($item->media ?? []));
        page_manager::release_lock($page, $userid);
    }

    /**
     * Delete files the installation copied into the working area of a page.
     *
     * @param page $page Page.
     * @param string[] $names File names.
     * @return void
     */
    private static function delete_working_files(page $page, array $names): void {
        $fs = get_file_storage();
        foreach ($names as $name) {
            $file = $fs->get_file(
                $page->get_context()->id,
                'local_ltqbuilder',
                media::FILEAREA,
                (int) $page->get('id'),
                '/',
                (string) $name
            );
            if ($file) {
                $file->delete();
            }
        }
    }
}
