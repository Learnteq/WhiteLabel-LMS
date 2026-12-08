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

use local_ltqfeedback\tests\feedback_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/feedback_testcase.php');

/**
 * Tests of the listing: filters, pagination, marking of new entries and formatting.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(listing::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(seen::class)]
final class listing_test extends feedback_testcase {
    /**
     * Two courses with entries at different times.
     *
     * @return array Student, first course, second course.
     */
    private function two_courses(): array {
        $accounting = $this->create_course(['fullname' => 'Accounting']);
        $biology = $this->create_course(['fullname' => 'Biology']);
        $student = $this->create_user_in([$accounting, $biology]);
        foreach ([1, 3, 10, 40] as $days) {
            $item = $this->create_manual_item($accounting, "Accounting {$days}");
            $this->grade_manual($item, $student, 50, '', self::NOW - $days * DAYSECS);
        }
        foreach ([2, 20] as $days) {
            $item = $this->create_manual_item($biology, "Biology {$days}");
            $this->grade_manual($item, $student, 50, '', self::NOW - $days * DAYSECS);
        }
        return [$student, $accounting, $biology];
    }

    /**
     * Filter by course and period, and the courses for the course filter.
     */
    public function test_filters(): void {
        [$student, $accounting, $biology] = $this->two_courses();
        $all = listing::get((int) $student->id);
        $this->assertSame(6, $all['total']);
        $this->assertSame(
            ['Accounting 1', 'Biology 2', 'Accounting 3', 'Accounting 10', 'Biology 20', 'Accounting 40'],
            array_column($all['items'], 'name')
        );
        $this->assertSame([
            ['id' => (int) $accounting->id, 'name' => 'Accounting'],
            ['id' => (int) $biology->id, 'name' => 'Biology'],
        ], $all['courses']);

        $course = listing::get((int) $student->id, (int) $biology->id);
        $this->assertSame(['Biology 2', 'Biology 20'], array_column($course['items'], 'name'));
        $this->assertCount(2, $course['courses']);

        $week = listing::get((int) $student->id, 0, listing::period_start('week', self::NOW));
        $this->assertSame(['Accounting 1', 'Biology 2', 'Accounting 3'], array_column($week['items'], 'name'));
        $month = listing::get((int) $student->id, (int) $accounting->id, listing::period_start('month', self::NOW));
        $this->assertSame(['Accounting 1', 'Accounting 3', 'Accounting 10'], array_column($month['items'], 'name'));
        $range = listing::get((int) $student->id, 0, self::NOW - 25 * DAYSECS, self::NOW - 5 * DAYSECS);
        $this->assertSame(['Accounting 10', 'Biology 20'], array_column($range['items'], 'name'));

        $this->assertSame(0, listing::period_start('all', self::NOW));
        $this->assertSame(0, listing::period_start('unknown', self::NOW));
        $this->assertSame(self::NOW - 365 * DAYSECS, listing::period_start('year', self::NOW));
    }

    /**
     * Pages of the list.
     */
    public function test_pagination(): void {
        [$student] = $this->two_courses();
        $first = listing::get((int) $student->id, 0, 0, 0, 0, 4);
        $second = listing::get((int) $student->id, 0, 0, 0, 1, 4);
        $third = listing::get((int) $student->id, 0, 0, 0, 2, 4);
        $this->assertSame(6, $first['total']);
        $this->assertCount(4, $first['items']);
        $this->assertSame(['Biology 20', 'Accounting 40'], array_column($second['items'], 'name'));
        $this->assertSame([], $third['items']);
        $this->assertSame(6, $third['total']);
    }

    /**
     * Entries after the last visit are new (US-E06-007 AK2); before the first visit all entries are new.
     */
    public function test_new_entries(): void {
        [$student] = $this->two_courses();
        $first = listing::get((int) $student->id);
        $this->assertNull($first['lastseen']);
        $this->assertSame(6, $first['newcount']);
        $this->assertSame([true], array_values(array_unique(array_column($first['items'], 'isnew'))));

        seen::set((int) $student->id, self::NOW - 5 * DAYSECS);
        $later = listing::get((int) $student->id);
        $this->assertSame(self::NOW - 5 * DAYSECS, $later['lastseen']);
        $this->assertSame(3, $later['newcount']);
        $this->assertSame([true, true, true, false, false, false], array_column($later['items'], 'isnew'));

        $filtered = listing::get((int) $student->id, 0, 0, 0, 1, 2);
        $this->assertSame(3, $filtered['newcount']);
        $this->assertSame([true, false], array_column($filtered['items'], 'isnew'));

        $this->assertTrue(seen::is_new(10, null));
        $this->assertFalse(seen::is_new(10, 10));
        seen::delete((int) $student->id);
        $this->assertNull(seen::get((int) $student->id));
    }

    /**
     * Feedback is formatted and cleaned, embedded files link to their context, feedback files are listed as links.
     */
    public function test_formatting_and_files(): void {
        global $DB;
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $assign = $this->create_assign($course, 'Essay');
        $grade = $this->grade_assign($assign, $student, 75, '<p>Feedback</p>');
        // Feedback with an embedded file and a script, as the gradebook stores it.
        $DB->set_field(
            'grade_grades',
            'feedback',
            '<p>See <img src="@@PLUGINFILE@@/chart.png" alt="Chart"></p><script>alert(1)</script>',
            ['itemid' => $this->module_item('assign', (int) $assign->id)->id, 'userid' => $student->id]
        );
        $this->add_feedback_file($assign, $grade, 'annotated.pdf');
        $this->add_feedback_file($assign, $grade, 'notes.txt');

        $data = listing::get((int) $student->id);
        $item = $data['items'][0];
        $this->assertStringNotContainsString('<script', $item['feedback']);
        $this->assertStringContainsString('See', $item['feedback']);
        $this->assertStringNotContainsString('@@PLUGINFILE@@', $item['feedback']);
        $this->assertStringContainsString('/pluginfile.php/', $item['feedback']);
        $this->assertSame(['annotated.pdf', 'notes.txt'], array_column($item['files'], 'filename'));
        $contextid = \context_module::instance($assign->cmid)->id;
        $this->assertStringContainsString(
            "/pluginfile.php/{$contextid}/assignfeedback_file/feedback_files/{$grade->id}/annotated.pdf?forcedownload=1",
            $item['files'][0]['url']
        );

        $ws = listing::get((int) $student->id, 0, 0, 0, 0, 50, true);
        $this->assertStringContainsString('/webservice/pluginfile.php/', $ws['items'][0]['files'][0]['url']);
        $this->assertStringContainsString('/webservice/pluginfile.php/', $ws['items'][0]['feedback']);
    }

    /**
     * Without entries the listing is empty.
     */
    public function test_empty(): void {
        $student = $this->create_user_in([$this->create_course()]);
        $data = listing::get((int) $student->id);
        $this->assertSame(['total' => 0, 'newcount' => 0, 'lastseen' => null, 'courses' => [], 'items' => []], $data);
    }
}
