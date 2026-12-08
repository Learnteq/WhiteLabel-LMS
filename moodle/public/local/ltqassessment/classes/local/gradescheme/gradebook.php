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
 * Read view on the gradebook of a course for the assistant, through the grades API of the core.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gradebook {
    /** @var int Course id. */
    public readonly int $courseid;

    /** @var \grade_category Top category of the course. */
    public readonly \grade_category $top;

    /** @var \grade_item[] All grade items of the course, indexed by id. */
    private array $allitems;

    /** @var \grade_category[] All grade categories of the course, indexed by id. */
    private array $allcategories;

    /**
     * Load the gradebook of a course.
     *
     * @param int $courseid Course id.
     */
    public function __construct(int $courseid) {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $this->courseid = $courseid;
        $this->top = \grade_category::fetch_course_category($courseid);
        $this->allitems = \grade_item::fetch_all(['courseid' => $courseid]) ?: [];
        $this->allcategories = \grade_category::fetch_all(['courseid' => $courseid]) ?: [];
    }

    /**
     * Grade items that a scheme distributes: activities and manual items with points or a scale, in the order of the
     * gradebook. Course and category totals, outcomes and items without grade are left out.
     *
     * Items with the weight 0 in their category (for example a self-test from a preset, US-E06-005 AK1) are marked as
     * excluded: they do not count for the final grade and keep the weight 0 when a scheme is applied.
     *
     * @return \stdClass[] Indexed by item id, with id, name, max (points), grademin, categoryid, topcategoryid and
     *         excluded.
     */
    public function get_items(): array {
        $items = array_filter($this->allitems, fn(\grade_item $item) =>
            in_array($item->itemtype, ['mod', 'manual'], true)
            && in_array((int) $item->gradetype, [GRADE_TYPE_VALUE, GRADE_TYPE_SCALE], true)
            && empty($item->outcomeid));
        uasort($items, fn($a, $b) => ((int) $a->sortorder <=> (int) $b->sortorder) ?: ((int) $a->id <=> (int) $b->id));
        $result = [];
        foreach ($items as $item) {
            $result[(int) $item->id] = (object) [
                'id' => (int) $item->id,
                'name' => $item->get_name(false, false),
                'max' => (float) $item->grademax - (float) $item->grademin,
                'grademin' => (float) $item->grademin,
                'categoryid' => (int) $item->categoryid,
                'topcategoryid' => $this->top_level_category((int) $item->categoryid),
                'excluded' => $this->has_weight_zero($item),
            ];
        }
        return $result;
    }

    /**
     * Whether a grade item has the weight 0 in its category: a weight override of 0 under Natural, a weight of 0 under
     * weighted mean of grades (the core gives new items the weight 1 there).
     *
     * @param \grade_item $item Grade item.
     * @return bool
     */
    public function has_weight_zero(\grade_item $item): bool {
        $parent = $this->allcategories[(int) $item->categoryid] ?? null;
        if (!$parent) {
            return false;
        }
        if ((int) $parent->aggregation === GRADE_AGGREGATE_SUM) {
            return (int) $item->weightoverride === 1 && (float) $item->aggregationcoef2 == 0.0
                && (float) $item->aggregationcoef == 0.0;
        }
        if ((int) $parent->aggregation === GRADE_AGGREGATE_WEIGHTED_MEAN) {
            return (float) $item->aggregationcoef == 0.0;
        }
        return false;
    }

    /**
     * Categories directly below the top category, in the order of the gradebook.
     *
     * @return \grade_category[] Indexed by id.
     */
    public function get_top_level_categories(): array {
        $result = array_filter($this->allcategories, fn(\grade_category $category) =>
            (int) $category->parent === (int) $this->top->id);
        uasort($result, fn($a, $b) => ((int) $a->get_sortorder() <=> (int) $b->get_sortorder()) ?: ((int) $a->id <=> (int) $b->id));
        return $result;
    }

    /**
     * All grade items and all categories, for snapshots.
     *
     * @return array With the keys items and categories.
     */
    public function get_all(): array {
        return ['items' => $this->allitems, 'categories' => $this->allcategories];
    }

    /**
     * The course total item.
     *
     * @return \grade_item
     */
    public function get_course_item(): \grade_item {
        return $this->top->load_grade_item();
    }

    /**
     * Category directly below the top category that contains a category, the top category itself for items on top.
     *
     * @param int $categoryid Category id.
     * @return int
     */
    public function top_level_category(int $categoryid): int {
        $guard = 0;
        while (isset($this->allcategories[$categoryid]) && $guard++ < 100) {
            $parent = (int) $this->allcategories[$categoryid]->parent;
            if ($categoryid === (int) $this->top->id || $parent === (int) $this->top->id) {
                return $categoryid;
            }
            $categoryid = $parent;
        }
        return (int) $this->top->id;
    }

    /**
     * Scheme that describes the current gradebook, the start of the assistant. Natural stays the default (US-E06-015).
     *
     * @return scheme
     */
    public function current_scheme(): scheme {
        $type = scheme::TYPE_NATURAL;
        if ((int) $this->top->aggregation === GRADE_AGGREGATE_WEIGHTED_MEAN) {
            $type = scheme::TYPE_WEIGHTED;
        }
        $courseitem = $this->get_course_item();
        $passpercent = 50.0;
        $range = (float) $courseitem->grademax - (float) $courseitem->grademin;
        if ((float) $courseitem->gradepass > 0 && $range > 0) {
            $passpercent = round(((float) $courseitem->gradepass - (float) $courseitem->grademin) / $range * 100, 2);
            if ($type === scheme::TYPE_NATURAL) {
                $type = scheme::TYPE_PASSFAIL;
            }
        }
        $categories = [];
        $index = [];
        foreach ($this->get_top_level_categories() as $category) {
            if (count($categories) >= scheme::MAX_CATEGORIES) {
                break;
            }
            $weight = 0.0;
            if ($type === scheme::TYPE_WEIGHTED) {
                $weight = (float) $category->load_grade_item()->aggregationcoef;
            }
            $index[(int) $category->id] = count($categories);
            $categories[] = ['name' => $category->get_name(false), 'weight' => $weight];
        }
        $assignment = [];
        foreach ($this->get_items() as $item) {
            $assignment[$item->id] = $index[$item->topcategoryid] ?? scheme::NO_CATEGORY;
        }
        return scheme::from_array([
            'type' => $type,
            'letters' => letters::KEEP,
            'passpercent' => $passpercent,
            'categories' => $categories,
            'assignment' => $assignment,
        ]);
    }
}
