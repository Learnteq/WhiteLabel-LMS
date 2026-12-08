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
 * Tests of the grading progress of an assignment (US-E06-009 AK1, package 2a).
 *
 * The times are relative to now, so the results do not depend on the version or the date.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(assign_progress::class)]
final class assign_progress_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Teacher. */
    private \stdClass $teacher;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
    }

    /**
     * Create an assignment with a due date one day ago.
     *
     * @param array $settings Further settings of the assignment.
     * @return \assign
     */
    private function create_assign(array $settings = []): \assign {
        $instance = $this->getDataGenerator()->create_module('assign', array_merge([
            'course' => $this->course->id,
            'duedate' => time() - DAYSECS,
            'assignsubmission_onlinetext_enabled' => 1,
            'submissiondrafts' => 0,
        ], $settings));
        $cm = get_coursemodule_from_instance('assign', $instance->id);
        return new \assign(\context_module::instance($cm->id), $cm, $this->course);
    }

    /**
     * Store a submission with a given status and time.
     *
     * @param \assign $assign Assignment.
     * @param int $userid User id.
     * @param string $status Status.
     * @param int $time Time of the submission.
     * @return \stdClass Submission.
     */
    private function submit(\assign $assign, int $userid, string $status, int $time): \stdClass {
        global $DB;
        $submission = $assign->get_user_submission($userid, true);
        $submission->status = $status;
        $submission->timemodified = $time;
        $DB->update_record('assign_submission', $submission);
        return $submission;
    }

    /**
     * Grade a person now.
     *
     * @param \assign $assign Assignment.
     * @param int $userid User id.
     */
    private function grade(\assign $assign, int $userid): void {
        $this->setUser($this->teacher);
        $grade = $assign->get_user_grade($userid, true);
        $grade->grade = 50;
        $assign->update_grade($grade);
    }

    /**
     * Graded, late, without submission, with an extension and with a user override.
     */
    public function test_counts(): void {
        global $DB;
        $assign = $this->create_assign();
        $due = (int) $assign->get_instance()->duedate;
        $graded = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $late = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $none = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $extension = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $override = $this->getDataGenerator()->create_and_enrol($this->course, 'student');

        $this->submit($assign, $graded->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, $due - HOURSECS);
        $this->grade($assign, $graded->id);
        $this->submit($assign, $late->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, $due + HOURSECS);
        $this->submit($assign, $extension->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, $due + HOURSECS);
        $flags = $assign->get_user_flags($extension->id, true);
        $flags->extensionduedate = $due + 2 * HOURSECS;
        $assign->update_user_flags($flags);
        $DB->insert_record('assign_overrides', (object) [
            'assignid' => $assign->get_instance()->id,
            'userid' => $override->id,
            'duedate' => $due + 3 * HOURSECS,
        ]);
        $this->submit($assign, $override->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, $due + 2 * HOURSECS);

        $counts = assign_progress::counts($assign);
        $this->assertSame(5, $counts['total']);
        $this->assertSame(4, $counts['submitted']);
        $this->assertSame(1, $counts['graded']);
        $this->assertSame(3, $counts['needgrading']);
        $this->assertSame(1, $counts['late']);
        $this->assertSame(1, $counts['nosubmission']);
        // The core counts the same submissions as needing grading.
        $this->assertSame($assign->count_submissions_need_grading(0), $counts['needgrading']);
    }

    /**
     * A draft is no submission; a submission changed after grading needs grading again.
     */
    public function test_draft_and_regrade(): void {
        $assign = $this->create_assign(['submissiondrafts' => 1]);
        $due = (int) $assign->get_instance()->duedate;
        $draft = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $changed = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->submit($assign, $draft->id, ASSIGN_SUBMISSION_STATUS_DRAFT, $due - HOURSECS);
        $this->submit($assign, $changed->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, $due - HOURSECS);
        $this->grade($assign, $changed->id);
        $this->submit($assign, $changed->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, time() + MINSECS);

        $counts = assign_progress::counts($assign);
        $this->assertSame(2, $counts['total']);
        $this->assertSame(1, $counts['submitted']);
        $this->assertSame(0, $counts['graded']);
        $this->assertSame(1, $counts['needgrading']);
        $this->assertSame(1, $counts['nosubmission']);
    }

    /**
     * Number of rows of the grading table of the core with one of its filters.
     *
     * @param \assign $assign Assignment.
     * @param string $filter Filter of the core, such as ASSIGN_FILTER_GRADED.
     * @return int
     */
    private function core_filter_rows(\assign $assign, string $filter): int {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/mod/assign/gradingtable.php');
        $PAGE = new \moodle_page();
        $PAGE->set_cm($assign->get_course_module(), $this->course);
        $PAGE->set_url('/mod/assign/view.php', ['id' => $assign->get_course_module()->id, 'action' => 'grading']);
        $this->setUser($this->teacher);
        $table = new \assign_grading_table($assign, 100, $filter, 0, false);
        $table->setup();
        $table->query_db(100, false);
        return count($table->rawdata);
    }

    /**
     * A graded draft and a grade without submission count as graded, as in the filter of the core (QA-TH0.3.0-001).
     */
    public function test_counts_match_core_filters(): void {
        $assign = $this->create_assign(['submissiondrafts' => 1]);
        $due = (int) $assign->get_instance()->duedate;
        $draft = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $nothing = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $submitted = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $open = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->submit($assign, $draft->id, ASSIGN_SUBMISSION_STATUS_DRAFT, $due - 2 * HOURSECS);
        $this->grade($assign, $draft->id);
        $this->grade($assign, $nothing->id);
        $this->submit($assign, $submitted->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, $due - 2 * HOURSECS);
        $this->grade($assign, $submitted->id);
        $this->submit($assign, $open->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, $due - HOURSECS);

        $counts = assign_progress::counts($assign);
        $this->assertSame($this->core_filter_rows($assign, ASSIGN_FILTER_GRADED), $counts['graded']);
        $this->assertSame($this->core_filter_rows($assign, ASSIGN_FILTER_REQUIRE_GRADING), $counts['needgrading']);
        $this->assertSame($this->core_filter_rows($assign, ASSIGN_FILTER_NOT_SUBMITTED), $counts['nosubmission']);
        // Like in the core, the graded draft is graded and without submission at the same time.
        $this->assertGreaterThan($counts['total'], $counts['graded'] + $counts['needgrading'] + $counts['nosubmission']);
    }

    /**
     * The number of queries does not grow with the number of participants, also with overrides (QA-TH0.3.0-002).
     */
    public function test_counts_query_count(): void {
        global $DB;
        $assign = $this->create_assign();
        $due = (int) $assign->get_instance()->duedate;
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $DB->insert_record('assign_overrides', (object) [
            'assignid' => $assign->get_instance()->id, 'groupid' => $group->id, 'sortorder' => 1,
            'duedate' => $due + 3 * HOURSECS,
        ]);
        $measure = function (int $learners) use ($assign, $due, $group, $DB): int {
            for ($i = 0; $i < $learners; $i++) {
                $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
                $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
                $this->submit($assign, $user->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, $due + HOURSECS);
            }
            $fresh = new \assign($assign->get_context(), $assign->get_course_module(), $this->course);
            $fresh->list_participants(0, true);
            $before = $DB->perf_get_queries();
            assign_progress::counts($fresh);
            return $DB->perf_get_queries() - $before;
        };
        $few = $measure(5);
        $many = $measure(15);
        $this->assertSame($few, $many);
    }

    /**
     * Group override, user override before group override, and an override without due date.
     */
    public function test_due_dates_overrides(): void {
        global $DB;
        $assign = $this->create_assign();
        $due = (int) $assign->get_instance()->duedate;
        $plain = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $member = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $both = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $empty = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $first = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $second = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        foreach ([$member, $both, $empty] as $user) {
            $this->getDataGenerator()->create_group_member(['groupid' => $first->id, 'userid' => $user->id]);
            $this->getDataGenerator()->create_group_member(['groupid' => $second->id, 'userid' => $user->id]);
        }
        $assignid = $assign->get_instance()->id;
        $DB->insert_record('assign_overrides', (object) [
            'assignid' => $assignid, 'groupid' => $second->id, 'sortorder' => 2, 'duedate' => $due + 5 * HOURSECS,
        ]);
        $DB->insert_record('assign_overrides', (object) [
            'assignid' => $assignid, 'groupid' => $first->id, 'sortorder' => 1, 'duedate' => $due + 4 * HOURSECS,
        ]);
        $DB->insert_record('assign_overrides', (object) [
            'assignid' => $assignid, 'userid' => $both->id, 'duedate' => $due + 6 * HOURSECS,
        ]);
        $DB->insert_record('assign_overrides', (object) [
            'assignid' => $assignid, 'userid' => $empty->id, 'cutoffdate' => $due + 7 * HOURSECS,
        ]);
        $dues = assign_progress::due_dates($assign, [(int) $plain->id, (int) $member->id, (int) $both->id, (int) $empty->id]);
        foreach ([$plain, $member, $both, $empty] as $user) {
            // Same result as the core API of mod_assign for each person.
            $check = new \assign($assign->get_context(), $assign->get_course_module(), $this->course);
            $check->update_effective_access($user->id);
            $this->assertSame((int) $check->get_instance($user->id)->duedate, $dues[(int) $user->id]);
        }
        $this->assertSame($due + 4 * HOURSECS, $dues[(int) $member->id]);
        $this->assertSame($due + 6 * HOURSECS, $dues[(int) $both->id]);
    }

    /**
     * The area is shown to people who grade on the main page of the assignment, with the filters of the core.
     */
    public function test_export(): void {
        global $PAGE;
        $assign = $this->create_assign();
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->submit($assign, $student->id, ASSIGN_SUBMISSION_STATUS_SUBMITTED, time() - HOURSECS);
        $cm = $assign->get_course_module();

        $PAGE = new \moodle_page();
        $PAGE->set_cm($cm, $this->course);
        $PAGE->set_pagetype('mod-assign-view');
        $PAGE->set_url('/mod/assign/view.php', ['id' => $cm->id]);
        $this->setUser($this->teacher);
        $context = assign_progress::export($PAGE);
        $this->assertNotNull($context);
        $this->assertSame(get_string('gradingprogress:summary', 'theme_ltq', (object) [
            'graded' => 0, 'total' => 1, 'late' => 1, 'nosubmission' => 0,
        ]), $context['summary']);
        $statuses = array_column($context['links'], 'status');
        $this->assertSame(['requiregrading', 'graded', 'notsubmitted'], $statuses);
        foreach ($context['links'] as $link) {
            $this->assertStringContainsString('action=grading', $link['url']);
            $this->assertStringContainsString('status=' . $link['status'], $link['url']);
        }
        $html = $PAGE->get_renderer('core')->render_from_template('theme_ltq/assign_grading_progress', $context);
        $this->assertStringContainsString('data-region="ltq-grading-progress"', $html);

        // Learners see nothing.
        $this->setUser($student);
        $this->assertNull(assign_progress::export($PAGE));

        // Not on other pages of the assignment.
        $this->setUser($this->teacher);
        $PAGE = new \moodle_page();
        $PAGE->set_cm($cm, $this->course);
        $PAGE->set_pagetype('mod-assign-grading');
        $this->assertNull(assign_progress::export($PAGE));
    }

    /**
     * Team submissions are left to the summary of the core.
     */
    public function test_team_submission(): void {
        global $PAGE;
        $assign = $this->create_assign(['teamsubmission' => 1]);
        $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $PAGE = new \moodle_page();
        $PAGE->set_cm($assign->get_course_module(), $this->course);
        $PAGE->set_pagetype('mod-assign-view');
        $this->setUser($this->teacher);
        $this->assertNull(assign_progress::export($PAGE));
    }
}
