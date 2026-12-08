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

namespace local_ltqassessment\tests;

use local_ltqassessment\local\compat;

/**
 * Common set-up of the tests of local_ltqassessment: courses with graded activities and manual grade items,
 * participants with grades.
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class assessment_testcase extends \advanced_testcase {
    /** @var int Frozen time of the tests (Monday, 7 December 2026, 08:00 UTC). */
    protected const NOW = 1796630400;

    /**
     * Reset the database and freeze the clock.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->libdir . '/gradelib.php');
        $this->mock_clock_with_frozen(self::NOW);
        compat::override_for_testing(null);
        $this->setAdminUser();
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Course with manual grade items of the given maximum points, in this order.
     *
     * @param array $items Item name to maximum points.
     * @param array $record Further fields of the course.
     * @return array Course and grade items indexed by name.
     */
    protected function create_course_with_items(array $items, array $record = []): array {
        $course = $this->getDataGenerator()->create_course($record);
        $result = [];
        foreach ($items as $name => $max) {
            $result[$name] = $this->create_item($course, $name, (float) $max);
        }
        return [$course, $result];
    }

    /**
     * Manual grade item directly below the course total.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param float $max Maximum points.
     * @return \grade_item
     */
    protected function create_item(\stdClass $course, string $name, float $max): \grade_item {
        $record = $this->getDataGenerator()->create_grade_item([
            'courseid' => $course->id,
            'itemname' => $name,
            'grademax' => $max,
            'grademin' => 0,
        ]);
        return \grade_item::fetch(['id' => $record->id]);
    }

    /**
     * Person enrolled in a course.
     *
     * @param \stdClass $course Course.
     * @param string $role Short name of the role.
     * @return \stdClass
     */
    protected function create_user_in(\stdClass $course, string $role = 'student'): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $role);
        return $user;
    }

    /**
     * Grade a participant in a grade item.
     *
     * @param \grade_item $item Grade item.
     * @param \stdClass $user Participant.
     * @param float $grade Grade in points.
     * @return void
     */
    protected function grade(\grade_item $item, \stdClass $user, float $grade): void {
        $item = \grade_item::fetch(['id' => $item->id]);
        $item->update_final_grade((int) $user->id, $grade, 'test');
    }

    /**
     * Final grade of the course total, after regrading.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $user Participant.
     * @return float|null
     */
    protected function course_final(\stdClass $course, \stdClass $user): ?float {
        grade_regrade_final_grades($course->id);
        $courseitem = \grade_item::fetch_course_item($course->id);
        $grade = \grade_grade::fetch(['itemid' => $courseitem->id, 'userid' => $user->id]);
        return $grade && $grade->finalgrade !== null ? (float) $grade->finalgrade : null;
    }

    /**
     * Structure of the gradebook for comparisons: parents, aggregations and weights.
     *
     * @param int $courseid Course id.
     * @return array
     */
    protected function structure(int $courseid): array {
        global $DB;
        $items = $DB->get_records(
            'grade_items',
            ['courseid' => $courseid],
            'id',
            'id, categoryid, aggregationcoef, aggregationcoef2, weightoverride, gradepass, display'
        );
        $categories = $DB->get_records('grade_categories', ['courseid' => $courseid], 'id', 'id, parent, aggregation, fullname');
        $letters = $DB->get_records_menu(
            'grade_letters',
            ['contextid' => \context_course::instance($courseid)->id],
            'lowerboundary',
            'lowerboundary, letter'
        );
        return [
            'items' => array_map(fn($r) => (array) $r, $items),
            'categories' => array_map(fn($r) => (array) $r, $categories),
            'letters' => $letters,
        ];
    }
}
