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

namespace local_ltqexam\external;

use core_external\external_api;
use local_ltqexam\local\compat;
use local_ltqexam\local\log;
use local_ltqexam\tests\exam_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/exam_testcase.php');

/**
 * Tests of the web service local_ltqexam_extend_session.
 *
 * @package    local_ltqexam
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(extend_session::class)]
final class extend_session_test extends exam_testcase {
    /**
     * Call the function as the AJAX layer of the core does and clean the result.
     *
     * @param int $attemptid Attempt id.
     * @param string $reason Reason.
     * @return array
     */
    private function call(int $attemptid, string $reason): array {
        $this->session_ends_in(60);
        $result = extend_session::execute($attemptid, $reason);
        return external_api::clean_returnvalue(extend_session::execute_returns(), $result);
    }

    /**
     * The own running attempt: the session is extended and the result names the protection window.
     */
    public function test_extend_own_attempt(): void {
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $result = $this->call($attemptobj->get_attemptid(), 'auto');
        $this->assertSame('extended', $result['status']);
        $this->assertSame(self::NOW + self::TIMELIMIT + 10 * MINSECS, $result['protecteduntil']);
        $this->assertSame(self::NOW + self::TIMELIMIT, $result['attemptend']);
        $this->assertSame(1, compat::get_touches_for_testing());
        $result = $this->call($attemptobj->get_attemptid(), 'warning');
        $this->assertSame('recorded', $result['status']);
    }

    /**
     * The function is registered as AJAX function with the capability of the core and a read-only session.
     */
    public function test_definition(): void {
        $info = external_api::external_function_info('local_ltqexam_extend_session');
        $this->assertTrue((bool) $info->allowed_from_ajax);
        $this->assertSame('write', $info->type);
        $this->assertTrue((bool) $info->readonlysession);
        $this->assertStringContainsString('mod/quiz:attempt', $info->capabilities);
    }

    /**
     * Invalid input is refused before anything else.
     */
    public function test_invalid_parameters(): void {
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $this->setUser($student);
        $id = $attemptobj->get_attemptid();
        foreach ([[0, 'auto'], [-3, 'auto'], [$id, 'tabchange'], [$id, '']] as $input) {
            try {
                $this->call($input[0], $input[1]);
                $this->fail('Invalid input must be refused.');
            } catch (\invalid_parameter_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $this->assertSame(0, compat::get_touches_for_testing());
    }

    /**
     * Foreign attempts, foreign courses and unknown attempts are refused without effect and with the same error, so
     * that attempt ids cannot be enumerated or assigned to courses (QA-E0.1.0-005).
     */
    public function test_foreign_attempt_and_course(): void {
        global $DB;
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        $outsider = $this->getDataGenerator()->create_user();
        $this->setUser($outsider);
        try {
            $this->call($attemptobj->get_attemptid(), 'manual');
            $this->fail('A person outside the course must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidattempt', $e->errorcode);
            $foreign = $e->getMessage();
        }
        try {
            $this->call($attemptobj->get_attemptid() + 99, 'manual');
            $this->fail('An unknown attempt must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidattempt', $e->errorcode);
            $this->assertSame($foreign, $e->getMessage());
        }
        $this->assertSame(0, compat::get_touches_for_testing());
        $this->assertSame(0, $DB->count_records(log::TABLE));
    }

    /**
     * With the feature switched off on the instance level the function changes nothing.
     */
    public function test_feature_off(): void {
        [, $quiz, $student] = $this->create_setup();
        $attemptobj = $this->start_attempt($quiz, $student);
        \local_ltqconsole\api\features::set_state('local_ltqexam', \context_system::instance(), false);
        $this->setUser($student);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqconsole'));
        $this->call($attemptobj->get_attemptid(), 'manual');
    }
}
