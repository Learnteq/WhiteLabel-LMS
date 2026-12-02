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
 * Display of grades as text, as the gradebook of the core shows them to participants.
 *
 * The display type and the decimals come from the grade item, else from the gradebook settings of the course, else from
 * the site, as in grade_item::get_displaytype() and grade_item::get_decimals(). Real values and percentages are
 * formatted by grade_format_gradevalue() of the core. Scales, gradebook settings and grade letters are read in one
 * query each for all courses, because the core reads them per grade item or per course (request caches only).
 * Letters follow grade_get_letters() (nearest context with letters: course, categories, site; else the default
 * letters) and grade_format_gradevalue_letter(), which are the same in Moodle 5.1 to 5.3.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class grade_display {
    /** @var array Display types made of parts, in the order of the core: first part, second part in brackets. */
    private const PARTS = [
        GRADE_DISPLAY_TYPE_REAL => ['real'],
        GRADE_DISPLAY_TYPE_PERCENTAGE => ['percentage'],
        GRADE_DISPLAY_TYPE_LETTER => ['letter'],
        GRADE_DISPLAY_TYPE_REAL_PERCENTAGE => ['real', 'percentage'],
        GRADE_DISPLAY_TYPE_REAL_LETTER => ['real', 'letter'],
        GRADE_DISPLAY_TYPE_LETTER_REAL => ['letter', 'real'],
        GRADE_DISPLAY_TYPE_LETTER_PERCENTAGE => ['letter', 'percentage'],
        GRADE_DISPLAY_TYPE_PERCENTAGE_LETTER => ['percentage', 'letter'],
        GRADE_DISPLAY_TYPE_PERCENTAGE_REAL => ['percentage', 'real'],
    ];

    /** @var \grade_scale[] Scales by id. */
    private array $scales = [];

    /** @var array Gradebook settings by course id and name. */
    private array $settings = [];

    /** @var array Grade letters by course id, boundary to letter, highest boundary first. */
    private array $letters = [];

    /**
     * Load scales, gradebook settings and grade letters for grades of several courses.
     *
     * @param array $candidates Pairs of grade record (from finder) and course module.
     * @param \stdClass[] $courses Courses by id.
     */
    public function __construct(array $candidates, array $courses) {
        global $DB;
        $scaleids = [];
        foreach ($candidates as [$record]) {
            if ((int) $record->gradetype === GRADE_TYPE_SCALE && !empty($record->scaleid)) {
                $scaleids[(int) $record->scaleid] = true;
            }
        }
        if ($scaleids) {
            foreach ($DB->get_records_list('scale', 'id', array_keys($scaleids)) as $id => $scale) {
                $object = new \grade_scale($scale, false);
                $object->load_items();
                $this->scales[(int) $id] = $object;
            }
        }
        $courseids = array_keys($courses);
        if (!$courseids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        $rows = $DB->get_records_select(
            'grade_settings',
            "courseid {$insql} AND name IN ('displaytype', 'decimalpoints')",
            $params,
            '',
            'id, courseid, name, value'
        );
        foreach ($rows as $row) {
            $this->settings[(int) $row->courseid][$row->name] = $row->value;
        }
        $this->load_letters($courses);
    }

    /**
     * Grade as text, empty without a grade or for grade items without grade (type none or text).
     *
     * @param \stdClass $record Grade record from finder (fields of grade_grades and grade_items).
     * @return string
     */
    public function format(\stdClass $record): string {
        global $CFG;
        if ($record->finalgrade === null) {
            return '';
        }
        $gradetype = (int) $record->gradetype;
        if ($gradetype !== GRADE_TYPE_VALUE && $gradetype !== GRADE_TYPE_SCALE) {
            return '';
        }
        $item = $this->grade_item($record);
        if ($gradetype === GRADE_TYPE_SCALE && empty($item->scale)) {
            return '';
        }
        $courseid = (int) $record->courseid;
        $displaytype = (int) $record->display !== GRADE_DISPLAY_TYPE_DEFAULT
            ? (int) $record->display
            : (int) ($this->settings[$courseid]['displaytype'] ?? $CFG->grade_displaytype);
        $decimals = $record->decimals !== null
            ? (int) $record->decimals
            : (int) ($this->settings[$courseid]['decimalpoints'] ?? $CFG->grade_decimalpoints);
        $parts = self::PARTS[$displaytype] ?? ['real'];
        $value = (float) $record->finalgrade;
        $texts = [];
        foreach ($parts as $part) {
            $texts[] = $this->format_part($part, $value, $item, $decimals);
        }
        if (count($texts) === 1) {
            if ($parts[0] === 'real' && $gradetype === GRADE_TYPE_VALUE) {
                return get_string('gradeoutof', 'local_ltqfeedback', [
                    'grade' => $texts[0],
                    'max' => grade_format_gradevalue((float) $item->grademax, $item, true, GRADE_DISPLAY_TYPE_REAL, $decimals),
                ]);
            }
            return $texts[0];
        }
        return $texts[0] . ' (' . $texts[1] . ')';
    }

    /**
     * One part of a grade display.
     *
     * @param string $part real, percentage or letter.
     * @param float $value Grade.
     * @param \grade_item $item Grade item.
     * @param int $decimals Decimals.
     * @return string
     */
    private function format_part(string $part, float $value, \grade_item $item, int $decimals): string {
        if ($part === 'letter') {
            return $this->format_letter($value, $item);
        }
        $type = $part === 'percentage' ? GRADE_DISPLAY_TYPE_PERCENTAGE : GRADE_DISPLAY_TYPE_REAL;
        return grade_format_gradevalue($value, $item, true, $type, $decimals);
    }

    /**
     * Grade letter of a grade, as grade_format_gradevalue_letter() of the core.
     *
     * @param float $value Grade.
     * @param \grade_item $item Grade item.
     * @return string
     */
    private function format_letter(float $value, \grade_item $item): string {
        global $CFG;
        $letters = $this->letters[(int) $item->courseid] ?? grade_get_letters(null);
        $value = \grade_grade::standardise_score($value, $item->grademin, $item->grademax, 0, 100);
        $value = bounded_number(0, $value, 100);
        $freeze = 'gradebook_calculations_freeze_' . $item->courseid;
        foreach ($letters as $boundary => $letter) {
            if (!property_exists($CFG, $freeze) || (int) $CFG->{$freeze} > 20160518) {
                $boundary = \grade_grade::standardise_score($boundary, 0, 100, 0, 100);
            }
            if ($value >= $boundary) {
                return format_string($letter);
            }
        }
        return '-';
    }

    /**
     * Grade item object of the core for a grade record, with the preloaded scale, without queries.
     *
     * @param \stdClass $record Grade record from finder.
     * @return \grade_item
     */
    private function grade_item(\stdClass $record): \grade_item {
        $item = new \grade_item([
            'id' => (int) $record->itemid,
            'courseid' => (int) $record->courseid,
            'itemtype' => $record->itemtype,
            'itemmodule' => $record->itemmodule,
            'iteminstance' => $record->iteminstance,
            'itemnumber' => $record->itemnumber,
            'itemname' => $record->itemname,
            'gradetype' => (int) $record->gradetype,
            'grademax' => (float) $record->grademax,
            'grademin' => (float) $record->grademin,
            'scaleid' => $record->scaleid,
            'display' => (int) $record->display,
            'decimals' => $record->decimals,
        ], false);
        if ((int) $record->gradetype === GRADE_TYPE_SCALE && isset($this->scales[(int) $record->scaleid])) {
            $item->scale = $this->scales[(int) $record->scaleid];
            $item->load_scale();
        }
        return $item;
    }

    /**
     * Load the grade letters of the courses and their categories in one query.
     *
     * @param \stdClass[] $courses Courses by id.
     * @return void
     */
    private function load_letters(array $courses): void {
        global $DB;
        $paths = [];
        $contextids = [];
        foreach (array_keys($courses) as $courseid) {
            $context = \context_course::instance($courseid);
            $ids = array_reverse(array_map('intval', explode('/', trim($context->path, '/'))));
            $paths[$courseid] = $ids;
            foreach ($ids as $id) {
                $contextids[$id] = true;
            }
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($contextids), SQL_PARAMS_NAMED, 'ctx');
        $rows = $DB->get_records_select(
            'grade_letters',
            "contextid {$insql}",
            $params,
            'contextid, lowerboundary DESC',
            'id, contextid, lowerboundary, letter'
        );
        $bycontext = [];
        foreach ($rows as $row) {
            $bycontext[(int) $row->contextid][(string) $row->lowerboundary] = $row->letter;
        }
        foreach ($paths as $courseid => $ids) {
            foreach ($ids as $id) {
                if (!empty($bycontext[$id])) {
                    $this->letters[$courseid] = $bycontext[$id];
                    break;
                }
            }
        }
    }
}
