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

namespace report_ltqprogress\local;

use report_ltqprogress\tests\progress_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/progress_testcase.php');

/**
 * Tests of the message to several participants (US-E10-002 AK2).
 *
 * @package    report_ltqprogress
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(messenger::class)]
final class messenger_test extends progress_testcase {
    /**
     * The message reaches the selected participants through the messaging of the core; persons outside of the report
     * are ignored.
     */
    public function test_send(): void {
        $this->preventResetByRollback();
        set_config('messaging', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $first = $this->student($course, self::NOW - DAYSECS);
        $second = $this->student($course, self::NOW - DAYSECS);
        $this->student($course, self::NOW - DAYSECS);
        $outsider = $generator->create_user();

        $this->setUser($teacher);
        $context = \context_course::instance($course->id);
        $this->assertTrue(messenger::can_message($context));
        $recipients = array_keys(messenger::recipients($course, [$second->id, $first->id, $outsider->id, $teacher->id]));
        sort($recipients);
        $this->assertSame([(int) $first->id, (int) $second->id], $recipients);

        $sink = $this->redirectMessages();
        $result = messenger::send($course, [$first->id, $second->id, $outsider->id], 'Please look at the open tasks.');
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertSame(['sent' => 2, 'refused' => []], $result);
        $this->assertCount(2, $messages);
        $to = [];
        foreach ($messages as $message) {
            $this->assertEquals($teacher->id, $message->useridfrom);
            $this->assertSame('Please look at the open tasks.', $message->fullmessage);
            $to[] = (int) $message->useridto;
        }
        sort($to);
        $this->assertSame([(int) $first->id, (int) $second->id], $to);
    }

    /**
     * Without messaging and without the capability for bulk messages nothing is offered and nothing is sent.
     */
    public function test_send_needs_messaging_and_capability(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $this->student($course, self::NOW - DAYSECS);
        $context = \context_course::instance($course->id);

        set_config('messaging', 1);
        $this->setUser($student);
        $this->assertFalse(messenger::can_message($context));
        try {
            messenger::send($course, [$student->id], 'Text');
            $this->fail('Participants may not send bulk messages.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }

        set_config('messaging', 0);
        $this->setUser($teacher);
        $this->assertFalse(messenger::can_message($context));
        $this->expectException(\moodle_exception::class);
        messenger::send($course, [$student->id], 'Text');
    }
}
