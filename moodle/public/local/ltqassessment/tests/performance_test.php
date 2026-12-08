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

namespace local_ltqassessment;

use local_ltqassessment\local\gradescheme\gradebook;
use local_ltqassessment\local\gradescheme\preview;
use local_ltqassessment\local\gradescheme\scheme;
use local_ltqassessment\local\presets\form_integration;
use local_ltqassessment\tests\assessment_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/assessment_testcase.php');

/**
 * Performance budget: the number of queries of the assistant does not grow with the size of the course, and the
 * presets in the settings form do not grow with the number of courses of the instance.
 *
 * A course with 30 grade items and 100 graded participants needs no more queries for gradebook and preview than a
 * course with 5 items and 10 participants. With the environment variable LOCAL_LTQASSESSMENT_PERF set, the test prints
 * the numbers.
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(preview::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(gradebook::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(form_integration::class)]
final class performance_test extends assessment_testcase {
    /**
     * Queries and time of a call.
     *
     * @param callable $call Call.
     * @return array Queries and milliseconds.
     */
    private function measure(callable $call): array {
        global $DB;
        $queries = $DB->perf_get_queries();
        $start = microtime(true);
        $call();
        return [$DB->perf_get_queries() - $queries, (microtime(true) - $start) * 1000];
    }

    /**
     * Course with items in two weighted categories and graded participants, and its scheme.
     *
     * @param int $itemcount Number of grade items.
     * @param int $usercount Number of participants.
     * @return array Course and scheme.
     */
    private function setup_course(int $itemcount, int $usercount): array {
        global $DB;
        $names = [];
        for ($i = 0; $i < $itemcount; $i++) {
            $names['Item ' . $i] = 10 + $i;
        }
        [$course, $items] = $this->create_course_with_items($names);
        $assignment = [];
        $i = 0;
        foreach ($items as $item) {
            $assignment[$item->id] = $i++ % 2;
        }
        $context = \context_course::instance($course->id);
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        for ($u = 0; $u < $usercount; $u++) {
            $user = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, $studentrole);
            foreach ($items as $item) {
                $this->grade($item, $user, ($u * 7 + $item->id) % ((int) $item->grademax + 1));
            }
        }
        grade_regrade_final_grades($course->id);
        $scheme = scheme::from_array([
            'type' => scheme::TYPE_WEIGHTED,
            'letters' => 'university',
            'categories' => [['name' => 'A', 'weight' => 30], ['name' => 'B', 'weight' => 70]],
            'assignment' => $assignment,
        ]);
        $this->assertSame([], $scheme->validate((new gradebook((int) $course->id))->get_items()));
        return [$course, $scheme, $context];
    }

    /**
     * Gradebook and preview need a fixed number of queries.
     */
    public function test_preview_queries_do_not_grow(): void {
        $results = [];
        foreach (['small' => [5, 10], 'large' => [30, 100]] as $key => [$itemcount, $usercount]) {
            [$course, $scheme, $context] = $this->setup_course($itemcount, $usercount);
            // Fill the caches of the core (grade letters, contexts) as on a running site.
            preview::build(new gradebook((int) $course->id), $scheme, $context);
            $data = null;
            [$queries, $ms] = $this->measure(function () use ($course, $scheme, $context, &$data) {
                $data = preview::build(new gradebook((int) $course->id), $scheme, $context);
            });
            $results[$key] = ['queries' => $queries, 'time' => $ms, 'graded' => $data['graded'],
                'items' => $itemcount];
        }
        $this->assertSame(10, $results['small']['graded']);
        $this->assertSame(100, $results['large']['graded']);
        $this->assertLessThanOrEqual($results['small']['queries'], $results['large']['queries']);
        // Fixed budget: course category, grade items, grade categories, course total, enrolled grades.
        $this->assertLessThanOrEqual(10, $results['large']['queries']);
        $this->report('preview', $results);
    }

    /**
     * The presets of the settings form need the same queries with 1 and with 30 courses on the instance.
     */
    public function test_presets_queries_do_not_grow_with_courses(): void {
        $results = [];
        $courses = [];
        foreach (['small' => 1, 'large' => 30] as $key => $count) {
            while (count($courses) < $count) {
                $courses[] = $this->getDataGenerator()->create_course();
            }
            $course = end($courses);
            $form = $this->form($course);
            form_integration::available_presets($form);
            [$queries, $ms] = $this->measure(fn() => form_integration::available_presets($form));
            $results[$key] = ['queries' => $queries, 'time' => $ms, 'graded' => 0, 'items' => $count];
        }
        $this->assertLessThanOrEqual($results['small']['queries'], $results['large']['queries']);
        $this->assertLessThanOrEqual(2, $results['large']['queries']);
        $this->report('presets', $results);
    }

    /**
     * Settings form of a new assignment.
     *
     * @param \stdClass $course Course.
     * @return \moodleform_mod
     */
    private function form(\stdClass $course): \moodleform_mod {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/assign/mod_form.php');
        [, , , , $data] = prepare_new_moduleinfo_data($course, 'assign', 0);
        $PAGE = new \moodle_page();
        $PAGE->set_course($course);
        return new \mod_assign_mod_form($data, 0, null, $course);
    }

    /**
     * Print the measurements when asked for.
     *
     * @param string $label Name of the measurement.
     * @param array $results Results per set.
     * @return void
     */
    private function report(string $label, array $results): void {
        if (!getenv('LOCAL_LTQASSESSMENT_PERF')) {
            return;
        }
        foreach ($results as $key => $result) {
            fwrite(STDERR, sprintf(
                "\n%s %s: %d queries, %.1f ms, %d items or courses, %d graded participants",
                $label,
                $key,
                $result['queries'],
                $result['time'],
                $result['items'],
                $result['graded']
            ));
        }
        fwrite(STDERR, "\n");
    }
}
