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

namespace local_ltqassessment\external;

use core_external\external_api;
use local_ltqassessment\local\gradescheme\letters;
use local_ltqassessment\local\gradescheme\snapshot;
use local_ltqassessment\local\hook_callbacks;
use local_ltqassessment\tests\assessment_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/assessment_testcase.php');

/**
 * Tests of the web service local_ltqassessment_apply_gradescheme.
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(apply_gradescheme::class)]
final class apply_gradescheme_test extends assessment_testcase {
    /**
     * Call the function like the web service layer and clean the result.
     *
     * @param array $args Arguments.
     * @return array
     */
    private function call(array $args): array {
        $result = apply_gradescheme::execute(...$args);
        return external_api::clean_returnvalue(apply_gradescheme::execute_returns(), $result);
    }

    /**
     * Arguments for weighted categories 40 and 60 percent.
     *
     * @param \stdClass $course Course.
     * @param array $items Items by name.
     * @param bool $confirm Whether to apply.
     * @param float $second Weight of the second category.
     * @return array
     */
    private function weighted_args(\stdClass $course, array $items, bool $confirm, float $second = 60): array {
        return [
            'courseid' => (int) $course->id,
            'type' => 'weighted',
            'letters' => 'ihk',
            'passpercent' => 50,
            'categories' => [['name' => 'Written', 'weight' => 40], ['name' => 'Oral', 'weight' => $second]],
            'items' => [
                ['itemid' => (int) $items['Essay']->id, 'category' => 0],
                ['itemid' => (int) $items['Talk']->id, 'category' => 1],
            ],
            'confirm' => $confirm,
        ];
    }

    /**
     * Without confirm only the preview comes back and nothing changes; with confirm the scheme is written.
     */
    public function test_preview_then_apply(): void {
        [$course, $items] = $this->create_course_with_items(['Essay' => 20, 'Talk' => 10]);
        $teacher = $this->create_user_in($course, 'editingteacher');
        $student = $this->create_user_in($course);
        $this->grade($items['Essay'], $student, 10);
        $this->grade($items['Talk'], $student, 10);
        grade_regrade_final_grades($course->id);
        $before = $this->structure((int) $course->id);
        $this->setUser($teacher);

        $result = $this->call($this->weighted_args($course, $items, false));
        $this->assertFalse($result['applied']);
        $this->assertSame([], $result['errors']);
        $this->assertCount(3, $result['examples']);
        $this->assertSame(1, $result['graded']);
        // Before: 20 of 30 points (66.67 %); after: 0.4 × 50 % + 0.6 × 100 % = 80 %.
        $this->assertSame(1, $result['affected']);
        $this->assertSame($before, $this->structure((int) $course->id));

        $result = $this->call($this->weighted_args($course, $items, true));
        $this->assertTrue($result['applied']);
        $this->assertNotNull(snapshot::get((int) $course->id));
        $this->assertSame(letters::boundaries('ihk'), letters::get_own(\context_course::instance($course->id)));
        $this->assertEqualsWithDelta(80, $this->course_final($course, $student), 0.01);
    }

    /**
     * Errors of the scheme are returned and change nothing (AK3).
     */
    public function test_scheme_errors(): void {
        [$course, $items] = $this->create_course_with_items(['Essay' => 20, 'Talk' => 10]);
        $before = $this->structure((int) $course->id);
        $result = $this->call($this->weighted_args($course, $items, true, 50));
        $this->assertFalse($result['applied']);
        $this->assertSame('weight_1', $result['errors'][0]['field']);
        $this->assertStringContainsString('Oral', $result['errors'][0]['message']);
        $this->assertSame($before, $this->structure((int) $course->id));
    }

    /**
     * Invalid input is rejected with the exceptions of the core.
     */
    public function test_invalid_parameters(): void {
        [$course, $items] = $this->create_course_with_items(['Essay' => 20, 'Talk' => 10]);
        [, $otheritems] = $this->create_course_with_items(['Foreign' => 10]);
        $cases = [];
        $args = $this->weighted_args($course, $items, false);
        $cases['type'] = ['type' => 'median'] + $args;
        $cases['letters'] = ['letters' => 'abc'] + $args;
        $cases['site'] = ['courseid' => SITEID] + $args;
        $cases['foreign item'] = ['items' => [['itemid' => (int) $otheritems['Foreign']->id, 'category' => 0]]] + $args;
        $cases['index'] = ['items' => [['itemid' => (int) $items['Essay']->id, 'category' => 5]]] + $args;
        $cases['empty name'] = ['categories' => [['name' => ' ', 'weight' => 100]]] + $args;
        $cases['too many'] = ['categories' => array_fill(0, 7, ['name' => 'X', 'weight' => 10])] + $args;
        foreach ($cases as $label => $case) {
            try {
                $this->call($case);
                $this->fail("No exception for {$label}.");
            } catch (\invalid_parameter_exception $e) {
                $this->assertInstanceOf(\invalid_parameter_exception::class, $e);
            }
        }
    }

    /**
     * Only persons with the capabilities in the course may call the function; validate_context checks the
     * enrolment; with the feature switched off the error featuredisabled comes back.
     */
    public function test_access(): void {
        [$course, $items] = $this->create_course_with_items(['Essay' => 20, 'Talk' => 10]);
        $args = $this->weighted_args($course, $items, false);

        $outsider = $this->getDataGenerator()->create_user();
        $this->setUser($outsider);
        try {
            $this->call($args);
            $this->fail('An outsider may not call the function.');
        } catch (\require_login_exception $e) {
            $this->assertInstanceOf(\require_login_exception::class, $e);
        }

        $student = $this->create_user_in($course);
        $this->setUser($student);
        try {
            $this->call($args);
            $this->fail('A student may not call the function.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }

        $teacher = $this->create_user_in($course, 'teacher');
        $this->setUser($teacher);
        try {
            $this->call($args);
            $this->fail('A teacher without editing rights may not call the function.');
        } catch (\required_capability_exception $e) {
            $this->assertInstanceOf(\required_capability_exception::class, $e);
        }

        $editor = $this->create_user_in($course, 'editingteacher');
        $roleid = (int) $this->getDataGenerator()->create_role();
        $this->getDataGenerator()->role_assign($roleid, $editor->id, \context_course::instance($course->id));
        assign_capability('moodle/grade:manageletters', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));
        $this->setUser($editor);
        try {
            $this->call($args);
            $this->fail('Grade letters need moodle/grade:manageletters.');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('grade:manageletters', 'role'), $e->getMessage());
        }
        $this->assertFalse($this->call(['letters' => letters::KEEP] + $args)['applied']);

        \local_ltqconsole\api\features::set_state(
            hook_callbacks::FEATURE_GRADESCHEME,
            \context_course::instance($course->id),
            false
        );
        try {
            $this->call($args);
            $this->fail('The feature is off.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
    }
}
