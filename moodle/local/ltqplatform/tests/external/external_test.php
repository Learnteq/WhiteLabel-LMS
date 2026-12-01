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

namespace local_ltqplatform\external;

use core_external\external_api;
use local_ltqplatform\local\compat;
use local_ltqplatform\local\limits;
use local_ltqplatform\local\platform;
use local_ltqplatform\local\reservations;
use local_ltqplatform\tests\platform_testcase;
use local_ltqplatform\tests\test_transport;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/platform_testcase.php');

/**
 * Tests of the web services: capabilities, context and input checks.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_limit_status::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(request_exam_capacity::class)]
final class external_test extends platform_testcase {
    /**
     * Administrators read the usage; others are refused; a switched off feature is reported.
     */
    public function test_get_limit_status(): void {
        $this->set_limits(['users' => ['max' => $this->count_accounts()]]);
        $sink = $this->redirectMessages();
        limits::refresh();
        $sink->close();
        $this->setAdminUser();
        $result = external_api::clean_returnvalue(get_limit_status::execute_returns(), get_limit_status::execute());
        $this->assertSame('users', $result['limits'][0]['key']);
        $this->assertSame(100, $result['limits'][0]['level']);
        $this->assertTrue($result['complete']);

        compat::override_for_testing(['feature:local_ltqplatform:limits' => false]);
        try {
            get_limit_status::execute();
            $this->fail('Expected featuredisabled.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        compat::override_for_testing(null);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        get_limit_status::execute();
    }

    /**
     * Teachers register exam dates; the result is cleaned like the AJAX layer does.
     */
    public function test_request_exam_capacity(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $this->configure_planner(new test_transport(test_transport::rejected(300, '2030-03-03T08:00:00Z')));
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $sink = $this->redirectMessages();
        $result = external_api::clean_returnvalue(
            request_exam_capacity::execute_returns(),
            request_exam_capacity::execute($cm->id, time() + 5 * DAYSECS, 90, 450)
        );
        $sink->close();
        $this->assertSame(reservations::STATUS_REJECTED, $result['status']);
        $this->assertSame(300, $result['maxallowed']);
        $this->assertSame(strtotime('2030-03-03T08:00:00Z'), $result['earliest']);
        $this->assertSame((int) $teacher->id, (int) reservations::get_for_cm($cm->id)->userid);
    }

    /**
     * Students, other activities, wrong input, missing configuration and a switched off feature are refused.
     */
    public function test_request_exam_capacity_refusals(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $start = time() + 5 * DAYSECS;

        $this->setAdminUser();
        $this->assert_refused(fn() => request_exam_capacity::execute($cm->id, $start, 90, 450), 'error_notconfigured');
        $this->configure_planner();
        $this->assert_refused(fn() => request_exam_capacity::execute($cm->id, time() - 10, 90, 450), 'invalidparameter');
        $this->assert_refused(fn() => request_exam_capacity::execute($cm->id, $start, 0, 450), 'invalidparameter');
        $this->assert_refused(
            fn() => request_exam_capacity::execute($cm->id, $start, 90, platform::threshold() - 1),
            'invalidparameter'
        );
        $this->assert_refused(
            fn() => request_exam_capacity::execute((int) $assign->cmid, $start, 90, 450),
            'invalidrecordunknown'
        );
        compat::override_for_testing(['feature:local_ltqplatform:examreservation' => false]);
        $this->assert_refused(fn() => request_exam_capacity::execute($cm->id, $start, 90, 450), 'featuredisabled');
        compat::override_for_testing(null);

        $this->setUser($student);
        $this->assert_refused(fn() => request_exam_capacity::execute($cm->id, $start, 90, 450), 'nopermissions');
        $this->assertNull(reservations::get_for_cm($cm->id));
    }

    /**
     * Check that a call is refused with an error code.
     *
     * @param callable $call Call.
     * @param string $errorcode Expected error code.
     * @return void
     */
    private function assert_refused(callable $call, string $errorcode): void {
        try {
            $call();
            $this->fail("Expected the error {$errorcode}.");
        } catch (\moodle_exception $e) {
            $this->assertSame($errorcode, $e->errorcode);
        }
    }
}
