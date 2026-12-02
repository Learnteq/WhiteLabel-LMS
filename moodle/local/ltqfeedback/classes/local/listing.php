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
 * One page of "My feedback" of a person: filter by course and period, pagination and formatting of the entries.
 *
 * Only the entries of the requested page are formatted: feedback texts with the filters of the instance (context
 * system, one filter set for all entries instead of one per activity) and with the links to embedded files of their
 * context, and the feedback files of assignments in one query for the page.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class listing {
    /** @var int Default page size (07, section 6.3). */
    public const PERPAGE_DEFAULT = 50;

    /** @var int Largest page size (07, section 6.3). */
    public const MAX_PERPAGE = 500;

    /** @var array Periods of the filter in days; 0 for all. */
    public const PERIODS = ['all' => 0, 'week' => 7, 'month' => 30, 'quarter' => 90, 'year' => 365];

    /**
     * Entries of a person for one page.
     *
     * @param int $userid Person.
     * @param int $courseid Course filter, 0 for all courses.
     * @param int $timefrom Start of the period (Unix time), 0 without start.
     * @param int $timeto End of the period (Unix time), 0 without end.
     * @param int $page Page, starting at 0.
     * @param int $perpage Entries per page.
     * @param bool $webservice Whether links to files are for a web service client (token in the link).
     * @return array With total (matching entries), newcount (new matching entries), lastseen (time or null),
     *         courses (id and name of all courses with entries) and items (formatted entries of the page).
     */
    public static function get(
        int $userid,
        int $courseid = 0,
        int $timefrom = 0,
        int $timeto = 0,
        int $page = 0,
        int $perpage = self::PERPAGE_DEFAULT,
        bool $webservice = false
    ): array {
        $entries = finder::get_entries($userid);
        $lastseen = seen::get($userid);

        $courses = [];
        foreach ($entries as $entry) {
            $courses[$entry['courseid']] = ['id' => $entry['courseid'], 'name' => $entry['coursename']];
        }
        \core_collator::asort_array_of_arrays_by_key($courses, 'name');

        $matching = array_values(array_filter($entries, function (array $entry) use ($courseid, $timefrom, $timeto): bool {
            return ($courseid === 0 || $entry['courseid'] === $courseid)
                && ($timefrom === 0 || $entry['time'] >= $timefrom)
                && ($timeto === 0 || $entry['time'] <= $timeto);
        }));
        $newcount = 0;
        foreach ($matching as $entry) {
            if (seen::is_new($entry['time'], $lastseen)) {
                $newcount++;
            }
        }
        $pageentries = array_slice($matching, $page * $perpage, $perpage);
        $files = self::load_files($pageentries, $webservice);

        $items = [];
        foreach ($pageentries as $entry) {
            $items[] = self::format_entry($entry, $lastseen, $files[$entry['id']] ?? [], $webservice);
        }
        return [
            'total' => count($matching),
            'newcount' => $newcount,
            'lastseen' => $lastseen,
            'courses' => array_values($courses),
            'items' => $items,
        ];
    }

    /**
     * Start of a period of the filter.
     *
     * @param string $period Key of PERIODS.
     * @param int $now Current time.
     * @return int Unix time, 0 for all.
     */
    public static function period_start(string $period, int $now): int {
        $days = self::PERIODS[$period] ?? 0;
        return $days ? $now - $days * DAYSECS : 0;
    }

    /**
     * Format one entry.
     *
     * @param array $entry Entry from finder.
     * @param int|null $lastseen Time of the last visit.
     * @param array $files Feedback files of the entry.
     * @param bool $webservice Whether links are for a web service client.
     * @return array
     */
    private static function format_entry(array $entry, ?int $lastseen, array $files, bool $webservice): array {
        $feedback = '';
        if ($entry['feedback'] !== '') {
            [$component, $filearea, $itemid] = $entry['feedbackarea'];
            $text = file_rewrite_pluginfile_urls(
                $entry['feedback'],
                $webservice ? 'webservice/pluginfile.php' : 'pluginfile.php',
                $entry['contextid'],
                $component,
                $filearea,
                $itemid
            );
            $feedback = format_text($text, $entry['feedbackformat'], [
                'context' => \context_system::instance(),
                'overflowdiv' => true,
            ]);
        }
        return [
            'id' => $entry['id'],
            'courseid' => $entry['courseid'],
            'coursename' => $entry['coursename'],
            'cmid' => $entry['cmid'],
            'modname' => $entry['modname'],
            'typename' => $entry['typename'],
            'name' => $entry['name'],
            'url' => $entry['url'],
            'grade' => $entry['gradetext'],
            'feedback' => $feedback,
            'files' => $files,
            'grader' => $entry['grader'],
            'time' => $entry['time'],
            'isnew' => seen::is_new($entry['time'], $lastseen),
        ];
    }

    /**
     * Feedback files of the assignments among entries, in one query.
     *
     * @param array[] $entries Entries of a page.
     * @param bool $webservice Whether links are for a web service client.
     * @return array Files per entry id, each with filename, url, filesize, mimetype and timemodified.
     */
    private static function load_files(array $entries, bool $webservice): array {
        global $DB;
        $owners = [];
        $components = [];
        $fileareas = [];
        $itemids = [];
        foreach ($entries as $entry) {
            foreach ($entry['fileplugins'] as $plugin) {
                [$component, $filearea] = finder::ASSIGN_FILE_AREAS[$plugin];
                $components[$component] = true;
                $fileareas[$filearea] = true;
                $itemids[$entry['assigngradeid']] = true;
                $owners[$entry['contextid'] . '/' . $component . '/' . $filearea . '/' . $entry['assigngradeid']] = $entry['id'];
            }
        }
        if (!$owners) {
            return [];
        }
        // A superset of the areas in one query; the exact areas are matched below.
        [$compsql, $params] = $DB->get_in_or_equal(array_keys($components), SQL_PARAMS_NAMED, 'comp');
        [$areasql, $areaparams] = $DB->get_in_or_equal(array_keys($fileareas), SQL_PARAMS_NAMED, 'area');
        [$itemsql, $itemparams] = $DB->get_in_or_equal(array_keys($itemids), SQL_PARAMS_NAMED, 'item');
        $sql = "SELECT f.id, f.contextid, f.component, f.filearea, f.itemid, f.filepath, f.filename, f.filesize,
                       f.mimetype, f.timemodified
                  FROM {files} f
                 WHERE f.component {$compsql} AND f.filearea {$areasql} AND f.itemid {$itemsql} AND f.filename <> '.'
              ORDER BY f.filepath, f.filename, f.id";
        $params += $areaparams + $itemparams;
        $result = [];
        foreach ($DB->get_records_sql($sql, $params) as $file) {
            $key = $file->contextid . '/' . $file->component . '/' . $file->filearea . '/' . $file->itemid;
            if (!isset($owners[$key])) {
                continue;
            }
            $url = $webservice
                ? \moodle_url::make_webservice_pluginfile_url(
                    $file->contextid,
                    $file->component,
                    $file->filearea,
                    $file->itemid,
                    $file->filepath,
                    $file->filename
                )
                : \moodle_url::make_pluginfile_url(
                    $file->contextid,
                    $file->component,
                    $file->filearea,
                    $file->itemid,
                    $file->filepath,
                    $file->filename,
                    true
                );
            $result[$owners[$key]][] = [
                'filename' => $file->filename,
                'url' => $url->out(false),
                'filesize' => (int) $file->filesize,
                'mimetype' => (string) $file->mimetype,
                'timemodified' => (int) $file->timemodified,
            ];
        }
        return $result;
    }
}
