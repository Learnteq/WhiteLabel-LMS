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

namespace theme_ltq\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * Tests of the submission status of an assignment (US-E06-017, package 2b).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(assign_status::class)]
final class assign_status_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Learner. */
    private \stdClass $student;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
    }

    /**
     * Create an assignment with file submissions.
     *
     * @param array $settings Further settings.
     * @return \assign
     */
    private function create_assign(array $settings = []): \assign {
        $instance = $this->getDataGenerator()->create_module('assign', array_merge([
            'course' => $this->course->id,
            'name' => 'Essay',
            'duedate' => time() + DAYSECS,
            'assignsubmission_file_enabled' => 1,
            'assignsubmission_file_maxfiles' => 2,
            'assignsubmission_file_maxsizebytes' => 1000000,
            'assignsubmission_onlinetext_enabled' => 0,
            'submissiondrafts' => 1,
        ], $settings));
        $cm = get_coursemodule_from_instance('assign', $instance->id);
        return new \assign(\context_module::instance($cm->id), $cm, $this->course);
    }

    /**
     * Upload a file as the learner (draft or submission, depending on the setting submissiondrafts).
     *
     * @param \assign $assign Assignment.
     */
    private function upload(\assign $assign): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_assign');
        $generator->create_submission([
            'userid' => $this->student->id,
            'cmid' => $assign->get_course_module()->id,
            'file' => 'lib/tests/fixtures/gd-logo.png',
        ]);
    }

    /**
     * Page of the assignment.
     *
     * @param \assign $assign Assignment.
     * @return \moodle_page
     */
    private function page(\assign $assign): \moodle_page {
        $page = new \moodle_page();
        $page->set_cm($assign->get_course_module(), $this->course);
        $page->set_pagetype('mod-assign-view');
        $page->set_url('/mod/assign/view.php', ['id' => $assign->get_course_module()->id]);
        return $page;
    }

    /**
     * Nothing submitted yet: status as text and "Add submission".
     */
    public function test_none(): void {
        $assign = $this->create_assign();
        $this->setUser($this->student);
        $context = assign_status::export($this->page($assign));
        $this->assertSame(assign_status::NONE, $context['state']);
        $this->assertSame('Essay: ' . get_string('assignstatus:none', 'theme_ltq'), $context['heading']);
        $this->assertStringContainsString('action=editsubmission', $context['actions'][0]['url']);
    }

    /**
     * Draft with a file: "Draft, not submitted yet" and "Submit now" to the confirmation of the core (AK1).
     */
    public function test_draft(): void {
        $assign = $this->create_assign();
        $this->upload($assign);
        $this->setUser($this->student);
        $context = assign_status::export($this->page($assign));
        $this->assertSame(assign_status::DRAFT, $context['state']);
        $this->assertSame('Essay: ' . get_string('assignstatus:draft', 'theme_ltq'), $context['heading']);
        $this->assertCount(1, $context['actions']);
        $this->assertSame(get_string('assignstatus:submitnow', 'theme_ltq'), $context['actions'][0]['label']);
        $this->assertStringContainsString('action=submit', $context['actions'][0]['url']);
        $this->assertSame([['name' => 'gd-logo.png']], $context['files']);
    }

    /**
     * Submitted: date and time in the language and time zone of the person and the file names (AK2).
     */
    public function test_submitted(): void {
        $assign = $this->create_assign(['submissiondrafts' => 0]);
        $this->upload($assign);
        $this->setUser($this->student);
        $context = assign_status::export($this->page($assign));
        $this->assertSame(assign_status::SUBMITTED, $context['state']);
        $submission = $assign->get_user_submission($this->student->id, false);
        $expected = get_string('assignstatus:submittedon', 'theme_ltq', assign_status::date_parts((int) $submission->timemodified));
        $this->assertSame([$expected], $context['details']);
        $this->assertSame([], $context['actions']);
        $this->assertSame('i/checked', $context['icon']);
        $this->assertTrue($context['hasfiles']);
    }

    /**
     * Due date passed with a draft only: "Not submitted", no check mark, with the next step (AK3).
     */
    public function test_overdue(): void {
        $assign = $this->create_assign(['duedate' => time() - DAYSECS, 'cutoffdate' => time() - HOURSECS]);
        $this->upload($assign);
        $this->setUser($this->student);
        $context = assign_status::export($this->page($assign));
        $this->assertSame(assign_status::OVERDUE, $context['state']);
        $this->assertSame('i/warning', $context['icon']);
        $this->assertSame([], $context['actions']);
        $this->assertSame(get_string('assignstatus:next:contact', 'theme_ltq'), $context['next']);
        $this->assertStringNotContainsString(get_string('assignstatus:submitted', 'theme_ltq') . ' ', $context['heading']);
    }

    /**
     * An extension moves the due date of the person.
     */
    public function test_extension(): void {
        $assign = $this->create_assign(['duedate' => time() - DAYSECS]);
        $this->upload($assign);
        $flags = $assign->get_user_flags($this->student->id, true);
        $flags->extensionduedate = time() + DAYSECS;
        $assign->update_user_flags($flags);
        $this->setUser($this->student);
        $this->assertSame(assign_status::DRAFT, assign_status::status($assign, (int) $this->student->id)['state']);
    }

    /**
     * Graded and released.
     */
    public function test_graded(): void {
        $assign = $this->create_assign(['submissiondrafts' => 0]);
        $this->upload($assign);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $grade = $assign->get_user_grade($this->student->id, true);
        $grade->grade = 80;
        $assign->update_grade($grade);
        $this->setUser($this->student);
        $this->assertSame(assign_status::GRADED, assign_status::status($assign, (int) $this->student->id)['state']);
    }

    /**
     * No area for team submissions, without submission plugins and for people who cannot submit (AK5).
     */
    public function test_fallbacks(): void {
        $team = $this->create_assign(['teamsubmission' => 1]);
        $this->setUser($this->student);
        $this->assertNull(assign_status::export($this->page($team)));

        $noplugins = $this->create_assign(['assignsubmission_file_enabled' => 0]);
        $this->assertNull(assign_status::export($this->page($noplugins)));

        $assign = $this->create_assign();
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertNull(assign_status::export($this->page($assign)));
    }

    /**
     * Without the submission step there is no draft state, an upload is a submission.
     */
    public function test_without_submission_step(): void {
        $assign = $this->create_assign(['submissiondrafts' => 0]);
        $this->setUser($this->student);
        $this->assertSame(assign_status::NONE, assign_status::status($assign, (int) $this->student->id)['state']);
        $this->upload($assign);
        $this->assertSame(assign_status::SUBMITTED, assign_status::status($assign, (int) $this->student->id)['state']);
    }
    /**
     * The name of the activity is escaped once, by the template (QA-TH0.3.0-007).
     */
    public function test_heading_escaped_once(): void {
        global $PAGE;
        $assign = $this->create_assign(['name' => 'Q&A']);
        $this->setUser($this->student);
        $context = assign_status::export($this->page($assign));
        $this->assertStringStartsWith('Q&A: ', $context['heading']);
        $html = $PAGE->get_renderer('core')->render_from_template('theme_ltq/assign_submission_status', $context);
        $this->assertStringContainsString('Q&amp;A: ', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        // Level 2 directly below the heading of the activity (design 04, QA-TH0.3.0-013).
        $this->assertStringContainsString('<h2 class="ltq-assign-status__heading"', $html);
    }

    /**
     * Day and month keep their leading zero in the time zone of the person (QA-TH0.3.0-012).
     */
    public function test_date_parts_leading_zero(): void {
        $user = $this->getDataGenerator()->create_user(['timezone' => 'Europe/Berlin']);
        $this->setUser($user);
        // 2 December 2026, 09:05 UTC is 10:05 in Berlin.
        $parts = assign_status::date_parts(gmmktime(9, 5, 0, 12, 2, 2026));
        $this->assertSame('02/12/2026', $parts->date);
        $this->assertSame('10:05', $parts->time);
    }

    /**
     * Submitting sends the receipt of the core when the site setting is on (AK-P2b-2, QA-TH0.3.0-020).
     */
    public function test_submission_receipt(): void {
        set_config('submissionreceipts', 1, 'assign');
        $assign = $this->create_assign();
        $this->upload($assign);
        $this->setUser($this->student);
        $sink = $this->redirectMessages();
        $notices = [];
        $this->assertTrue($assign->submit_for_grading((object) ['userid' => $this->student->id], $notices));
        $messages = $sink->get_messages();
        $sink->close();
        $receipts = array_filter(
            $messages,
            fn(\stdClass $message): bool => $message->component === 'mod_assign'
                && $message->eventtype === 'assign_notification' && (int) $message->useridto === (int) $this->student->id
        );
        $this->assertCount(1, $receipts);
        $context = assign_status::export($this->page($assign));
        $this->assertSame(assign_status::SUBMITTED, $context['state']);
        $this->assertSame([['name' => 'gd-logo.png']], $context['files']);
    }
}
