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
 * Write a grade scheme to the gradebook of a course and undo the last change, only through the grades API of the core
 * (grade_category, grade_item, grade letters), so the core page "Gradebook setup" shows the same categories,
 * aggregations and weights (US-E06-015 AK1).
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class applier {
    /** @var string Source of the changes in the history of the gradebook. */
    public const SOURCE = 'local_ltqassessment';

    /**
     * Apply a scheme. Nothing changes when the scheme is invalid (AK3).
     *
     * @param int $courseid Course id.
     * @param scheme $scheme Scheme.
     * @return array Errors (field name to message); empty when the scheme was applied.
     */
    public static function apply(int $courseid, scheme $scheme): array {
        global $DB;
        $context = \context_course::instance($courseid);
        $gradebook = new gradebook($courseid);
        $items = $gradebook->get_items();
        $errors = $scheme->validate($items);
        if ($errors) {
            return $errors;
        }
        $snapshot = snapshot::capture($gradebook, $context);
        $weighted = $scheme->type === scheme::TYPE_WEIGHTED;

        $transaction = $DB->start_delegated_transaction();
        $top = $gradebook->top;
        if ((int) $top->aggregation !== ($weighted ? GRADE_AGGREGATE_WEIGHTED_MEAN : GRADE_AGGREGATE_SUM)) {
            $top->aggregation = $weighted ? GRADE_AGGREGATE_WEIGHTED_MEAN : GRADE_AGGREGATE_SUM;
            $top->update(self::SOURCE);
        }

        // Categories of the scheme: an existing category below the course total with the same name, else a new one.
        $existing = [];
        foreach ($gradebook->get_top_level_categories() as $category) {
            $existing[\core_text::strtolower($category->get_name(false))] ??= $category;
        }
        $categoryids = [];
        $created = [];
        foreach ($scheme->categories as $index => $definition) {
            $category = $existing[\core_text::strtolower($definition['name'])] ?? null;
            if (!$category) {
                $category = new \grade_category(['courseid' => $courseid, 'fullname' => $definition['name']], false);
                $category->apply_default_settings();
                $category->apply_forced_settings();
                $category->aggregation = GRADE_AGGREGATE_SUM;
                $category->insert(self::SOURCE);
                $created[] = (int) $category->id;
            } else if ((int) $category->aggregation !== GRADE_AGGREGATE_SUM) {
                $category->aggregation = GRADE_AGGREGATE_SUM;
                $category->update(self::SOURCE);
            }
            $categoryids[$index] = (int) $category->id;
            self::set_weight($category->load_grade_item(), $weighted ? (float) $definition['weight'] : 0.0);
        }

        // Items: into their category or directly below the course total; weights and extra credit are reset. Items
        // with the weight 0 (a self-test) keep the weight 0 in their new category, so they still do not count.
        foreach ($items as $info) {
            $item = \grade_item::fetch(['id' => $info->id, 'courseid' => $courseid]);
            $index = $scheme->category_of($info->id);
            $parentid = $index === scheme::NO_CATEGORY ? (int) $top->id : $categoryids[$index];
            if ((int) $item->categoryid !== $parentid) {
                $item->set_parent($parentid, false);
            }
            if (!empty($info->excluded)) {
                self::set_weight_zero($item);
            } else {
                self::set_weight($item, 0.0);
            }
        }

        // Other entries directly below the course total (categories outside the scheme) do not count in weighted
        // categories and are no extra credit in a sum of points.
        foreach ($gradebook->get_top_level_categories() as $category) {
            if (!in_array((int) $category->id, $categoryids, true)) {
                self::set_weight($category->load_grade_item(), 0.0);
            }
        }

        $courseitem = \grade_item::fetch(['id' => $gradebook->get_course_item()->id]);
        if ($weighted) {
            // The weighted mean is shown on 100 points, so points and percent of the course total are the same.
            $courseitem->grademax = 100;
            $courseitem->grademin = 0;
        }
        if ($scheme->letters !== letters::KEEP && $scheme->letters !== letters::INHERIT) {
            $courseitem->display = GRADE_DISPLAY_TYPE_REAL_LETTER;
        }
        $courseitem->update(self::SOURCE);
        letters::apply($context, $scheme->letters, $scheme->passpercent);
        $transaction->allow_commit();

        grade_regrade_final_grades($courseid);
        if ($scheme->type === scheme::TYPE_PASSFAIL) {
            // The sum of points changes with the regrading; the pass mark follows the new highest grade.
            $courseitem = \grade_item::fetch(['id' => $courseitem->id]);
            $courseitem->gradepass = round((float) $courseitem->grademin
                + ((float) $courseitem->grademax - (float) $courseitem->grademin) * $scheme->passpercent / 100, 5);
            $courseitem->update(self::SOURCE);
        }

        $snapshot['created'] = $created;
        snapshot::store($courseid, $snapshot);
        \local_ltqassessment\event\gradescheme_applied::create([
            'context' => $context,
            'objectid' => (int) $top->id,
            'other' => [
                'type' => $scheme->type,
                'letters' => $scheme->letters,
                'categories' => count($scheme->categories),
                'items' => count($items),
            ],
        ])->trigger();
        return [];
    }

    /**
     * Undo the last change of the assistant: aggregations, parents, weights, pass mark, display type and grade letters
     * of the snapshot; categories that the assistant created are removed when they are empty again.
     *
     * Grade items and categories added after the change stay where they are. Changes made after the change on the
     * core pages "Gradebook setup" and "Grade letters" to the restored fields are overwritten; the confirmation says so.
     *
     * @param int $courseid Course id.
     * @param bool $letters Whether the grade letters are restored too; the caller passes false without the capability
     *        moodle/grade:manageletters, the letters then stay as they are.
     * @return bool Whether a snapshot was restored.
     */
    public static function revert(int $courseid, bool $letters = true): bool {
        global $CFG, $DB;
        require_once($CFG->libdir . '/gradelib.php');
        $snapshot = snapshot::get($courseid);
        if (!$snapshot) {
            return false;
        }
        $context = \context_course::instance($courseid);
        $transaction = $DB->start_delegated_transaction();
        $categories = \grade_category::fetch_all(['courseid' => $courseid]) ?: [];
        foreach ($categories as $category) {
            $stored = $snapshot['categories'][$category->id] ?? null;
            if ($stored !== null && (int) $category->aggregation !== (int) $stored['aggregation']) {
                $category->aggregation = (int) $stored['aggregation'];
                $category->update(self::SOURCE);
            }
        }
        foreach (\grade_item::fetch_all(['courseid' => $courseid]) ?: [] as $item) {
            $stored = $snapshot['items'][$item->id] ?? null;
            if ($stored === null) {
                continue;
            }
            if (
                !$item->is_course_item() && !$item->is_category_item() && (int) $item->categoryid !== $stored['categoryid']
                    && isset($categories[$stored['categoryid']])
            ) {
                $item->set_parent($stored['categoryid'], false);
            }
            $item->aggregationcoef = $stored['aggregationcoef'];
            $item->aggregationcoef2 = $stored['aggregationcoef2'];
            $item->weightoverride = $stored['weightoverride'];
            if ($item->is_course_item()) {
                $item->gradepass = (float) $snapshot['courseitem']['gradepass'];
                $item->grademax = (float) ($snapshot['courseitem']['grademax'] ?? $item->grademax);
                $item->grademin = (float) ($snapshot['courseitem']['grademin'] ?? $item->grademin);
                $item->display = (int) $snapshot['courseitem']['display'];
            }
            $item->update(self::SOURCE);
        }
        foreach ((array) $snapshot['created'] as $categoryid) {
            $category = \grade_category::fetch(['id' => (int) $categoryid, 'courseid' => $courseid]);
            if (
                $category && !\grade_item::fetch_all(['categoryid' => $category->id])
                    && !\grade_category::fetch_all(['parent' => $category->id])
            ) {
                $category->delete(self::SOURCE);
            }
        }
        if ($letters && self::letters_differ($courseid, $snapshot)) {
            letters::set_own($context, $snapshot['letters'] ?? null);
        }
        $transaction->allow_commit();
        grade_regrade_final_grades($courseid);
        snapshot::delete($courseid);
        \local_ltqassessment\event\gradescheme_reverted::create([
            'context' => $context,
            'objectid' => (int) \grade_category::fetch_course_category($courseid)->id,
            'other' => ['applied' => (int) $snapshot['time']],
        ])->trigger();
        return true;
    }

    /**
     * Whether the own grade letters of a course differ from those of a snapshot.
     *
     * @param int $courseid Course id.
     * @param array $snapshot Snapshot.
     * @return bool
     */
    public static function letters_differ(int $courseid, array $snapshot): bool {
        return ($snapshot['letters'] ?? null) !== letters::get_own(\context_course::instance($courseid));
    }

    /**
     * Give an item the weight 0 in its category: a weight override of 0 under Natural, a weight of 0 under weighted
     * mean of grades.
     *
     * @param \grade_item $item Grade item.
     * @return void
     */
    public static function set_weight_zero(\grade_item $item): void {
        $parent = \grade_category::fetch(['id' => $item->categoryid]);
        if ($parent && (int) $parent->aggregation === GRADE_AGGREGATE_SUM) {
            $item->weightoverride = 1;
            $item->aggregationcoef2 = 0;
            $item->aggregationcoef = 0;
        } else if ($parent && (int) $parent->aggregation === GRADE_AGGREGATE_WEIGHTED_MEAN) {
            $item->weightoverride = 0;
            $item->aggregationcoef2 = 0;
            $item->aggregationcoef = 0;
        } else {
            return;
        }
        $item->update(self::SOURCE);
    }

    /**
     * Set the weight of an item in its category and reset weight override and extra credit.
     *
     * @param \grade_item $item Grade item of an activity or category.
     * @param float $weight Weight, 0 for none.
     * @return void
     */
    private static function set_weight(\grade_item $item, float $weight): void {
        if ((float) $item->aggregationcoef === $weight && (int) $item->weightoverride === 0) {
            return;
        }
        $item->aggregationcoef = $weight;
        $item->aggregationcoef2 = 0;
        $item->weightoverride = 0;
        $item->update(self::SOURCE);
    }
}
