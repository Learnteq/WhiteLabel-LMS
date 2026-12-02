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

namespace local_ltqassessment\local;

use local_ltqassessment\local\gradescheme\applier;
use local_ltqassessment\local\gradescheme\gradebook;
use local_ltqassessment\local\gradescheme\letters;
use local_ltqassessment\local\gradescheme\preview;
use local_ltqassessment\local\gradescheme\scheme;
use local_ltqassessment\local\gradescheme\snapshot;
use local_ltqassessment\local\gradescheme\wizard;
use local_ltqassessment\tests\assessment_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/assessment_testcase.php');

/**
 * Tests of the grade scheme assistant (US-E06-015): rules, preview, writing through the grades API and undo.
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(applier::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(gradebook::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(letters::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(preview::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(scheme::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(snapshot::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(wizard::class)]
final class gradescheme_test extends assessment_testcase {
    /**
     * A course with five graded activities: two for the expose, three for the term paper.
     *
     * @return array Course and items by name.
     */
    private function course_with_five(): array {
        return $this->create_course_with_items([
            'Expose' => 10,
            'Search log' => 15,
            'Draft' => 50,
            'Term paper' => 30,
            'Peer feedback' => 20,
        ]);
    }

    /**
     * Scheme with weighted categories 40 and 60 percent for the course of course_with_five().
     *
     * @param array $items Items by name.
     * @param float $first Weight of the first category.
     * @param float $second Weight of the second category.
     * @return scheme
     */
    private function weighted(array $items, float $first = 40, float $second = 60): scheme {
        return scheme::from_array([
            'type' => scheme::TYPE_WEIGHTED,
            'letters' => 'university',
            'categories' => [['name' => 'Expose part', 'weight' => $first], ['name' => 'Paper part', 'weight' => $second]],
            'assignment' => [
                $items['Expose']->id => 0,
                $items['Search log']->id => 0,
                $items['Draft']->id => 1,
                $items['Term paper']->id => 1,
                $items['Peer feedback']->id => 1,
            ],
        ]);
    }

    /**
     * Fixed grade letter schemes and the letter of a percentage.
     */
    public function test_letters(): void {
        $university = letters::boundaries('university');
        $this->assertCount(11, $university);
        $this->assertSame('1,7', letters::letter_for($university, 87.8));
        $this->assertSame('2,7', letters::letter_for($university, 71.6));
        $this->assertSame('5,0', letters::letter_for($university, 49.2));
        $this->assertSame('1,0', letters::letter_for($university, 100));
        $ihk = letters::boundaries('ihk');
        $this->assertSame('1', letters::letter_for($ihk, 92));
        $this->assertSame('6', letters::letter_for($ihk, 29.99));
        $points = letters::boundaries('points15');
        $this->assertCount(16, $points);
        $this->assertSame('15', letters::letter_for($points, 95));
        $this->assertSame('0', letters::letter_for($points, 0));
        $passfail = letters::boundaries('passfail', 60);
        $this->assertSame(get_string('letter_passed', 'local_ltqassessment'), letters::letter_for($passfail, 60));
        $this->assertSame(get_string('letter_failed', 'local_ltqassessment'), letters::letter_for($passfail, 59.9));
        $this->assertSame([], letters::boundaries(letters::KEEP));
    }

    /**
     * Weights that do not add up to 100 percent and a category without points block saving and name the category
     * (AK3); with weighted categories every activity needs a category.
     */
    public function test_validation_names_category(): void {
        [, $items] = $this->course_with_five();
        $list = (new gradebook((int) reset($items)->courseid))->get_items();

        $errors = $this->weighted($items, 40, 50)->validate($list);
        $this->assertArrayHasKey('weight_1', $errors);
        $this->assertStringContainsString('90', $errors['weight_1']);
        $this->assertStringContainsString('Paper part', $errors['weight_1']);

        $scheme = $this->weighted($items);
        $scheme->categories[] = ['name' => 'Empty part', 'weight' => 0];
        $errors = $scheme->validate($list);
        $this->assertArrayHasKey('weight_2', $errors);
        $this->assertStringContainsString('Empty part', $errors['weight_2']);

        $scheme = $this->weighted($items);
        unset($scheme->assignment[$items['Draft']->id]);
        $errors = $scheme->validate($list);
        $this->assertArrayHasKey('item_' . $items['Draft']->id, $errors);
        $this->assertStringContainsString('Draft', $errors['item_' . $items['Draft']->id]);

        $scheme = $this->weighted($items);
        $scheme->categories[1]['name'] = 'EXPOSE PART';
        $this->assertArrayHasKey('category_1', $scheme->validate($list, 'schema'));

        $this->assertSame([], $this->weighted($items)->validate($list));
    }

    /**
     * An invalid scheme changes nothing in the gradebook (AK3).
     */
    public function test_invalid_scheme_changes_nothing(): void {
        [$course, $items] = $this->course_with_five();
        $before = $this->structure((int) $course->id);
        $errors = applier::apply((int) $course->id, $this->weighted($items, 50, 60));
        $this->assertNotEmpty($errors);
        $this->assertSame($before, $this->structure((int) $course->id));
        $this->assertNull(snapshot::get((int) $course->id));
    }

    /**
     * Weighted categories: the core shows the same categories, aggregations and weights (AK1), and the final grade of
     * the preview differs by at most 0.01 points from the calculation of the core (AK2).
     */
    public function test_weighted_matches_core(): void {
        [$course, $items] = $this->course_with_five();
        $scheme = $this->weighted($items);
        $context = \context_course::instance($course->id);
        $gradebook = new gradebook((int) $course->id);
        $data = preview::build($gradebook, $scheme, $context);
        $this->assertCount(3, $data['rows']);
        $this->assertSame(0, $data['graded']);
        $this->assertStringContainsString('0.4 × 92 %', $data['rows'][0]['calculation']);
        $this->assertStringContainsString('= 87.80 %', $data['rows'][0]['calculation']);
        $this->assertSame('1,7', $data['rows'][0]['result']);
        $this->assertSame('2,7', $data['rows'][1]['result']);
        $this->assertSame('5,0', $data['rows'][2]['result']);

        $this->assertSame([], applier::apply((int) $course->id, $scheme));

        $top = \grade_category::fetch_course_category($course->id);
        $this->assertEquals(GRADE_AGGREGATE_WEIGHTED_MEAN, $top->aggregation);
        $categories = array_values(array_filter(
            \grade_category::fetch_all(['courseid' => $course->id]),
            fn($category) => (int) $category->parent === (int) $top->id
        ));
        $this->assertCount(2, $categories);
        $byname = [];
        foreach ($categories as $category) {
            $byname[$category->fullname] = $category;
            $this->assertEquals(GRADE_AGGREGATE_SUM, $category->aggregation);
        }
        $this->assertEquals(40, $byname['Expose part']->load_grade_item()->aggregationcoef);
        $this->assertEquals(60, $byname['Paper part']->load_grade_item()->aggregationcoef);
        foreach (['Expose', 'Search log'] as $name) {
            $this->assertEquals($byname['Expose part']->id, \grade_item::fetch(['id' => $items[$name]->id])->categoryid);
        }
        foreach (['Draft', 'Term paper', 'Peer feedback'] as $name) {
            $this->assertEquals($byname['Paper part']->id, \grade_item::fetch(['id' => $items[$name]->id])->categoryid);
        }
        $this->assertSame(letters::boundaries('university'), letters::get_own($context));
        $this->assertEquals(GRADE_DISPLAY_TYPE_REAL_LETTER, \grade_item::fetch_course_item($course->id)->display);

        // Three participants with exactly the results of the examples.
        $courseitem = \grade_item::fetch_course_item($course->id);
        foreach (preview::EXAMPLES as $number => $percents) {
            $user = $this->create_user_in($course);
            foreach (['Expose' => 0, 'Search log' => 0, 'Draft' => 1, 'Term paper' => 1, 'Peer feedback' => 1] as $name => $col) {
                $this->grade($items[$name], $user, $items[$name]->grademax * $percents[$col] / 100);
            }
            $columns = preview::columns($scheme, (new gradebook((int) $course->id))->get_items());
            $expected = preview::final_percent($scheme, $columns, [$percents[0], $percents[1]]);
            $core = $this->course_final($course, $user);
            $this->assertEqualsWithDelta($expected * $courseitem->grademax / 100, $core, 0.01, "Example {$number}");
        }
        $this->assertNotNull(snapshot::get((int) $course->id));
    }

    /**
     * The preview names the participants whose final grade would change; a scheme equal to the current one changes
     * nobody.
     */
    public function test_affected_participants(): void {
        [$course, $items] = $this->course_with_five();
        $context = \context_course::instance($course->id);
        $good = $this->create_user_in($course);
        $mixed = $this->create_user_in($course);
        $this->create_user_in($course);
        foreach ($items as $item) {
            $this->grade($item, $good, $item->grademax * 0.8);
        }
        // High on the small expose items, low on the term paper: the weights change the final grade.
        $this->grade($items['Expose'], $mixed, 10);
        $this->grade($items['Search log'], $mixed, 15);
        $this->grade($items['Draft'], $mixed, 10);
        grade_regrade_final_grades($course->id);

        $gradebook = new gradebook((int) $course->id);
        [$changed, $graded] = preview::affected($gradebook, $gradebook->current_scheme(), $context);
        $this->assertSame([0, 2], [$changed, $graded]);
        [$changed, $graded] = preview::affected($gradebook, $this->weighted($items), $context);
        $this->assertSame([1, 2], [$changed, $graded]);
    }

    /**
     * Sum of points with university grades, then undo: categories, parents, weights, display type and grade letters
     * return to the state before; the categories of the assistant are removed.
     */
    public function test_revert(): void {
        [$course, $items] = $this->course_with_five();
        $user = $this->create_user_in($course);
        foreach ($items as $item) {
            $this->grade($item, $user, $item->grademax / 2);
        }
        grade_regrade_final_grades($course->id);
        $before = $this->structure((int) $course->id);
        $final = $this->course_final($course, $user);

        $this->assertSame([], applier::apply((int) $course->id, $this->weighted($items, 70, 30)));
        $this->assertNotSame($before, $this->structure((int) $course->id));
        $this->assertTrue(applier::revert((int) $course->id));
        grade_regrade_final_grades($course->id);
        $this->assertSame($before, $this->structure((int) $course->id));
        $this->assertEqualsWithDelta($final, $this->course_final($course, $user), 0.00001);
        $this->assertNull(snapshot::get((int) $course->id));
        $this->assertFalse(applier::revert((int) $course->id));
    }

    /**
     * A self-test with the weight 0 (preset, US-E06-005 AK1) keeps the weight 0 when a scheme is applied, in a sum of
     * points and in weighted categories; the final grade does not change and the preview counts no change.
     */
    public function test_weight_zero_is_kept(): void {
        [$course, $items] = $this->create_course_with_items(['Exam' => 100, 'Self-test' => 10]);
        $user = $this->create_user_in($course);
        $this->grade($items['Exam'], $user, 50);
        $this->grade($items['Self-test'], $user, 10);
        $selftest = \grade_item::fetch(['id' => $items['Self-test']->id]);
        applier::set_weight_zero($selftest);
        $this->assertEqualsWithDelta(50, $this->course_final($course, $user), 0.00001);
        $gradebook = new gradebook((int) $course->id);
        $list = $gradebook->get_items();
        $this->assertTrue($list[(int) $selftest->id]->excluded);
        $this->assertFalse($list[(int) $items['Exam']->id]->excluded);

        $natural = scheme::from_array(['type' => scheme::TYPE_NATURAL, 'letters' => letters::KEEP, 'categories' => [],
            'assignment' => []]);
        $this->assertSame([scheme::NO_CATEGORY => 100.0], $natural->category_max($list));
        $this->assertSame([0, 1], preview::affected($gradebook, $natural, \context_course::instance($course->id)));
        $this->assertSame([], applier::apply((int) $course->id, $natural));
        $this->assertEqualsWithDelta(50, $this->course_final($course, $user), 0.00001);
        $this->assertEquals(100, \grade_item::fetch_course_item($course->id)->grademax);
        $selftest = \grade_item::fetch(['id' => $selftest->id]);
        $this->assertEquals(1, $selftest->weightoverride);
        $this->assertEquals(0, $selftest->aggregationcoef2);

        // Weighted: the self-test in the category of the exam and unassigned both keep the weight 0.
        foreach ([0, scheme::NO_CATEGORY] as $index) {
            $weighted = scheme::from_array([
                'type' => scheme::TYPE_WEIGHTED,
                'letters' => letters::KEEP,
                'categories' => [['name' => 'Exams', 'weight' => 100]],
                'assignment' => [$items['Exam']->id => 0, $selftest->id => $index],
            ]);
            $gradebook = new gradebook((int) $course->id);
            $this->assertSame([], $weighted->validate($gradebook->get_items()));
            $this->assertSame([], applier::apply((int) $course->id, $weighted));
            $this->assertEqualsWithDelta(50, $this->course_final($course, $user), 0.00001);
            $this->assertTrue((new gradebook((int) $course->id))->get_items()[(int) $selftest->id]->excluded);
            $this->assertTrue(applier::revert((int) $course->id));
        }
    }

    /**
     * The letter of a percentage just below a boundary is the lower one, compared without rounding as in the core.
     */
    public function test_letter_just_below_boundary(): void {
        $university = letters::boundaries('university');
        $this->assertSame('5,0', letters::letter_for($university, 49.999996));
        $this->assertSame('4,0', letters::letter_for($university, 50));
        $this->assertSame('1,0', letters::letter_for($university, 120));
        $this->assertSame('5,0', letters::letter_for($university, -5));
    }

    /**
     * The calculation text shows the weights with all decimals, so it adds up to the final grade.
     */
    public function test_calculation_text_factors(): void {
        $scheme = scheme::from_array(['type' => scheme::TYPE_WEIGHTED, 'categories' => [
            ['name' => 'A', 'weight' => 33.33], ['name' => 'B', 'weight' => 33.33], ['name' => 'C', 'weight' => 33.34],
        ], 'assignment' => []]);
        $columns = [['weight' => 33.33], ['weight' => 33.33], ['weight' => 33.34]];
        $text = preview::calculation_text($scheme, $columns, [92, 85, 88], 88.3334);
        $this->assertStringContainsString(format_float(0.3333, -1), $text);
        $this->assertStringContainsString(format_float(0.3334, -1), $text);
    }

    /**
     * Undo without the capability for grade letters restores the gradebook but keeps the grade letters.
     */
    public function test_revert_without_manageletters(): void {
        global $DB;
        [$course, $items] = $this->course_with_five();
        $context = \context_course::instance($course->id);
        $this->assertSame([], applier::apply((int) $course->id, $this->weighted($items)));
        $applied = letters::get_own($context);
        $this->assertSame(letters::boundaries('university'), $applied);
        $teacher = $this->create_user_in($course, 'editingteacher');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('moodle/grade:manageletters', CAP_PROHIBIT, $roleid, $context->id);
        $this->setUser($teacher);
        $this->assertFalse(has_capability('moodle/grade:manageletters', $context));
        $this->assertTrue(applier::letters_differ((int) $course->id, snapshot::get((int) $course->id)));

        $this->assertTrue(applier::revert((int) $course->id, false));
        $this->assertSame($applied, letters::get_own($context));
        $this->assertSame(GRADE_AGGREGATE_SUM, (int) \grade_category::fetch_course_category($course->id)->aggregation);
    }

    /**
     * The undo state is a file in the course context, not part of the configuration of the plugin, so the
     * configuration cache does not grow with the number of courses; it goes with the undo and with the course.
     */
    public function test_snapshot_storage(): void {
        $courses = [];
        for ($i = 0; $i < 20; $i++) {
            [$course] = $this->create_course_with_items(['Item' => 10]);
            $courses[] = $course;
            $this->assertSame([], applier::apply((int) $course->id, scheme::from_array(['type' => scheme::TYPE_NATURAL])));
        }
        $config = (array) get_config('local_ltqassessment');
        $this->assertSame([], array_filter(array_keys($config), fn($key) => str_starts_with($key, 'snapshot')));
        $fs = get_file_storage();
        $context = \context_course::instance($courses[0]->id);
        $this->assertTrue($fs->file_exists($context->id, snapshot::COMPONENT, snapshot::FILEAREA, 0, '/', snapshot::FILENAME));
        $this->assertNotNull(snapshot::get((int) $courses[0]->id));
        applier::revert((int) $courses[0]->id);
        $this->assertTrue($fs->is_area_empty($context->id, snapshot::COMPONENT, snapshot::FILEAREA));
        $contextid = \context_course::instance($courses[1]->id)->id;
        delete_course($courses[1], false);
        $this->assertTrue($fs->is_area_empty($contextid, snapshot::COMPONENT, snapshot::FILEAREA));
        $this->assertNull(snapshot::get((int) $courses[1]->id));
    }

    /**
     * Passed or failed: sum of points with the pass mark on the course total and the letters passed and failed.
     */
    public function test_passfail(): void {
        [$course, $items] = $this->course_with_five();
        $scheme = scheme::from_array([
            'type' => scheme::TYPE_PASSFAIL,
            'letters' => 'passfail',
            'passpercent' => 60,
            'categories' => [],
            'assignment' => [],
        ]);
        $this->assertSame([], applier::apply((int) $course->id, $scheme));
        grade_regrade_final_grades($course->id);
        $courseitem = \grade_item::fetch_course_item($course->id);
        $this->assertEquals(GRADE_AGGREGATE_SUM, \grade_category::fetch_course_category($course->id)->aggregation);
        $this->assertEqualsWithDelta(125 * 0.6, (float) $courseitem->gradepass, 0.00001);
        $own = letters::get_own(\context_course::instance($course->id));
        $this->assertSame(['60.00000', '0.00000'], array_keys($own));

        $gradebook = new gradebook((int) $course->id);
        $current = $gradebook->current_scheme();
        $this->assertSame(scheme::TYPE_PASSFAIL, $current->type);
        $this->assertEqualsWithDelta(60, $current->passpercent, 0.01);
    }

    /**
     * Inherit removes the own letters of the course; keep changes nothing.
     */
    public function test_letters_inherit_and_keep(): void {
        [$course, $items] = $this->course_with_five();
        $context = \context_course::instance($course->id);
        letters::set_own($context, letters::boundaries('ihk'));
        $natural = ['type' => scheme::TYPE_NATURAL, 'categories' => [], 'assignment' => []];
        $this->assertSame([], applier::apply((int) $course->id, scheme::from_array($natural + ['letters' => letters::KEEP])));
        $this->assertSame(letters::boundaries('ihk'), letters::get_own($context));
        $this->assertSame([], applier::apply((int) $course->id, scheme::from_array($natural + ['letters' => letters::INHERIT])));
        $this->assertNull(letters::get_own($context));
        $this->assertSame(grade_get_letters(\context_system::instance()), letters::effective($context, letters::KEEP));
    }

    /**
     * Two courses: a scheme and its undo state belong to one course only; deleting the course removes the state.
     */
    public function test_courses_are_separate(): void {
        [$first, $firstitems] = $this->course_with_five();
        [$second] = $this->course_with_five();
        $before = $this->structure((int) $second->id);
        $this->assertSame([], applier::apply((int) $first->id, $this->weighted($firstitems)));
        $this->assertSame($before, $this->structure((int) $second->id));
        $this->assertNotNull(snapshot::get((int) $first->id));
        $this->assertNull(snapshot::get((int) $second->id));
        delete_course($first, false);
        $this->assertNull(snapshot::get((int) $first->id));
    }

    /**
     * The assistant starts with the current gradebook; a course without graded activities is the empty state.
     */
    public function test_current_scheme_and_empty_course(): void {
        $course = $this->getDataGenerator()->create_course();
        $gradebook = new gradebook((int) $course->id);
        $this->assertSame([], $gradebook->get_items());
        $scheme = $gradebook->current_scheme();
        $this->assertSame(scheme::TYPE_NATURAL, $scheme->type);
        $this->assertArrayHasKey('items', $scheme->validate([]));
        $this->assertSame([0, 0], preview::affected($gradebook, $scheme, \context_course::instance($course->id)));

        [$course, $items] = $this->course_with_five();
        $this->assertSame([], applier::apply((int) $course->id, $this->weighted($items)));
        $current = (new gradebook((int) $course->id))->current_scheme();
        $this->assertSame(scheme::TYPE_WEIGHTED, $current->type);
        $this->assertSame(['Expose part', 'Paper part'], array_column($current->categories, 'name'));
        $this->assertEquals([40, 60], array_column($current->categories, 'weight'));
        $this->assertSame(1, $current->category_of((int) $items['Draft']->id));
    }

    /**
     * The input of the assistant is kept in the session per course.
     */
    public function test_wizard_state(): void {
        [$course, $items] = $this->course_with_five();
        $gradebook = new gradebook((int) $course->id);
        $this->assertSame(scheme::TYPE_NATURAL, wizard::get((int) $course->id, $gradebook)->type);
        wizard::set((int) $course->id, $this->weighted($items));
        $this->assertSame(scheme::TYPE_WEIGHTED, wizard::get((int) $course->id, $gradebook)->type);
        $this->assertSame(scheme::TYPE_NATURAL, wizard::get((int) $course->id + 1, $gradebook)->type);
        wizard::reset((int) $course->id);
        $this->assertSame(scheme::TYPE_NATURAL, wizard::get((int) $course->id, $gradebook)->type);
    }

    /**
     * Events with the course context; the core logs the changes of the grade letters as well.
     */
    public function test_events(): void {
        [$course, $items] = $this->course_with_five();
        $sink = $this->redirectEvents();
        applier::apply((int) $course->id, $this->weighted($items));
        applier::revert((int) $course->id);
        $events = $sink->get_events();
        $sink->close();
        $names = array_map(fn($event) => get_class($event), $events);
        $this->assertContains(\local_ltqassessment\event\gradescheme_applied::class, $names);
        $this->assertContains(\local_ltqassessment\event\gradescheme_reverted::class, $names);
        $this->assertContains(\core\event\grade_letter_created::class, $names);
        $this->assertContains(\core\event\grade_letter_deleted::class, $names);
        foreach ($events as $event) {
            if ($event instanceof \local_ltqassessment\event\gradescheme_applied) {
                $this->assertEquals(\context_course::instance($course->id)->id, $event->contextid);
                $this->assertSame('weighted', $event->other['type']);
                $this->assertSame(5, $event->other['items']);
                $this->assertInstanceOf(\moodle_url::class, $event->get_url());
                $this->assertNotEmpty($event->get_description());
            }
        }
    }
}
