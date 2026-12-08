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

namespace local_ltqbuilder\block;

use local_ltqbuilder\local\render\render_context;

/**
 * Block B06 Course cards: courses of a category or a selection, rendered per request.
 *
 * Only courses the viewer may see are listed (US-E13-002 AK4): hidden courses need moodle/course:viewhiddencourses,
 * and core_course_category::can_view_course_info() decides for every course. The block is never cached.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class courselist extends base {
    /** @var int Maximum number of courses. */
    public const MAX = 24;

    #[\Override]
    public function get_name(): string {
        return 'courselist';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'data';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/course';
    }

    #[\Override]
    public function is_dynamic(): bool {
        return true;
    }

    #[\Override]
    public function get_rules(): array {
        return ['R03', 'R04', 'R11'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['source'],
            'additionalProperties' => false,
            'properties' => [
                'heading' => ['type' => 'string', 'maxLength' => 120],
                'level' => ['type' => 'integer', 'minimum' => 2, 'maximum' => 5],
                'source' => ['enum' => ['category', 'selection']],
                'categoryid' => ['type' => 'integer', 'minimum' => 1],
                'recursive' => ['type' => 'boolean'],
                'courseids' => ['type' => 'array', 'maxItems' => self::MAX, 'uniqueItems' => true,
                    'items' => ['type' => 'integer', 'minimum' => 2]],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX],
                'showsummary' => ['type' => 'boolean'],
            ],
        ];
    }

    #[\Override]
    public function validate(\stdClass $props): array {
        if ($props->source === 'category' && empty($props->categoryid)) {
            return [['path' => '/categoryid', 'message' => 'A category is required for the source category.']];
        }
        if ($props->source === 'selection' && empty($props->courseids)) {
            return [['path' => '/courseids', 'message' => 'At least one course is required for the source selection.']];
        }
        return [];
    }

    /**
     * Levels of the block heading and of the course titles.
     *
     * @param \stdClass $props Properties.
     * @return int[]
     */
    private static function levels(\stdClass $props): array {
        $level = (int) ($props->level ?? 2);
        return [$level, trim((string) ($props->heading ?? '')) !== '' ? $level + 1 : $level];
    }

    /**
     * Courses the current user may see, in the order of the source.
     *
     * @param \stdClass $props Properties.
     * @return \stdClass[] Course records.
     */
    public static function visible_courses(\stdClass $props): array {
        global $DB;
        $limit = (int) ($props->limit ?? 6);
        $courses = [];
        if ($props->source === 'category') {
            $category = \core_course_category::get((int) ($props->categoryid ?? 0), IGNORE_MISSING);
            if ($category === null) {
                return [];
            }
            $list = $category->get_courses(['recursive' => !empty($props->recursive), 'sort' => ['sortorder' => 1],
                'limit' => self::MAX * 2]);
            foreach ($list as $course) {
                $courses[] = $DB->get_record('course', ['id' => $course->id]);
            }
        } else {
            $ids = array_values(array_filter(array_map('intval', $props->courseids ?? []), fn($id) => $id > SITEID));
            if ($ids) {
                $records = $DB->get_records_list('course', 'id', $ids);
                foreach ($ids as $id) {
                    if (isset($records[$id])) {
                        $courses[] = $records[$id];
                    }
                }
            }
        }
        $visible = [];
        foreach ($courses as $course) {
            if (!$course || (int) $course->id === SITEID) {
                continue;
            }
            $context = \context_course::instance($course->id, IGNORE_MISSING);
            if (!$context) {
                continue;
            }
            if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
                continue;
            }
            if (!\core_course_category::can_view_course_info($course)) {
                continue;
            }
            $visible[] = $course;
            if (count($visible) >= $limit) {
                break;
            }
        }
        return $visible;
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level, $itemlevel] = self::levels($props);
        $items = [];
        if ($context->sample !== null) {
            $items = $context->sample->courses($props);
        }
        foreach ($context->sample !== null ? [] : self::visible_courses($props) as $course) {
            $coursecontext = \context_course::instance($course->id);
            $summary = '';
            if (!empty($props->showsummary) && trim((string) $course->summary) !== '') {
                $summary = shorten_text(content_to_text(format_text(
                    $course->summary,
                    $course->summaryformat,
                    ['context' => $coursecontext]
                ), $course->summaryformat), 200);
            }
            $items[] = [
                'id' => (int) $course->id,
                'title' => format_string($course->fullname, true, ['context' => $coursecontext, 'escape' => false]),
                'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
                'summary' => $summary,
                'hidden' => !$course->visible,
            ];
        }
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'itemlevel' => $itemlevel,
            'items' => $items,
            'hasitems' => $items !== [],
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        [$level, $itemlevel] = self::levels($props);
        $headings = [];
        if (trim((string) ($props->heading ?? '')) !== '') {
            $headings[] = ['field' => '/level', 'level' => $level, 'text' => $props->heading];
        }
        $headings[] = ['field' => '/level', 'level' => $itemlevel, 'text' => '', 'dynamic' => true];
        return $headings;
    }
}
