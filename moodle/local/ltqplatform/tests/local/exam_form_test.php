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

namespace local_ltqplatform\local;

use local_ltqplatform\tests\platform_testcase;
use local_ltqplatform\tests\test_transport;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../fixtures/platform_testcase.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/course/modlib.php');

/**
 * Tests of the section in the quiz settings and of the stored registrations (US-E23-014).
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(exam_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(reservations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqplatform\observer::class)]
final class exam_form_test extends platform_testcase {
    /**
     * A stand-in for moodleform_mod with the getters the callbacks use.
     *
     * @param string $modulename Module name.
     * @param \context $context Context.
     * @param \stdClass|null $cm Course module.
     * @param array $current Current data.
     * @return object
     */
    private function wrapper(string $modulename, \context $context, ?\stdClass $cm = null, array $current = []): object {
        return new class ($modulename, $context, $cm, $current) {
            /**
             * Create the stand-in.
             *
             * @param string $modulename Module name.
             * @param \context $context Context.
             * @param \stdClass|null $cm Course module.
             * @param array $current Current data.
             */
            public function __construct(
                /** @var string Module name. */
                private string $modulename,
                /** @var \context Context. */
                private \context $context,
                /** @var \stdClass|null Course module. */
                private ?\stdClass $cm,
                /** @var array Current data. */
                private array $current,
            ) {
            }

            /**
             * Current data.
             *
             * @return \stdClass
             */
            public function get_current() {
                return (object) (['modulename' => $this->modulename] + $this->current);
            }

            /**
             * Context.
             *
             * @return \context
             */
            public function get_context() {
                return $this->context;
            }

            /**
             * Course module.
             *
             * @return \stdClass|null
             */
            public function get_coursemodule() {
                return $this->cm;
            }
        };
    }

    /**
     * Module data as the form submits it.
     *
     * @param \cm_info $cm Quiz.
     * @param int $timestart Start.
     * @param int $participants Participants.
     * @param int $reserve Whether the date is registered.
     * @return \stdClass
     */
    private function moduleinfo(\cm_info $cm, int $timestart, int $participants = 450, int $reserve = 1): \stdClass {
        return (object) [
            'modulename' => 'quiz',
            'coursemodule' => $cm->id,
            'name' => $cm->name,
            exam_form::FIELD_RESERVE => $reserve,
            exam_form::FIELD_START => $timestart,
            exam_form::FIELD_DURATION => 90,
            exam_form::FIELD_PARTICIPANTS => $participants,
        ];
    }

    /**
     * The section appears only for quizzes, with configuration, feature and capability.
     */
    public function test_section_conditions(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $coursecontext = \context_course::instance($course->id);
        $this->setAdminUser();

        $mform = new \MoodleQuickForm('test', 'post', '');
        exam_form::standard_elements($this->wrapper('quiz', $coursecontext), $mform);
        $this->assertFalse($mform->elementExists(exam_form::FIELD_RESERVE), 'Not configured.');

        $this->configure_planner();
        $mform = new \MoodleQuickForm('test', 'post', '');
        exam_form::standard_elements($this->wrapper('forum', $coursecontext), $mform);
        $this->assertFalse($mform->elementExists(exam_form::FIELD_RESERVE), 'Not a quiz.');

        $mform = new \MoodleQuickForm('test', 'post', '');
        exam_form::standard_elements($this->wrapper('quiz', $coursecontext), $mform);
        foreach (
            [exam_form::FIELD_RESERVE, exam_form::FIELD_START, exam_form::FIELD_DURATION, exam_form::FIELD_PARTICIPANTS,
                'local_ltqplatform_exam'] as $field
        ) {
            $this->assertTrue($mform->elementExists($field), $field);
        }
        $this->assertSame(platform::threshold(), (int) $mform->getElement(exam_form::FIELD_PARTICIPANTS)->getValue());
        $this->assertFalse($mform->elementExists('local_ltqplatform_examstatus'));

        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $mform = new \MoodleQuickForm('test', 'post', '');
        exam_form::standard_elements($this->wrapper('quiz', $coursecontext), $mform);
        $this->assertFalse($mform->elementExists(exam_form::FIELD_RESERVE), 'No capability.');

        $this->setAdminUser();
        compat::override_for_testing(['feature:' . exam_form::FEATURE => false]);
        $mform = new \MoodleQuickForm('test', 'post', '');
        exam_form::standard_elements($this->wrapper('quiz', $coursecontext), $mform);
        $this->assertFalse($mform->elementExists(exam_form::FIELD_RESERVE), 'Feature off.');
    }

    /**
     * An existing registration fills the defaults and shows its state, which describes the checkbox.
     */
    public function test_section_shows_state(): void {
        ['cm' => $cm] = $this->create_quiz();
        $this->configure_planner(new test_transport(test_transport::rejected(300, '2030-03-03T08:00:00Z')));
        $this->setAdminUser();
        $start = time() + 5 * DAYSECS;
        reservations::register($cm, $start, 90, 450, 2);
        $mform = new \MoodleQuickForm('test', 'post', '');
        $context = \context_module::instance($cm->id);
        exam_form::standard_elements($this->wrapper('quiz', $context, $cm->get_course_module_record()), $mform);
        $this->assertSame(450, (int) $mform->getElement(exam_form::FIELD_PARTICIPANTS)->getValue());
        $status = $mform->getElement('local_ltqplatform_examstatus')->toHtml();
        $this->assertStringContainsString('id="' . exam_form::STATUS_ID . '"', $status);
        $this->assertStringContainsString('role="status"', $status);
        $this->assertStringContainsString('300', $status);
        $this->assertSame(exam_form::STATUS_ID, $mform->getElement(exam_form::FIELD_RESERVE)->getAttribute('aria-describedby'));
    }

    /**
     * Only wrong input is refused; an unchecked section is not checked.
     */
    public function test_validation(): void {
        ['course' => $course] = $this->create_quiz();
        $this->configure_planner();
        $this->setAdminUser();
        $wrapper = $this->wrapper('quiz', \context_course::instance($course->id));
        $threshold = platform::threshold();
        $valid = [
            exam_form::FIELD_RESERVE => 1,
            exam_form::FIELD_START => time() + 3 * DAYSECS,
            exam_form::FIELD_DURATION => 90,
            exam_form::FIELD_PARTICIPANTS => $threshold,
        ];
        $this->assertSame([], exam_form::validation($wrapper, $valid));
        $errors = exam_form::validation($wrapper, [exam_form::FIELD_START => time() - 60, exam_form::FIELD_DURATION => 0,
            exam_form::FIELD_PARTICIPANTS => $threshold - 1] + $valid);
        $this->assertSame(
            [exam_form::FIELD_START, exam_form::FIELD_DURATION, exam_form::FIELD_PARTICIPANTS],
            array_keys($errors)
        );
        $this->assertStringContainsString((string) $threshold, $errors[exam_form::FIELD_PARTICIPANTS]);
        $errors = exam_form::validation($wrapper, [exam_form::FIELD_DURATION => reservations::MAX_DURATION + 1,
            exam_form::FIELD_PARTICIPANTS => reservations::MAX_PARTICIPANTS + 1] + $valid);
        $this->assertCount(2, $errors);
        $this->assertSame([], exam_form::validation($wrapper, [exam_form::FIELD_RESERVE => 0,
            exam_form::FIELD_PARTICIPANTS => 1] + $valid));
        $this->assertSame([], exam_form::validation(
            $this->wrapper('assign', \context_course::instance($course->id)),
            [exam_form::FIELD_PARTICIPANTS => 1] + $valid
        ));
        // A changed threshold applies.
        $this->force('examthreshold', 500);
        $this->assertArrayHasKey(exam_form::FIELD_PARTICIPANTS, exam_form::validation($wrapper, $valid));
    }

    /**
     * Saving sends only reference, start, duration and number; the confirmation is stored with events.
     */
    public function test_save_confirmed(): void {
        global $DB, $USER;
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $transport = $this->configure_planner();
        $this->setAdminUser();
        $start = time() + 5 * DAYSECS;
        $events = $this->redirectEvents();
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        $record = reservations::get_for_cm($cm->id);
        $this->assertSame(reservations::STATUS_CONFIRMED, $record->status);
        $this->assertSame('res-1', $record->remoteid);
        $this->assertEquals($USER->id, $record->userid);
        $this->assertCount(1, $transport->requests);
        $request = $transport->requests[0];
        $this->assertSame('POST', $request['method']);
        $this->assertSame(
            'https://planner.example.org/api/v1/instances/' . self::INSTANCE . '/exam-reservations',
            $request['url']
        );
        $this->assertSame(
            ['reference', 'start', 'durationMinutes', 'participants'],
            array_keys(json_decode($request['body'], true))
        );
        $this->assertStringNotContainsString((string) $cm->id, $request['body']);
        $this->assertStringNotContainsString($cm->name, $request['body']);
        $names = array_map(fn($e) => $e->eventname, $events->get_events());
        $this->assertContains('\\local_ltqplatform\\event\\exam_capacity_requested', $names);
        $this->assertContains('\\local_ltqplatform\\event\\exam_capacity_answered', $names);
        $this->assert_other_matches_schema($events->get_events(), \local_ltqplatform\event\exam_capacity_requested::class);
        $this->assert_other_matches_schema($events->get_events(), \local_ltqplatform\event\exam_capacity_answered::class);
        $this->assertSame(1, $DB->count_records(reservations::TABLE));

        // Saving unchanged does not ask again.
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        $this->assertCount(1, $transport->requests);
        $this->assertNotEmpty(\core\notification::fetch());
    }

    /**
     * A refusal stores the largest number and the earliest start, notifies the administration and keeps the quiz.
     */
    public function test_save_rejected(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $this->configure_planner(new test_transport(test_transport::rejected(300, '2030-03-03T08:00:00Z', 'leadtime')));
        $this->setAdminUser();
        $messages = $this->redirectMessages();
        exam_form::edit_post_actions($this->moduleinfo($cm, time() + HOURSECS), $course);
        $record = reservations::get_for_cm($cm->id);
        $this->assertSame(reservations::STATUS_REJECTED, $record->status);
        $this->assertSame(300, (int) $record->maxallowed);
        $this->assertSame(strtotime('2030-03-03T08:00:00Z'), (int) $record->earliest);
        $this->assertSame('leadtime', $record->message);
        $text = reservations::status_text($record);
        $this->assertStringContainsString('300', $text);
        $this->assertStringContainsString(get_string('status_rejected_leadtime', 'local_ltqplatform'), $text);
        $this->assertCount(count(notifier::recipients()), $messages->get_messages());
        $this->assertSame('examcapacity', $messages->get_messages()[0]->eventtype);
        $notifications = \core\notification::fetch();
        $this->assertSame(\core\output\notification::NOTIFY_ERROR, $notifications[0]->get_message_type());
        $messages->close();
    }

    /**
     * Without an answer the registration is unconfirmed; the task sends it again without notifying twice.
     */
    public function test_save_unconfirmed_and_retry(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $transport = $this->configure_planner(new test_transport(
            ['status' => 0],
            ['status' => 0],
            test_transport::confirmed('res-9')
        ));
        $this->setAdminUser();
        $messages = $this->redirectMessages();
        exam_form::edit_post_actions($this->moduleinfo($cm, time() + 5 * DAYSECS), $course);
        $this->assertSame(reservations::STATUS_UNCONFIRMED, reservations::get_for_cm($cm->id)->status);
        $this->assertSame('unreachable', reservations::get_for_cm($cm->id)->message);
        $notified = count($messages->get_messages());
        $this->assertGreaterThan(0, $notified);
        $uuid = reservations::get_for_cm($cm->id)->uuid;

        $task = new \local_ltqplatform\task\sync_reservations();
        ob_start();
        $task->execute();
        $this->assertSame(reservations::STATUS_UNCONFIRMED, reservations::get_for_cm($cm->id)->status);
        $this->assertCount($notified, $messages->get_messages(), 'The same outcome does not notify again.');
        $task->execute();
        ob_end_clean();
        $record = reservations::get_for_cm($cm->id);
        $this->assertSame(reservations::STATUS_CONFIRMED, $record->status);
        $this->assertSame($uuid, $record->uuid, 'A repetition keeps the reference.');
        $this->assertCount(3, $transport->requests);
        $messages->close();
    }

    /**
     * A token problem and an unknown answer are unconfirmed, never confirmed.
     */
    public function test_token_and_invalid_answers(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $this->configure_planner(new test_transport(
            ['status' => 401, 'body' => ['status' => 'error', 'reason' => 'token']],
            ['status' => 201, 'body' => 'no json'],
            ['status' => 500]
        ));
        $this->setAdminUser();
        $clock = $this->mock_clock_with_frozen();
        $sink = $this->redirectMessages();
        $start = time() + 5 * DAYSECS;
        foreach (['token', 'invalid', 'invalid'] as $i => $reason) {
            $clock->bump(reservations::THROTTLE);
            exam_form::edit_post_actions($this->moduleinfo($cm, $start + $i * HOURSECS), $course);
            $record = reservations::get_for_cm($cm->id);
            $this->assertSame(reservations::STATUS_UNCONFIRMED, $record->status);
            $this->assertSame($reason, $record->message);
        }
        // Without a readable token nothing is sent.
        $this->force('tokenfile', '/nonexistent/token');
        $this->assertSame(platform::TOKEN_UNREADABLE, platform::token_state());
        $result = capacity_client::reserve($record);
        $this->assertSame('token', $result['reason']);
        $sink->close();
    }

    /**
     * Changing the date cancels the old reservation and sends a new reference; switching off withdraws it.
     */
    public function test_change_and_withdraw(): void {
        global $DB;
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $transport = $this->configure_planner(new test_transport(
            test_transport::confirmed('res-1'),
            test_transport::confirmed('res-2'),
            ['status' => 204]
        ));
        $this->setAdminUser();
        $clock = $this->mock_clock_with_frozen();
        $start = time() + 5 * DAYSECS;
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        $first = reservations::get_for_cm($cm->id);
        $clock->bump(reservations::THROTTLE);
        exam_form::edit_post_actions($this->moduleinfo($cm, $start, 600), $course);
        $second = reservations::get_for_cm($cm->id);
        $this->assertNotSame($first->uuid, $second->uuid);
        $this->assertSame('res-2', $second->remoteid);
        $this->assertSame(600, (int) $second->participants);
        $tasks = $DB->get_records('task_adhoc', ['classname' => '\\local_ltqplatform\\task\\cancel_reservation']);
        $this->assertCount(1, $tasks);
        $this->assertSame('res-1', json_decode(reset($tasks)->customdata)->remoteid);

        exam_form::edit_post_actions($this->moduleinfo($cm, $start, 600, 0), $course);
        $this->assertSame(reservations::STATUS_CANCELLED, reservations::get_for_cm($cm->id)->status);
        $this->assertSame(2, $DB->count_records('task_adhoc', ['classname' => '\\local_ltqplatform\\task\\cancel_reservation']));

        ob_start();
        $this->runAdhocTasks(\local_ltqplatform\task\cancel_reservation::class);
        ob_end_clean();
        $deletes = array_values(array_filter($transport->requests, fn($r) => $r['method'] === 'DELETE'));
        $this->assertCount(2, $deletes);
        $this->assertStringEndsWith('/exam-reservations/res-1', $deletes[0]['url']);
    }

    /**
     * Saving through the module API of the core runs the callback (wiring of lib.php).
     */
    public function test_core_callback_wiring(): void {
        $course = $this->getDataGenerator()->create_course();
        $transport = $this->configure_planner();
        $this->setAdminUser();
        $quiz = $this->getDataGenerator()->create_module('quiz', [
            'course' => $course->id,
            exam_form::FIELD_RESERVE => 1,
            exam_form::FIELD_START => time() + 5 * DAYSECS,
            exam_form::FIELD_DURATION => 60,
            exam_form::FIELD_PARTICIPANTS => platform::threshold() + 10,
        ]);
        $record = reservations::get_for_cm((int) $quiz->cmid);
        $this->assertNotNull($record);
        $this->assertSame(reservations::STATUS_CONFIRMED, $record->status);
        $this->assertCount(1, $transport->requests);
        // Other activities and quizzes without the fields are left alone.
        $this->getDataGenerator()->create_module('assign', ['course' => $course->id, exam_form::FIELD_RESERVE => 1]);
        $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $this->assertCount(1, $transport->requests);
    }

    /**
     * Deleting the quiz or the course deletes the registration and cancels it at the planner.
     */
    public function test_delete_with_activity_and_course(): void {
        global $DB;
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $this->configure_planner();
        $this->setAdminUser();
        set_config('coursebinenable', 0, 'tool_recyclebin');
        reservations::register($cm, time() + 5 * DAYSECS, 90, 450, 2);
        // Since 5.2 the format actions delete activities; 5.1 has only the global function.
        if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
            \core_courseformat\formatactions::cm($course)->delete($cm->id);
        } else {
            course_delete_module($cm->id);
        }
        $this->assertNull(reservations::get_for_cm($cm->id));
        $this->assertSame(1, $DB->count_records('task_adhoc', ['classname' => '\\local_ltqplatform\\task\\cancel_reservation']));

        ['course' => $course2, 'cm' => $cm2] = $this->create_quiz();
        reservations::register($cm2, time() + 5 * DAYSECS, 90, 450, 2);
        ['cm' => $other] = $this->create_quiz();
        reservations::register($other, time() + 5 * DAYSECS, 90, 450, 2);
        delete_course($course2, false);
        $this->assertNull(reservations::get_for_cm($cm2->id));
        $this->assertNotNull(reservations::get_for_cm($other->id));
        $this->assertSame(1, $DB->count_records(reservations::TABLE));
    }

    /**
     * Deleting a person removes the reference, the registration stays.
     */
    public function test_user_deleted(): void {
        ['cm' => $cm] = $this->create_quiz();
        $this->configure_planner();
        $teacher = $this->getDataGenerator()->create_user();
        reservations::register($cm, time() + 5 * DAYSECS, 90, 450, (int) $teacher->id);
        delete_user($teacher);
        $this->assertSame(0, (int) reservations::get_for_cm($cm->id)->userid);
    }

    /**
     * The cleanup task deletes registrations 90 days after the exam, orphans and cleared levels after one year.
     */
    public function test_cleanup(): void {
        global $DB;
        ['cm' => $old] = $this->create_quiz();
        ['cm' => $recent] = $this->create_quiz();
        $this->configure_planner();
        $now = time();
        foreach ([$old->id => $now - 100 * DAYSECS, $recent->id => $now - 80 * DAYSECS] as $cmid => $start) {
            $DB->insert_record(reservations::TABLE, (object) ['uuid' => \core\uuid::generate(), 'cmid' => $cmid,
                'timestart' => $start, 'duration' => 60, 'participants' => 400, 'status' => 'confirmed', 'remoteid' => 'x',
                'userid' => 2, 'timecreated' => $start, 'timemodified' => $start]);
        }
        $DB->insert_record(reservations::TABLE, (object) ['uuid' => \core\uuid::generate(), 'cmid' => 999999,
            'timestart' => $now + DAYSECS, 'duration' => 60, 'participants' => 400, 'status' => 'confirmed', 'remoteid' => 'y',
            'userid' => 2, 'timecreated' => $now, 'timemodified' => $now]);
        $DB->insert_record('local_ltqplatform_limit', (object) ['limitkey' => 'users', 'level' => 80, 'value' => 1,
            'limitvalue' => 1, 'timereached' => $now - 400 * DAYSECS, 'timenotified' => 0, 'timecleared' => $now - 370 * DAYSECS]);
        $DB->insert_record('local_ltqplatform_limit', (object) ['limitkey' => 'users', 'level' => 100, 'value' => 1,
            'limitvalue' => 1, 'timereached' => $now - 400 * DAYSECS, 'timenotified' => 0, 'timecleared' => $now - 10 * DAYSECS]);
        $task = new \local_ltqplatform\task\cleanup();
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertNull(reservations::get_for_cm($old->id));
        $this->assertNotNull(reservations::get_for_cm($recent->id));
        $this->assertNull(reservations::get_for_cm(999999));
        $this->assertSame(1, $DB->count_records('local_ltqplatform_limit'));
        // Only the orphan of a future exam is cancelled at the planner.
        $tasks = $DB->get_records('task_adhoc', ['classname' => '\\local_ltqplatform\\task\\cancel_reservation']);
        $this->assertCount(1, $tasks);
        $this->assertSame('y', json_decode(reset($tasks)->customdata)->remoteid);
    }
    /**
     * Number of queued cancellations at the planner.
     *
     * @return \stdClass[] Custom data of the tasks.
     */
    private function queued_cancellations(): array {
        global $DB;
        $tasks = $DB->get_records('task_adhoc', ['classname' => '\\local_ltqplatform\\task\\cancel_reservation'], 'id');
        return array_values(array_map(fn($task) => json_decode($task->customdata), $tasks));
    }

    /**
     * During the exam the section only shows the state; saving the quiz with the old values, unchecking or changing
     * them neither fails nor cancels the reservation (QA-L0.1.0-001).
     */
    public function test_running_exam_is_locked(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $transport = $this->configure_planner();
        $this->setAdminUser();
        $clock = $this->mock_clock_with_frozen();
        $start = $clock->time() + 5 * DAYSECS;
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        $this->assertSame(reservations::STATUS_CONFIRMED, reservations::get_for_cm($cm->id)->status);
        \core\notification::fetch();

        $context = \context_module::instance($cm->id);
        $wrapper = $this->wrapper('quiz', $context, $cm->get_course_module_record());
        foreach ([-reservations::LOCK_BEFORE + 60, 10 * MINSECS, 90 * MINSECS + reservations::LOCK_AFTER] as $offset) {
            $clock->set_to($start + $offset);
            $this->assertTrue(reservations::is_locked(reservations::get_for_cm($cm->id)));
            $mform = new \MoodleQuickForm('test', 'post', '');
            exam_form::standard_elements($wrapper, $mform);
            $this->assertTrue($mform->elementExists('local_ltqplatform_examlocked'));
            $this->assertTrue($mform->elementExists('local_ltqplatform_examstatus'));
            $this->assertFalse($mform->elementExists(exam_form::FIELD_RESERVE));
            // Data of a form opened before the lock.
            $this->assertSame([], exam_form::validation($wrapper, (array) $this->moduleinfo($cm, $start)));
            $this->assertSame([], exam_form::validation($wrapper, (array) $this->moduleinfo($cm, $start, 600)));
            exam_form::edit_post_actions($this->moduleinfo($cm, $start, 450, 0), $course);
            exam_form::edit_post_actions($this->moduleinfo($cm, $start + HOURSECS, 600), $course);
            $record = reservations::get_for_cm($cm->id);
            $this->assertSame(reservations::STATUS_CONFIRMED, $record->status);
            $this->assertSame(450, (int) $record->participants);
            reservations::cancel($cm->id);
            $this->assertSame(reservations::STATUS_CONFIRMED, reservations::get_for_cm($cm->id)->status);
        }
        $this->assertSame([], $this->queued_cancellations());
        $this->assertCount(1, $transport->requests);
        $this->assertSame([], \core\notification::fetch());
    }

    /**
     * After the exam the quiz stays savable; the old date is shown and nothing is cancelled (QA-L0.1.0-001).
     */
    public function test_past_exam_stays_savable(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $transport = $this->configure_planner(new test_transport(test_transport::rejected(), test_transport::confirmed('res-5')));
        $this->setAdminUser();
        $clock = $this->mock_clock_with_frozen();
        $start = $clock->time() + 5 * DAYSECS;
        $messages = $this->redirectMessages();
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        $this->assertSame(reservations::STATUS_REJECTED, reservations::get_for_cm($cm->id)->status);
        $clock->set_to($start + 3 * HOURSECS);
        $this->assertSame(reservations::PHASE_OVER, reservations::phase(reservations::get_for_cm($cm->id)));

        $context = \context_module::instance($cm->id);
        $wrapper = $this->wrapper('quiz', $context, $cm->get_course_module_record());
        $mform = new \MoodleQuickForm('test', 'post', '');
        exam_form::standard_elements($wrapper, $mform);
        $this->assertTrue($mform->elementExists('local_ltqplatform_examover'));
        $this->assertSame(0, (int) $mform->getElement(exam_form::FIELD_RESERVE)->getValue());
        $this->assertGreaterThan($clock->time(), (int) $mform->_defaultValues[exam_form::FIELD_START]);

        // Saved with the box off, or with the values of a form opened before the exam.
        $this->assertSame([], exam_form::validation($wrapper, (array) $this->moduleinfo($cm, $start, 450, 0)));
        $this->assertSame([], exam_form::validation($wrapper, (array) $this->moduleinfo($cm, $start)));
        exam_form::edit_post_actions($this->moduleinfo($cm, $start, 450, 0), $course);
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        $this->assertSame(reservations::STATUS_REJECTED, reservations::get_for_cm($cm->id)->status);
        $this->assertSame([], $this->queued_cancellations());
        $this->assertCount(1, $transport->requests);

        // A new date can be registered.
        $newstart = $clock->time() + 5 * DAYSECS;
        $this->assertSame([], exam_form::validation($wrapper, (array) $this->moduleinfo($cm, $newstart)));
        exam_form::edit_post_actions($this->moduleinfo($cm, $newstart), $course);
        $this->assertSame('res-5', reservations::get_for_cm($cm->id)->remoteid);
        $messages->close();
    }

    /**
     * Saving the quiz unchanged neither checks, sends nor notifies again, also after a change of the threshold
     * (QA-L0.1.0-001 and -002).
     */
    public function test_unchanged_save_does_not_resend(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $this->setAdminUser();
        $clock = $this->mock_clock_with_frozen();
        $start = $clock->time() + 5 * DAYSECS;
        $context = \context_module::instance($cm->id);
        $wrapper = $this->wrapper('quiz', $context, $cm->get_course_module_record());
        foreach ([test_transport::rejected(), ['status' => 0]] as $answer) {
            $transport = $this->configure_planner(new test_transport($answer));
            $messages = $this->redirectMessages();
            $clock->bump(reservations::THROTTLE);
            $start += HOURSECS;
            for ($i = 0; $i < 3; $i++) {
                $clock->bump(reservations::THROTTLE);
                exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
            }
            $this->assertCount(1, $transport->requests);
            $this->assertCount(count(notifier::recipients()), $messages->get_messages());
            $messages->close();
        }
        $this->force('examthreshold', 1000);
        $this->assertSame([], exam_form::validation($wrapper, (array) $this->moduleinfo($cm, $start)));
        $this->assertArrayHasKey(
            exam_form::FIELD_PARTICIPANTS,
            exam_form::validation($wrapper, (array) $this->moduleinfo($cm, $start, 451))
        );
    }

    /**
     * After a request without a clear answer, a change or the deletion cancels the reference at the planner, so that
     * no orphaned reservation stays there (QA-L0.1.0-003).
     */
    public function test_unanswered_request_is_cancelled_by_reference(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $transport = $this->configure_planner(new test_transport(
            ['status' => 0],
            test_transport::confirmed('res-7'),
            ['status' => 204]
        ));
        $this->setAdminUser();
        $clock = $this->mock_clock_with_frozen();
        $start = $clock->time() + 5 * DAYSECS;
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        $first = reservations::get_for_cm($cm->id);
        $this->assertSame(reservations::STATUS_UNCONFIRMED, $first->status);

        $clock->bump(reservations::THROTTLE);
        exam_form::edit_post_actions($this->moduleinfo($cm, $start, 500), $course);
        $this->assertEquals([(object) ['reference' => $first->uuid]], $this->queued_cancellations());
        $this->assertNotSame($first->uuid, reservations::get_for_cm($cm->id)->uuid);

        ob_start();
        $this->runAdhocTasks(\local_ltqplatform\task\cancel_reservation::class);
        ob_end_clean();
        $delete = end($transport->requests);
        $this->assertSame('DELETE', $delete['method']);
        $this->assertSame(
            'https://planner.example.org/api/v1/instances/' . self::INSTANCE . '/exam-reservations?reference=' . $first->uuid,
            $delete['url']
        );

        // A request that was never answered is also cancelled when the quiz is deleted.
        ['cm' => $other] = $this->create_quiz();
        $this->configure_planner(new test_transport(['status' => 0]));
        reservations::register($other, $start, 90, 450, 2);
        $uuid = reservations::get_for_cm($other->id)->uuid;
        reservations::delete_for_cms([$other->id]);
        $this->assertEquals([(object) ['reference' => $uuid]], $this->queued_cancellations());
    }

    /**
     * A change shortly after the last request is stored and sent by an ad-hoc task (QA-L0.1.0-008).
     */
    public function test_requests_are_throttled(): void {
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $transport = $this->configure_planner(new test_transport(
            test_transport::confirmed('res-1'),
            test_transport::confirmed('res-2'),
            ['status' => 204]
        ));
        $this->setAdminUser();
        $clock = $this->mock_clock_with_frozen();
        $start = $clock->time() + 5 * DAYSECS;
        $messages = $this->redirectMessages();
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        foreach ([500, 550, 600] as $participants) {
            $clock->bump(5);
            exam_form::edit_post_actions($this->moduleinfo($cm, $start, $participants), $course);
        }
        $record = reservations::get_for_cm($cm->id);
        $this->assertSame(reservations::STATUS_UNCONFIRMED, $record->status);
        $this->assertSame(reservations::REASON_DEFERRED, $record->message);
        $this->assertSame(600, (int) $record->participants);
        $this->assertStringContainsString(
            get_string('status_unconfirmed_deferred', 'local_ltqplatform'),
            reservations::status_text($record)
        );
        $this->assertCount(1, $transport->requests, 'Only the first request reached the planner.');
        $this->assertCount(1, $this->queued_cancellations(), 'Only the confirmed reservation is cancelled.');
        $this->assertCount(0, $messages->get_messages(), 'A stored change does not notify.');

        $clock->bump(reservations::THROTTLE);
        $task = new \local_ltqplatform\task\send_reservation();
        $task->set_custom_data(['cmid' => $cm->id]);
        ob_start();
        $task->execute();
        ob_end_clean();
        $record = reservations::get_for_cm($cm->id);
        $this->assertSame(reservations::STATUS_CONFIRMED, $record->status);
        $this->assertSame('res-2', $record->remoteid);
        $this->assertCount(2, $transport->requests);
        $messages->close();
    }

    /**
     * The uninstallation cancels reservations of exams that are not over and stops at the first failure
     * (QA-L0.1.0-009).
     */
    public function test_cancel_all_remote(): void {
        global $DB;
        $now = time();
        $records = [
            ['status' => 'confirmed', 'remoteid' => 'res-a', 'timestart' => $now + DAYSECS, 'message' => null],
            ['status' => 'unconfirmed', 'remoteid' => null, 'timestart' => $now + 2 * DAYSECS, 'message' => 'unreachable'],
            ['status' => 'unconfirmed', 'remoteid' => null, 'timestart' => $now + 2 * DAYSECS, 'message' => 'deferred'],
            ['status' => 'confirmed', 'remoteid' => 'res-old', 'timestart' => $now - 2 * DAYSECS, 'message' => null],
            ['status' => 'cancelled', 'remoteid' => null, 'timestart' => $now + DAYSECS, 'message' => null],
            ['status' => 'rejected', 'remoteid' => null, 'timestart' => $now + DAYSECS, 'message' => 'quota'],
        ];
        foreach ($records as $i => $record) {
            $DB->insert_record(reservations::TABLE, (object) ($record + ['uuid' => \core\uuid::generate(), 'cmid' => 1000 + $i,
                'duration' => 60, 'participants' => 400, 'userid' => 2, 'timecreated' => $now, 'timemodified' => $now]));
        }
        $transport = $this->configure_planner(new test_transport(['status' => 204]));
        $this->assertSame(['cancelled' => 2, 'failed' => 0, 'remaining' => 0], reservations::cancel_all_remote());
        $this->assertStringEndsWith('/exam-reservations/res-a', $transport->requests[0]['url']);
        $this->assertStringContainsString('?reference=', $transport->requests[1]['url']);

        $transport = $this->configure_planner(new test_transport(['status' => 0]));
        $this->assertSame(['cancelled' => 0, 'failed' => 1, 'remaining' => 1], reservations::cancel_all_remote());
        $this->assertCount(1, $transport->requests);
    }

    /**
     * Messages to the administration use the time zone of each recipient (QA-L0.1.0-012).
     */
    public function test_messages_in_time_zone_of_recipient(): void {
        global $DB;
        ['course' => $course, 'cm' => $cm] = $this->create_quiz();
        $this->configure_planner(new test_transport(test_transport::rejected()));
        $DB->set_field('user', 'timezone', 'Pacific/Auckland', ['id' => get_admin()->id]);
        $manager = $this->getDataGenerator()->create_user(['timezone' => 'America/New_York']);
        $this->getDataGenerator()->role_assign(
            $DB->get_field('role', 'id', ['shortname' => 'manager']),
            $manager->id,
            \context_system::instance()->id
        );
        $this->setUser($manager);
        $start = time() + 5 * DAYSECS;
        $messages = $this->redirectMessages();
        exam_form::edit_post_actions($this->moduleinfo($cm, $start), $course);
        $byuser = [];
        foreach ($messages->get_messages() as $message) {
            $byuser[(int) $message->useridto] = $message->fullmessage;
        }
        $format = get_string('strftimedatetime', 'langconfig');
        $this->assertStringContainsString(userdate($start, $format, 'Pacific/Auckland'), $byuser[(int) get_admin()->id]);
        $this->assertStringContainsString(userdate($start, $format, 'America/New_York'), $byuser[(int) $manager->id]);
        $this->assertNotSame(userdate($start, $format, 'Pacific/Auckland'), userdate($start, $format, 'America/New_York'));
        $messages->close();
    }
}
