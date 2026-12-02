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
 * Preview of the final grade of a scheme with three fictitious results (US-E06-015 AK2) and the number of
 * participants whose final grade would change.
 *
 * The calculation follows the core: in weighted categories the course total is the weighted mean of the category
 * percentages, every category is the sum of its points (Natural); without categories the course total is the sum of
 * the points. Only graded items count (setting "Aggregate only non-empty grades" of the core default).
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preview {
    /** @var array Percentages of the three examples, one per column (categories, then items without category). */
    public const EXAMPLES = [
        [92, 85, 88, 90, 80, 95, 75],
        [68, 74, 70, 65, 72, 60, 78],
        [45, 52, 40, 55, 48, 50, 42],
    ];

    /** @var float Difference in percentage points from which a final grade counts as changed. */
    public const CHANGE_TOLERANCE = 0.005;

    /**
     * Columns of the preview: the categories of the scheme and, for items without category, one more column.
     *
     * @param scheme $scheme Scheme.
     * @param \stdClass[] $items Items of gradebook::get_items().
     * @return array List of columns with index (category index or NO_CATEGORY), name and points.
     */
    public static function columns(scheme $scheme, array $items): array {
        $max = $scheme->category_max($items);
        $columns = [];
        foreach ($scheme->categories as $index => $category) {
            $columns[] = ['index' => $index, 'name' => $category['name'], 'points' => $max[$index],
                'weight' => (float) $category['weight']];
        }
        if ($max[scheme::NO_CATEGORY] > 0 && $scheme->type !== scheme::TYPE_WEIGHTED) {
            $columns[] = ['index' => scheme::NO_CATEGORY, 'name' => get_string('nocategory', 'local_ltqassessment'),
                'points' => $max[scheme::NO_CATEGORY], 'weight' => 0.0];
        }
        return $columns;
    }

    /**
     * Final percentage of a scheme for given percentages per column.
     *
     * @param scheme $scheme Scheme.
     * @param array $columns Columns of columns().
     * @param array $percents Percentage per column (same order); null for a column without grades.
     * @return float|null Final percentage, null without any grade.
     */
    public static function final_percent(scheme $scheme, array $columns, array $percents): ?float {
        $sum = 0.0;
        $total = 0.0;
        foreach ($columns as $position => $column) {
            $percent = $percents[$position] ?? null;
            if ($percent === null) {
                continue;
            }
            $factor = $scheme->type === scheme::TYPE_WEIGHTED ? $column['weight'] : $column['points'];
            if ($factor <= 0) {
                continue;
            }
            $sum += $factor * $percent;
            $total += $factor;
        }
        return $total > 0 ? $sum / $total : null;
    }

    /**
     * Calculation of one example as text, for example "0.40 × 92 % + 0.60 × 85 % = 87.8 %".
     *
     * @param scheme $scheme Scheme.
     * @param array $columns Columns of columns().
     * @param array $percents Percentage per column.
     * @param float $final Final percentage.
     * @return string
     */
    public static function calculation_text(scheme $scheme, array $columns, array $percents, float $final): string {
        $parts = [];
        $total = 0.0;
        foreach ($columns as $position => $column) {
            $percent = format_float($percents[$position], -1);
            if ($scheme->type === scheme::TYPE_WEIGHTED) {
                $parts[] = get_string('calc_weighted_part', 'local_ltqassessment', (object) [
                    'factor' => format_float($column['weight'] / 100, -1),
                    'percent' => $percent,
                ]);
            } else {
                $parts[] = get_string('calc_points_part', 'local_ltqassessment', (object) [
                    'percent' => $percent,
                    'points' => format_float($column['points'], -1),
                ]);
                $total += $column['points'];
            }
        }
        $a = (object) ['terms' => implode(' + ', $parts), 'final' => format_float($final, 2),
            'total' => format_float($total, -1)];
        return get_string(
            $scheme->type === scheme::TYPE_WEIGHTED ? 'calc_weighted' : 'calc_points',
            'local_ltqassessment',
            $a
        );
    }

    /**
     * Data of the preview for the template.
     *
     * @param gradebook $gradebook Gradebook of the course.
     * @param scheme $scheme Scheme.
     * @param \context_course $context Course context.
     * @return array
     */
    public static function build(gradebook $gradebook, scheme $scheme, \context_course $context): array {
        $items = $gradebook->get_items();
        $columns = self::columns($scheme, $items);
        $letterlist = letters::effective($context, $scheme->letters, $scheme->passpercent);
        $rows = [];
        foreach (self::EXAMPLES as $number => $values) {
            $percents = [];
            foreach ($columns as $position => $column) {
                $percents[$position] = (float) $values[$position % count($values)];
            }
            $final = (float) self::final_percent($scheme, $columns, $percents);
            $result = letters::letter_for($letterlist, $final);
            if ($scheme->type === scheme::TYPE_PASSFAIL) {
                // Compared without rounding, as the core compares the final grade with the pass mark.
                $passed = $final >= $scheme->passpercent;
                $status = get_string($passed ? 'letter_passed' : 'letter_failed', 'local_ltqassessment');
                $result = $result !== '' && $result !== $status ? $result . ' (' . $status . ')' : $status;
            }
            $rows[] = [
                'label' => get_string('example', 'local_ltqassessment', chr(ord('A') + $number)),
                'cells' => array_map(fn($percent) => ['value' => get_string(
                    'percentvalue',
                    'local_ltqassessment',
                    format_float($percent, -1)
                )], $percents),
                'calculation' => self::calculation_text($scheme, $columns, $percents, $final),
                'final' => get_string('percentvalue', 'local_ltqassessment', format_float($final, 2)),
                'result' => $result,
            ];
        }
        [$affected, $graded] = self::affected($gradebook, $scheme, $context);
        return [
            'columns' => array_map(fn($column) => [
                'name' => $column['name'],
                'detail' => $scheme->type === scheme::TYPE_WEIGHTED
                    ? get_string('weightvalue', 'local_ltqassessment', format_float($column['weight'], -1))
                    : get_string('pointsvalue', 'local_ltqassessment', format_float($column['points'], -1)),
            ], $columns),
            'rows' => $rows,
            'affected' => $affected,
            'graded' => $graded,
            'hasgrades' => $graded > 0,
        ];
    }

    /**
     * Number of enrolled participants whose final grade would change, and number of participants with grades.
     *
     * @param gradebook $gradebook Gradebook of the course.
     * @param scheme $scheme Scheme.
     * @param \context_course $context Course context.
     * @return int[] Changed and graded participants.
     */
    public static function affected(gradebook $gradebook, scheme $scheme, \context_course $context): array {
        global $DB;
        $items = $gradebook->get_items();
        if (!$items) {
            return [0, 0];
        }
        $courseitem = $gradebook->get_course_item();
        $columns = self::columns($scheme, $items);
        $positions = [];
        foreach ($columns as $position => $column) {
            $positions[$column['index']] = $position;
        }
        [$insql, $params] = $DB->get_in_or_equal(
            array_merge(array_keys($items), [(int) $courseitem->id]),
            SQL_PARAMS_NAMED,
            'item'
        );
        [$enrolsql, $enrolparams] = get_enrolled_sql($context, '', 0, false);
        $sql = "SELECT gg.id, gg.userid, gg.itemid, gg.finalgrade, gg.rawgrademax, gg.rawgrademin
                  FROM {grade_grades} gg
                  JOIN ($enrolsql) eu ON eu.id = gg.userid
                 WHERE gg.itemid $insql AND gg.finalgrade IS NOT NULL
              ORDER BY gg.userid";
        $users = [];
        $records = $DB->get_recordset_sql($sql, $params + $enrolparams);
        foreach ($records as $record) {
            $users[(int) $record->userid][(int) $record->itemid] = $record;
        }
        $records->close();

        $changed = 0;
        $graded = 0;
        foreach ($users as $grades) {
            $sums = array_fill(0, count($columns), null);
            $maxes = array_fill(0, count($columns), 0.0);
            foreach ($items as $item) {
                if (!isset($grades[$item->id]) || $item->max <= 0 || !empty($item->excluded)) {
                    continue;
                }
                $position = $positions[$scheme->category_of((int) $item->id)] ?? null;
                if ($position === null) {
                    continue;
                }
                $sums[$position] = (float) $sums[$position] + (float) $grades[$item->id]->finalgrade - $item->grademin;
                $maxes[$position] += $item->max;
            }
            $percents = [];
            foreach ($sums as $position => $sum) {
                $percents[$position] = $sum === null || $maxes[$position] <= 0 ? null : $sum / $maxes[$position] * 100;
            }
            $new = $scheme->type === scheme::TYPE_WEIGHTED
                ? self::final_percent($scheme, $columns, $percents)
                : self::points_percent($sums, $maxes);
            $current = null;
            if (isset($grades[$courseitem->id])) {
                $record = $grades[$courseitem->id];
                $max = (float) $record->rawgrademax;
                $min = (float) $record->rawgrademin;
                if ($max - $min <= 0) {
                    $max = (float) $courseitem->grademax;
                    $min = (float) $courseitem->grademin;
                }
                $current = $max - $min > 0 ? ((float) $record->finalgrade - $min) / ($max - $min) * 100 : null;
            }
            if ($new === null && $current === null) {
                continue;
            }
            $graded++;
            if ($new === null || $current === null || abs($new - $current) > self::CHANGE_TOLERANCE) {
                $changed++;
            }
        }
        return [$changed, $graded];
    }

    /**
     * Percentage of the sum of points over all graded columns.
     *
     * @param array $sums Points per column, null without grade.
     * @param array $maxes Highest points of the graded items per column.
     * @return float|null
     */
    private static function points_percent(array $sums, array $maxes): ?float {
        $sum = 0.0;
        $max = 0.0;
        foreach ($sums as $position => $value) {
            if ($value === null) {
                continue;
            }
            $sum += $value;
            $max += $maxes[$position];
        }
        return $max > 0 ? $sum / $max * 100 : null;
    }
}
