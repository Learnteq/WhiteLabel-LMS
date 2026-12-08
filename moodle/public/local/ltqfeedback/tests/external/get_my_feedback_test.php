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

namespace local_ltqfeedback\external;

use core_external\external_api;
use local_ltqfeedback\tests\feedback_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/feedback_testcase.php');

/**
 * Tests of the web service local_ltqfeedback_get_my_feedback.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_my_feedback::class)]
final class get_my_feedback_test extends feedback_testcase {
    /**
     * Call the function and clean the result as the web service layer does.
     *
     * @param array $args Arguments.
     * @return array
     */
    private function call(array $args = []): array {
        $result = get_my_feedback::execute(...$args);
        return external_api::clean_returnvalue(get_my_feedback::execute_returns(), $result);
    }

    /**
     * The function returns only the entries of the calling person, with all fields.
     */
    public function test_own_entries_only(): void {
        $course = $this->create_course(['fullname' => 'Accounting']);
        $student = $this->create_user_in([$course], 'student', ['firstname' => 'Lea', 'lastname' => 'Lernt']);
        $other = $this->create_user_in([$course], 'student', ['firstname' => 'Otto', 'lastname' => 'Other']);
        $assign = $this->create_assign($course, 'Balance sheet');
        $grade = $this->grade_assign($assign, $student, 87, '<p>Clear structure</p>', self::NOW - HOURSECS);
        $this->add_feedback_file($assign, $grade, 'annotated.pdf');
        $this->grade_assign($assign, $other, 40, '<p>Secret of Otto</p>');

        $this->setUser($student);
        $result = $this->call();
        $this->assertSame(1, $result['total']);
        $this->assertSame(1, $result['newcount']);
        $this->assertSame(0, $result['lastseen']);
        $this->assertSame([['id' => (int) $course->id, 'name' => 'Accounting']], $result['courses']);
        $item = $result['items'][0];
        $this->assertSame('Balance sheet', $item['name']);
        $this->assertSame('Accounting', $item['coursename']);
        $this->assertSame('assign', $item['modname']);
        $this->assertSame((int) $assign->cmid, $item['cmid']);
        $this->assertSame('87.00 out of 100.00', $item['grade']);
        $this->assertStringContainsString('Clear structure', $item['feedback']);
        $this->assertSame('annotated.pdf', $item['files'][0]['filename']);
        $this->assertSame(self::NOW - HOURSECS, $item['time']);
        $this->assertTrue($item['isnew']);
        $this->assertStringNotContainsString('Otto', json_encode($result));

        // The other person gets the own entry only.
        $this->setUser($other);
        $result = $this->call();
        $this->assertSame(1, $result['total']);
        $this->assertStringContainsString('Secret of Otto', $result['items'][0]['feedback']);
        $this->assertStringNotContainsString('Clear structure', json_encode($result));
    }

    /**
     * The function only reads: the time of the last visit stays unchanged.
     */
    public function test_read_only(): void {
        $course = $this->create_course();
        $student = $this->create_user_in([$course]);
        $item = $this->create_manual_item($course, 'Item');
        $this->grade_manual($item, $student, 50);
        $this->setUser($student);
        $this->call();
        $this->assertNull(\local_ltqfeedback\local\seen::get((int) $student->id));
    }

    /**
     * Filters for course and period, and pagination.
     */
    public function test_filters_and_pages(): void {
        $first = $this->create_course();
        $second = $this->create_course();
        $student = $this->create_user_in([$first, $second]);
        for ($i = 1; $i <= 3; $i++) {
            $this->grade_manual($this->create_manual_item($first, "First {$i}"), $student, 50, '', self::NOW - $i * DAYSECS);
            $this->grade_manual($this->create_manual_item($second, "Second {$i}"), $student, 50, '', self::NOW - $i * HOURSECS);
        }
        $this->setUser($student);
        $this->assertSame(3, $this->call([(int) $first->id])['total']);
        $this->assertSame(
            ['Second 1', 'Second 2', 'Second 3', 'First 1'],
            array_column($this->call([0, self::NOW - DAYSECS])['items'], 'name')
        );
        $this->assertSame(['First 2', 'First 3'], array_column($this->call([0, 0, self::NOW - 2 * DAYSECS])['items'], 'name'));
        $page = $this->call([0, 0, 0, 1, 4]);
        $this->assertSame(6, $page['total']);
        $this->assertSame(['First 2', 'First 3'], array_column($page['items'], 'name'));
    }

    /**
     * Invalid parameters are rejected.
     *
     * @param array $args Arguments.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_provider')]
    public function test_invalid_parameters(array $args): void {
        $student = $this->create_user_in([$this->create_course()]);
        $this->setUser($student);
        $this->expectException(\invalid_parameter_exception::class);
        $this->call($args);
    }

    /**
     * Invalid arguments.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'negative page' => [[0, 0, 0, -1, 10]],
            'page size zero' => [[0, 0, 0, 0, 0]],
            'page size too large' => [[0, 0, 0, 0, 501]],
            'negative course' => [[-1]],
            'site course' => [[SITEID]],
            'negative time' => [[0, -5]],
            'start after end' => [[0, 200, 100]],
            'unknown course' => [[999999]],
        ];
    }

    /**
     * The largest page size is accepted.
     */
    public function test_largest_page_size(): void {
        $student = $this->create_user_in([$this->create_course()]);
        $this->setUser($student);
        $this->assertSame(0, $this->call([0, 0, 0, 0, 500])['total']);
    }

    /**
     * A course in which the person is not enrolled is rejected by validate_context().
     */
    public function test_foreign_course(): void {
        $own = $this->create_course();
        $foreign = $this->create_course();
        $student = $this->create_user_in([$own]);
        $this->setUser($student);
        $this->expectException(\require_login_exception::class);
        $this->call([(int) $foreign->id]);
    }

    /**
     * Guests are rejected.
     */
    public function test_guest(): void {
        $this->setGuestUser();
        $this->expectException(\require_login_exception::class);
        $this->call();
    }

    /**
     * With the feature switched off the function reports featuredisabled.
     */
    public function test_feature_off(): void {
        $student = $this->create_user_in([$this->create_course()]);
        \local_ltqconsole\api\features::set_state('local_ltqfeedback', \context_system::instance(), false);
        $this->setUser($student);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqconsole'));
        $this->call();
    }

    /**
     * Without the capability the function is refused.
     */
    public function test_capability(): void {
        global $DB;
        $student = $this->create_user_in([$this->create_course()]);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'user']);
        assign_capability('local/ltqfeedback:view', CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);
        $this->setUser($student);
        $this->assertFalse(has_capability('local/ltqfeedback:view', \context_system::instance()));
        $this->expectException(\required_capability_exception::class);
        $this->call();
    }

    /**
     * The function is registered for AJAX and the official app, as a reading function.
     */
    public function test_definition(): void {
        global $DB;
        $function = external_api::external_function_info('local_ltqfeedback_get_my_feedback');
        $this->assertTrue((bool) $function->allowed_from_ajax);
        $this->assertSame('read', $function->type);
        $this->assertSame('local/ltqfeedback:view', $function->capabilities);
        $serviceid = $DB->get_field('external_services', 'id', ['shortname' => MOODLE_OFFICIAL_MOBILE_SERVICE]);
        $this->assertTrue($DB->record_exists('external_services_functions', [
            'externalserviceid' => $serviceid,
            'functionname' => 'local_ltqfeedback_get_my_feedback',
        ]));
    }
}
