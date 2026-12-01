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

/**
 * Example data of a starter site package for the preview before installation (US-E12-011).
 *
 * The data blocks show the categories, courses and events of the package instead of the data of the site. Ids are
 * the preview ids of {@see package::preview_ids()}.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sample {
    /** @var array Categories indexed by preview id, each with key, parent (preview id or 0), name, description. */
    private array $categories = [];

    /** @var array Courses indexed by preview id, each with fullname, summary, category (preview id). */
    private array $courses = [];

    /** @var \stdClass[] Events in the legacy format of the calendar API. */
    private array $events = [];

    /**
     * Constructor.
     *
     * @param package $package Package.
     * @param int|null $now Current time, for tests.
     */
    public function __construct(package $package, ?int $now = null) {
        $ids = $package->preview_ids();
        foreach ($package->manifest->categories as $category) {
            $this->categories[$ids['category:' . $category->key]] = (object) [
                'parent' => isset($category->parent) ? $ids['category:' . $category->parent] : 0,
                'name' => package::text($category->name),
                'description' => package::text($category->description ?? null),
            ];
        }
        foreach ($package->manifest->courses as $course) {
            $this->courses[$ids['course:' . $course->key]] = (object) [
                'fullname' => package::text($course->fullname),
                'summary' => package::text($course->summary),
                'category' => $ids['category:' . $course->category],
            ];
        }
        foreach ($package->manifest->events ?? [] as $i => $event) {
            $this->events[] = (object) [
                'id' => $i + 1,
                'name' => package::text($event->name),
                'timestart' => installer::event_time($event, $now ?? time()),
                'courseid' => SITEID,
                'location' => package::text($event->location ?? null),
                'eventtype' => 'site',
            ];
        }
    }

    /**
     * Number of courses in a category and its subcategories.
     *
     * @param int $id Preview id of the category.
     * @return int
     */
    private function count_courses(int $id): int {
        $count = count(array_filter($this->courses, fn($course) => $course->category === $id));
        foreach ($this->categories as $childid => $child) {
            if ($child->parent === $id) {
                $count += $this->count_courses($childid);
            }
        }
        return $count;
    }

    /**
     * Categories for the block category tiles.
     *
     * @param \stdClass $props Properties of the block.
     * @return \stdClass[] Entries with name, url, description, coursecount, hidden.
     */
    public function categories(\stdClass $props): array {
        if ($props->source === 'selection') {
            $ids = array_map('intval', $props->categoryids ?? []);
        } else {
            $parent = (int) ($props->parentid ?? 0);
            $ids = array_keys(array_filter($this->categories, fn($category) => $category->parent === $parent));
        }
        $result = [];
        foreach ($ids as $id) {
            if (!isset($this->categories[$id])) {
                continue;
            }
            $result[] = (object) [
                'name' => $this->categories[$id]->name,
                'url' => '#',
                'description' => shorten_text($this->categories[$id]->description, 200),
                'coursecount' => $this->count_courses($id),
                'hidden' => false,
            ];
        }
        return $result;
    }

    /**
     * Courses for the block course cards, as template items.
     *
     * @param \stdClass $props Properties of the block.
     * @return array[] Items with id, title, url, summary, hidden.
     */
    public function courses(\stdClass $props): array {
        $limit = (int) ($props->limit ?? 6);
        if ($props->source === 'selection') {
            $ids = array_map('intval', $props->courseids ?? []);
        } else {
            $category = (int) ($props->categoryid ?? 0);
            $categories = [$category];
            if (!empty($props->recursive)) {
                foreach ($this->categories as $id => $item) {
                    if (in_array($item->parent, $categories, true)) {
                        $categories[] = $id;
                    }
                }
            }
            $ids = array_keys(array_filter($this->courses, fn($course) => in_array($course->category, $categories, true)));
        }
        $items = [];
        foreach ($ids as $id) {
            if (!isset($this->courses[$id]) || count($items) >= $limit) {
                continue;
            }
            $items[] = [
                'id' => $id,
                'title' => $this->courses[$id]->fullname,
                'url' => '#',
                'summary' => empty($props->showsummary) ? '' : shorten_text($this->courses[$id]->summary, 200),
                'hidden' => false,
            ];
        }
        return $items;
    }

    /**
     * Events for the block events: the example events of the package for the site calendar, none for other sources.
     *
     * @param \stdClass $props Properties of the block.
     * @return \stdClass[]
     */
    public function events(\stdClass $props): array {
        if ($props->source !== 'site') {
            return [];
        }
        return array_slice($this->events, 0, (int) ($props->limit ?? 5));
    }

    /**
     * Courses of the package for the preview of a course page.
     *
     * @return \stdClass[] Courses with fullname, summary and the name of the category.
     */
    public function all_courses(): array {
        $result = [];
        foreach ($this->courses as $course) {
            $result[] = (object) [
                'fullname' => $course->fullname,
                'summary' => $course->summary,
                'category' => $this->categories[$course->category]->name,
            ];
        }
        return $result;
    }
}
