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
 * Block B07 Category tiles: course categories as a list of tiles, rendered per request.
 *
 * The source is a selection of categories or the subcategories of a category (0 for the top level). Only categories
 * the viewer may see are listed, checked by core_course_category on every request; the number of courses counts
 * the courses the viewer may see and is shown as text. One link per tile, named by the category name.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class categorytiles extends base {
    /** @var int Maximum number of tiles. */
    public const MAX = 24;

    #[\Override]
    public function get_name(): string {
        return 'categorytiles';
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
        return 'i/folder';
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
            'properties' => self::heading_properties() + [
                'source' => ['enum' => ['selection', 'children']],
                'categoryids' => ['type' => 'array', 'maxItems' => self::MAX, 'uniqueItems' => true,
                    'items' => ['type' => 'integer', 'minimum' => 1]],
                'parentid' => ['type' => 'integer', 'minimum' => 0],
                'showcount' => ['type' => 'boolean'],
                'showdescription' => ['type' => 'boolean'],
                'columns' => ['enum' => [2, 3, 4]],
            ],
        ];
    }

    #[\Override]
    public function validate(\stdClass $props): array {
        if ($props->source === 'selection' && empty($props->categoryids)) {
            return [['path' => '/categoryids', 'message' => 'At least one category is required for the source selection.']];
        }
        return [];
    }

    /**
     * Categories the current user may see, in the order of the source.
     *
     * @param \stdClass $props Properties.
     * @return \core_course_category[]
     */
    public static function visible_categories(\stdClass $props): array {
        $result = [];
        if ($props->source === 'selection') {
            foreach ($props->categoryids ?? [] as $id) {
                // Without the flag to return hidden categories, get() returns null for categories the user may not see.
                $category = \core_course_category::get((int) $id, IGNORE_MISSING);
                if ($category !== null && (int) $category->id !== 0) {
                    $result[] = $category;
                }
            }
        } else {
            $parent = \core_course_category::get((int) ($props->parentid ?? 0), IGNORE_MISSING);
            $result = $parent ? array_values($parent->get_children()) : [];
        }
        return array_slice($result, 0, self::MAX);
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level, $itemlevel] = self::heading_levels($props);
        $items = [];
        if ($context->sample !== null) {
            $categories = $context->sample->categories($props);
        } else {
            $categories = [];
            foreach (self::visible_categories($props) as $category) {
                $categorycontext = $category->get_context();
                $categories[] = (object) [
                    'name' => $category->get_formatted_name(),
                    'url' => (new \moodle_url('/course/index.php', ['categoryid' => $category->id]))->out(false),
                    'description' => empty($props->showdescription) ? '' : shorten_text(content_to_text(format_text(
                        (string) $category->description,
                        (int) $category->descriptionformat,
                        ['context' => $categorycontext]
                    ), FORMAT_HTML), 200),
                    'coursecount' => empty($props->showcount) ? 0 : $category->get_courses_count(),
                    'hidden' => !$category->visible,
                ];
            }
        }
        foreach ($categories as $category) {
            $items[] = [
                'title' => $category->name,
                'url' => $category->url,
                'description' => empty($props->showdescription) ? '' : (string) $category->description,
                'count' => empty($props->showcount) ? '' : get_string('coursecount', 'local_ltqbuilder', $category->coursecount),
                'hidden' => !empty($category->hidden),
            ];
        }
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'itemlevel' => $itemlevel,
            'columns' => (int) ($props->columns ?? 3),
            'items' => $items,
            'hasitems' => $items !== [],
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        [, $itemlevel] = self::heading_levels($props);
        $headings = self::block_heading($props);
        $headings[] = ['field' => '/level', 'level' => $itemlevel, 'text' => '', 'dynamic' => true];
        return $headings;
    }
}
