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

namespace report_ltqprogress\external;

use core_external\external_api;
use report_ltqprogress\local\hook_callbacks;
use report_ltqprogress\tests\progress_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/progress_testcase.php');

/**
 * Tests of the external function report_ltqprogress_get_course_progress and of the access to the report
 * (US-E10-002 AK1 to AK3).
 *
 * @package    report_ltqprogress
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_course_progress::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\report_ltqprogress\local\access::class)]
final class get_course_progress_test extends progress_testcase {
    /**
     * Call the function and clean the result like the web service layer.
     *
     * @param mixed ...$args Arguments.
     * @return array
     */
    private function call(...$args): array {
        return external_api::clean_returnvalue(
            get_course_progress::execute_returns(),
            get_course_progress::execute(...$args)
        );
    }

    /**
     * A teacher gets the rows, with the filter only the inactive participants.
     */
    public function test_execute(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $page = $generator->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $this->assignment($course);
        $active = $this->student($course, self::NOW - 40 * DAYSECS, ['lastname' => 'Alpha']);
        $this->completed($page, $active);
        $this->accessed($course, $active, self::NOW - HOURSECS);
        $sleeper = $this->student($course, self::NOW - 40 * DAYSECS, ['lastname' => 'Bravo']);

        $this->setUser($teacher);
        $result = $this->call((int) $course->id);
        $this->assertSame(14, $result['inactivedays']);
        $this->assertTrue($result['completionenabled']);
        $this->assertSame([
            'userid' => (int) $active->id,
            'fullname' => fullname($active),
            'completed' => 1,
            'total' => 1,
            'percent' => 100,
            'opensubmissions' => 1,
            'lastaccess' => self::NOW - HOURSECS,
            'inactive' => false,
        ], $result['participants'][0]);
        $this->assertSame((int) $sleeper->id, $result['participants'][1]['userid']);
        $this->assertTrue($result['participants'][1]['inactive']);

        $result = $this->call((int) $course->id, true);
        $this->assertSame([(int) $sleeper->id], array_column($result['participants'], 'userid'));
    }

    /**
     * Without completion tracking the rate is null.
     */
    public function test_execute_without_completion(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 0]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $this->student($course, self::NOW - DAYSECS);

        $this->setUser($teacher);
        $result = $this->call((int) $course->id);
        $this->assertFalse($result['completionenabled']);
        $this->assertNull($result['participants'][0]['percent']);
    }

    /**
     * A participant of the course gets an error (AK3).
     */
    public function test_student_is_refused(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->student($course, self::NOW - DAYSECS));

        $this->expectException(\required_capability_exception::class);
        get_course_progress::execute((int) $course->id);
    }

    /**
     * A teacher without moodle/course:viewparticipants gets an error (AK3).
     */
    public function test_without_viewparticipants(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $context = \context_course::instance($course->id);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('moodle/course:viewparticipants', CAP_PROHIBIT, $roleid, $context->id, true);

        $this->setUser($teacher);
        $this->assertFalse(\report_ltqprogress\local\access::can_view($context));
        try {
            get_course_progress::execute((int) $course->id);
            $this->fail('The capability of the core is required.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
    }

    /**
     * A teacher of another course gets an error.
     */
    public function test_other_course(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $other = $generator->create_course();
        $this->setUser($generator->create_and_enrol($other, 'editingteacher'));

        $this->expectException(\moodle_exception::class);
        get_course_progress::execute((int) $course->id);
    }

    /**
     * With the feature switched off nobody gets the report.
     */
    public function test_feature_off(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);

        $this->setUser($teacher);
        $this->assertFalse(\report_ltqprogress\local\access::can_view(\context_course::instance($course->id)));
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqconsole'));
        get_course_progress::execute((int) $course->id);
    }

    /**
     * A group of another course and, with separate groups, a foreign group are refused.
     */
    public function test_group_is_checked(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $other = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $own = $generator->create_group(['courseid' => $course->id]);
        $foreign = $generator->create_group(['courseid' => $course->id]);
        $elsewhere = $generator->create_group(['courseid' => $other->id]);
        $generator->create_group_member(['groupid' => $own->id, 'userid' => $teacher->id]);
        $member = $this->student($course, self::NOW - DAYSECS);
        $generator->create_group_member(['groupid' => $own->id, 'userid' => $member->id]);

        $this->setUser($teacher);
        $result = $this->call((int) $course->id, false, (int) $own->id);
        $this->assertSame([(int) $member->id], array_column($result['participants'], 'userid'));

        foreach ([$foreign, $elsewhere] as $group) {
            try {
                get_course_progress::execute((int) $course->id, false, (int) $group->id);
                $this->fail('The group must be refused.');
            } catch (\moodle_exception $e) {
                $this->assertSame('groupnotvisible', $e->errorcode);
            }
        }
    }
}
