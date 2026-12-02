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

namespace local_ltqfeedback\tests;

use local_ltqfeedback\local\compat;

/**
 * Common set-up of the tests of local_ltqfeedback: courses, participants, assignments with grades and feedback,
 * manual grade items and activities graded through the gradebook.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class feedback_testcase extends \advanced_testcase {
    /** @var int Frozen time of the tests (Monday, 7 December 2026, 08:00 UTC). */
    protected const NOW = 1796630400;

    /** @var \frozen_clock Clock of the tests. */
    protected \frozen_clock $clock;

    /**
     * Reset the database and freeze the clock.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        require_once($CFG->libdir . '/gradelib.php');
        $this->clock = $this->mock_clock_with_frozen(self::NOW);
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
     * Course.
     *
     * @param array $record Further fields.
     * @return \stdClass
     */
    protected function create_course(array $record = []): \stdClass {
        return $this->getDataGenerator()->create_course($record);
    }

    /**
     * Person enrolled in courses with a role.
     *
     * @param \stdClass[] $courses Courses.
     * @param string $role Short name of the role.
     * @param array $record Further fields of the account.
     * @return \stdClass
     */
    protected function create_user_in(array $courses, string $role = 'student', array $record = []): \stdClass {
        $user = $this->getDataGenerator()->create_user($record);
        foreach ($courses as $course) {
            $this->getDataGenerator()->enrol_user($user->id, $course->id, $role);
        }
        return $user;
    }

    /**
     * Assignment with online text, feedback comments and feedback files.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param array $record Further fields.
     * @return \stdClass Module record with cmid.
     */
    protected function create_assign(\stdClass $course, string $name, array $record = []): \stdClass {
        return $this->getDataGenerator()->create_module('assign', $record + [
            'course' => $course->id,
            'name' => $name,
            'assignsubmission_onlinetext_enabled' => 1,
            'assignfeedback_comments_enabled' => 1,
            'assignfeedback_file_enabled' => 1,
            'submissiondrafts' => 0,
            'grade' => 100,
        ]);
    }

    /**
     * The assignment object of the core.
     *
     * @param \stdClass $assign Module record.
     * @return \assign
     */
    protected function assign_object(\stdClass $assign): \assign {
        [$course, $cm] = get_course_and_cm_from_cmid($assign->cmid, 'assign');
        return new \assign(\context_module::instance($cm->id), $cm, $course);
    }

    /**
     * Grade a participant in an assignment as a grader does in the grading form, with feedback comment and an optional
     * workflow state, and set the time of the gradebook entry.
     *
     * @param \stdClass $assign Module record.
     * @param \stdClass $user Participant.
     * @param float|null $value Grade, null for feedback without grade.
     * @param string $feedback Feedback comment.
     * @param int|null $time Time of the gradebook entry, null to keep it.
     * @param string|null $workflowstate Workflow state for assignments with marking workflow.
     * @param \stdClass|null $grader Grader, the admin without one.
     * @return \stdClass Grade of mod_assign.
     */
    protected function grade_assign(
        \stdClass $assign,
        \stdClass $user,
        ?float $value,
        string $feedback = '',
        ?int $time = null,
        ?string $workflowstate = null,
        ?\stdClass $grader = null
    ): \stdClass {
        global $USER;
        $current = $USER;
        if ($grader) {
            $this->setUser($grader);
        } else {
            $this->setAdminUser();
        }
        $object = $this->assign_object($assign);
        $data = (object) [
            'attemptnumber' => -1,
            'assignfeedbackcomments_editor' => [
                'text' => $feedback,
                'format' => FORMAT_HTML,
                'itemid' => file_get_unused_draft_itemid(),
            ],
        ];
        if ($value !== null) {
            $data->grade = $value;
        }
        if ($workflowstate !== null) {
            $data->workflowstate = $workflowstate;
        }
        $object->save_grade($user->id, $data);
        $this->setUser($current);
        if ($time !== null) {
            $this->set_grade_time('assign', (int) $assign->id, $user, $time);
        }
        return $object->get_user_grade($user->id, false);
    }

    /**
     * Add a feedback file to the grade of a participant in an assignment.
     *
     * @param \stdClass $assign Module record.
     * @param \stdClass $grade Grade of mod_assign.
     * @param string $filename File name.
     * @return void
     */
    protected function add_feedback_file(\stdClass $assign, \stdClass $grade, string $filename): void {
        get_file_storage()->create_file_from_string([
            'contextid' => \context_module::instance($assign->cmid)->id,
            'component' => 'assignfeedback_file',
            'filearea' => 'feedback_files',
            'itemid' => $grade->id,
            'filepath' => '/',
            'filename' => $filename,
        ], 'Annotated feedback');
    }

    /**
     * Manual grade item of the gradebook.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param array $record Further fields.
     * @return \grade_item
     */
    protected function create_manual_item(\stdClass $course, string $name, array $record = []): \grade_item {
        $item = $this->getDataGenerator()->create_grade_item($record + [
            'courseid' => $course->id,
            'itemname' => $name,
            'grademax' => 100,
        ]);
        return \grade_item::fetch(['id' => $item->id]);
    }

    /**
     * Grade of a participant in a manual grade item, with feedback and time.
     *
     * @param \grade_item $item Grade item.
     * @param \stdClass $user Participant.
     * @param float|null $value Grade.
     * @param string $feedback Feedback.
     * @param int|null $time Time of the grade.
     * @return \grade_grade
     */
    protected function grade_manual(
        \grade_item $item,
        \stdClass $user,
        ?float $value,
        string $feedback = '',
        ?int $time = null
    ): \grade_grade {
        global $DB;
        $item->update_final_grade($user->id, $value, 'test', $feedback === '' ? false : $feedback, FORMAT_HTML);
        $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $user->id]);
        if ($time !== null) {
            $DB->set_field('grade_grades', 'timemodified', $time, ['id' => $grade->id]);
        }
        return $grade;
    }

    /**
     * Grade of a participant pushed to the gradebook by an activity, as modules without own feedback do.
     *
     * @param \stdClass $module Module record.
     * @param string $modname Module name.
     * @param \stdClass $user Participant.
     * @param float $value Grade.
     * @param int $itemnumber Item number.
     * @param int|null $time Time of the grade.
     * @return void
     */
    protected function grade_module(
        \stdClass $module,
        string $modname,
        \stdClass $user,
        float $value,
        int $itemnumber = 0,
        ?int $time = null
    ): void {
        grade_update('mod/' . $modname, $module->course, 'mod', $modname, $module->id, $itemnumber, [
            'userid' => $user->id,
            'rawgrade' => $value,
        ]);
        if ($time !== null) {
            $this->set_grade_time($modname, (int) $module->id, $user, $time, $itemnumber);
        }
    }

    /**
     * Set the time of the gradebook entry of a participant in an activity.
     *
     * @param string $modname Module name.
     * @param int $instance Instance id.
     * @param \stdClass $user Participant.
     * @param int $time Time.
     * @param int $itemnumber Item number.
     * @return void
     */
    protected function set_grade_time(string $modname, int $instance, \stdClass $user, int $time, int $itemnumber = 0): void {
        global $DB;
        $itemid = $DB->get_field('grade_items', 'id', [
            'itemtype' => 'mod',
            'itemmodule' => $modname,
            'iteminstance' => $instance,
            'itemnumber' => $itemnumber,
        ], MUST_EXIST);
        $DB->set_field('grade_grades', 'timemodified', $time, ['itemid' => $itemid, 'userid' => $user->id]);
    }

    /**
     * Grade item of an activity.
     *
     * @param string $modname Module name.
     * @param int $instance Instance id.
     * @param int $itemnumber Item number.
     * @return \grade_item
     */
    protected function module_item(string $modname, int $instance, int $itemnumber = 0): \grade_item {
        return \grade_item::fetch([
            'itemtype' => 'mod',
            'itemmodule' => $modname,
            'iteminstance' => $instance,
            'itemnumber' => $itemnumber,
        ]);
    }

    /**
     * Entries indexed by name.
     *
     * @param array[] $entries Entries of the finder or of the listing.
     * @return array
     */
    protected function by_name(array $entries): array {
        return array_column($entries, null, 'name');
    }
}
