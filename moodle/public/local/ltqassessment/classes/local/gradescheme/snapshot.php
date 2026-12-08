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

namespace local_ltqassessment\local\gradescheme;

/**
 * State of a gradebook before the assistant changed it, so the last change can be undone.
 *
 * One snapshot per course is kept as a JSON file in the course context through the File API of the core (07: no own
 * tables). It is not kept in the configuration of the plugin, because the core loads the whole configuration of a
 * plugin into the configuration cache with every get_config() call, also in every settings form of assignments and
 * quizzes; the snapshots of all courses would grow that cache with the number of courses. The snapshot holds only the
 * structure of the gradebook (aggregations, parents, weights, range, pass mark and display type of the course total,
 * grade letters) and the time; no grades and no person. The core removes it with the course context and with the
 * plugin; the plugin removes it after an undo.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class snapshot {
    /** @var string Component of the file. */
    public const COMPONENT = 'local_ltqassessment';

    /** @var string File area of the file. */
    public const FILEAREA = 'snapshot';

    /** @var string Name of the file. */
    public const FILENAME = 'snapshot.json';

    /**
     * Capture the current state of the gradebook of a course.
     *
     * @param gradebook $gradebook Gradebook of the course.
     * @param \context_course $context Course context.
     * @return array
     */
    public static function capture(gradebook $gradebook, \context_course $context): array {
        $all = $gradebook->get_all();
        $items = [];
        foreach ($all['items'] as $item) {
            $items[(int) $item->id] = [
                'categoryid' => (int) $item->categoryid,
                'aggregationcoef' => (float) $item->aggregationcoef,
                'aggregationcoef2' => (float) $item->aggregationcoef2,
                'weightoverride' => (int) $item->weightoverride,
            ];
        }
        $categories = [];
        foreach ($all['categories'] as $category) {
            $categories[(int) $category->id] = [
                'parent' => (int) $category->parent,
                'aggregation' => (int) $category->aggregation,
            ];
        }
        $courseitem = $gradebook->get_course_item();
        return [
            'time' => \local_ltqassessment\local\compat::now(),
            'items' => $items,
            'categories' => $categories,
            'courseitem' => [
                'id' => (int) $courseitem->id,
                'gradepass' => (float) $courseitem->gradepass,
                'grademax' => (float) $courseitem->grademax,
                'grademin' => (float) $courseitem->grademin,
                'display' => (int) $courseitem->display,
            ],
            'letters' => letters::get_own($context),
            'created' => [],
        ];
    }

    /**
     * Store the snapshot of a course, replacing an older one.
     *
     * @param int $courseid Course id.
     * @param array $snapshot Snapshot.
     * @return void
     */
    public static function store(int $courseid, array $snapshot): void {
        $context = \context_course::instance($courseid);
        self::delete($courseid);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => self::COMPONENT,
            'filearea' => self::FILEAREA,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => self::FILENAME,
            'userid' => null,
        ], json_encode($snapshot, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Stored snapshot of a course.
     *
     * @param int $courseid Course id.
     * @return array|null
     */
    public static function get(int $courseid): ?array {
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$context) {
            return null;
        }
        $file = get_file_storage()->get_file($context->id, self::COMPONENT, self::FILEAREA, 0, '/', self::FILENAME);
        if (!$file) {
            return null;
        }
        $data = json_decode($file->get_content(), true);
        return is_array($data) && isset($data['items'], $data['categories'], $data['courseitem']) ? $data : null;
    }

    /**
     * Remove the snapshot of a course.
     *
     * @param int $courseid Course id.
     * @return void
     */
    public static function delete(int $courseid): void {
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if ($context) {
            get_file_storage()->delete_area_files($context->id, self::COMPONENT, self::FILEAREA);
        }
    }

    /**
     * Observer: remove the snapshot of a deleted course.
     *
     * @param \core\event\course_deleted $event Event.
     * @return void
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        // The core removes the files with the course context; this covers a context that is still there.
        get_file_storage()->delete_area_files((int) $event->contextid, self::COMPONENT, self::FILEAREA);
    }
}
