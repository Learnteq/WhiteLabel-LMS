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

namespace block_ltqgrading\tests;

use block_ltqgrading\local\compat;
use block_ltqgrading\local\sources;
use block_ltqgrading\local\store;

/**
 * Common set-up of the tests of block_ltqgrading: courses, teachers, participants, assignments with submissions and
 * grades, quizzes with essay questions and graded forums.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class grading_testcase extends \advanced_testcase {
    /** @var int Frozen time of the tests (Monday, 7 December 2026, 08:00 UTC). */
    protected const NOW = 1796630400;

    /** @var \frozen_clock Clock of the tests. */
    protected \frozen_clock $clock;

    /**
     * Reset the database, freeze the clock and start without cached entries.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $this->clock = $this->mock_clock_with_frozen(self::NOW);
        compat::override_for_testing(null);
        sources::reset();
        store::purge();
        $this->setAdminUser();
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        sources::reset();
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
     * Group with members.
     *
     * @param \stdClass $course Course.
     * @param \stdClass[] $members Members.
     * @param string $name Name.
     * @return \stdClass
     */
    protected function create_group(\stdClass $course, array $members, string $name = 'Group'): \stdClass {
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'name' => $name]);
        foreach ($members as $member) {
            $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $member->id]);
        }
        return $group;
    }

    /**
     * Assignment with online text, submitted without draft.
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
            'submissiondrafts' => 0,
            'grade' => 100,
        ]);
    }

    /**
     * Submit an assignment at a time.
     *
     * @param \stdClass $assign Module record.
     * @param \stdClass $user Participant.
     * @param int $time Time of the submission.
     * @return void
     */
    protected function submit(\stdClass $assign, \stdClass $user, int $time): void {
        $this->clock->set_to($time);
        $this->getDataGenerator()->get_plugin_generator('mod_assign')->create_submission([
            'userid' => $user->id,
            'cmid' => $assign->cmid,
            'onlinetext' => 'Submission text',
        ]);
        $this->clock->set_to(self::NOW);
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
     * Grade the latest attempt of a participant at a time.
     *
     * @param \stdClass $assign Module record.
     * @param \stdClass $user Participant.
     * @param float $value Grade, -1 for not set.
     * @param int $time Time of the grade.
     * @return void
     */
    protected function grade(\stdClass $assign, \stdClass $user, float $value, int $time): void {
        $this->clock->set_to($time);
        $object = $this->assign_object($assign);
        $grade = $object->get_user_grade($user->id, true);
        $grade->grade = $value;
        $object->update_grade($grade);
        $this->clock->set_to(self::NOW);
    }

    /**
     * Quiz with one essay question that must be graded by hand.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param array $record Further fields.
     * @return \stdClass Module record with cmid.
     */
    protected function create_quiz(\stdClass $course, string $name, array $record = []): \stdClass {
        $quiz = $this->getDataGenerator()->create_module('quiz', $record + [
            'course' => $course->id,
            'name' => $name,
            'sumgrades' => 1,
            'grade' => 10,
        ]);
        $questiongenerator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category();
        $essay = $questiongenerator->create_question('essay', null, ['category' => $category->id]);
        quiz_add_quiz_question($essay->id, $quiz);
        return $quiz;
    }

    /**
     * Finished attempt of a participant with an answer to the essay question.
     *
     * @param \stdClass $quiz Module record.
     * @param \stdClass $user Participant.
     * @param int $time Time when the attempt was finished.
     * @return \stdClass Attempt.
     */
    protected function attempt(\stdClass $quiz, \stdClass $user, int $time): \stdClass {
        global $USER;
        $current = $USER;
        $this->setUser($user);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $attempt = $generator->create_attempt($quiz->id, $user->id);
        $generator->submit_responses(
            $attempt->id,
            [1 => 'My essay'],
            false,
            true,
            $time
        );
        $this->setUser($current);
        return $attempt;
    }

    /**
     * Grade the essay of an attempt by hand, as the manual grading report of the quiz does.
     *
     * @param \stdClass $attempt Attempt.
     * @param \stdClass $grader Grader.
     * @return void
     */
    protected function grade_attempt(\stdClass $attempt, \stdClass $grader): void {
        global $USER;
        $current = $USER;
        $this->setUser($grader);
        $attemptobj = \mod_quiz\quiz_attempt::create($attempt->id);
        $attemptobj->get_question_usage()->manual_grade(1, 'Fine', 1, FORMAT_HTML);
        // The attempt stores the usage and the new total of the finished attempt.
        $attemptobj->process_submitted_actions(time(), false, ['slots' => '']);
        $this->setUser($current);
    }

    /**
     * Forum with whole forum grading.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param array $record Further fields.
     * @return \stdClass Module record with cmid.
     */
    protected function create_forum(\stdClass $course, string $name, array $record = []): \stdClass {
        return $this->getDataGenerator()->create_module('forum', $record + [
            'course' => $course->id,
            'name' => $name,
            'grade_forum' => 100,
        ]);
    }

    /**
     * Discussion of a participant in a forum, written at a time.
     *
     * @param \stdClass $forum Module record.
     * @param \stdClass $user Participant.
     * @param int $time Time of the post.
     * @return void
     */
    protected function post(\stdClass $forum, \stdClass $user, int $time): void {
        global $DB;
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $forum->course,
            'forum' => $forum->id,
            'userid' => $user->id,
        ]);
        $DB->set_field('forum_posts', 'created', $time, ['discussion' => $discussion->id]);
        $DB->set_field('forum_posts', 'modified', $time, ['discussion' => $discussion->id]);
    }

    /**
     * Whole forum grade of a participant at a time.
     *
     * @param \stdClass $forum Module record.
     * @param \stdClass $user Participant.
     * @param float|null $value Grade, null for a grade without value.
     * @param int $time Time of the grade.
     * @return void
     */
    protected function grade_forum(\stdClass $forum, \stdClass $user, ?float $value, int $time): void {
        global $DB;
        $DB->insert_record('forum_grades', [
            'forum' => $forum->id,
            'itemnumber' => 1,
            'userid' => $user->id,
            'grade' => $value,
            'timecreated' => $time,
            'timemodified' => $time,
        ]);
    }

    /**
     * Entries of a person indexed by course module id.
     *
     * @param array $data Result of the finder or store.
     * @return array
     */
    protected function by_cmid(array $data): array {
        return array_column($data['items'], null, 'cmid');
    }
}
