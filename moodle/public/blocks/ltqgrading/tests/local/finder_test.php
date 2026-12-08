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

namespace block_ltqgrading\local;

use block_ltqgrading\tests\grading_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/grading_testcase.php');

/**
 * Tests of the finder and the sources: rights, visibility, groups, team submissions, quizzes, forums and order.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(finder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(sources::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(source\source::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(source\assign::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(source\quiz::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(source\forum::class)]
final class finder_test extends grading_testcase {
    /**
     * Open grading of a person computed without cache.
     *
     * @param \stdClass $user Person.
     * @return array
     */
    private function build(\stdClass $user): array {
        $this->setUser($user);
        get_fast_modinfo(0, 0, true);
        return finder::build(finder::get_courses((int) $user->id), (int) $user->id);
    }

    /**
     * Three courses with open submissions: count per activity, sorted by the oldest submission (AK1).
     */
    public function test_counts_per_activity_sorted_by_oldest_submission(): void {
        $courses = [];
        foreach (['Alpha', 'Beta', 'Gamma'] as $name) {
            $courses[] = $this->create_course(['fullname' => $name]);
        }
        $teacher = $this->create_user_in($courses, 'editingteacher');
        $students = [];
        foreach ($courses as $i => $course) {
            $students[$i] = [$this->create_user_in([$course]), $this->create_user_in([$course])];
        }
        $a1 = $this->create_assign($courses[0], 'Essay Alpha', ['duedate' => self::NOW + DAYSECS]);
        $a2 = $this->create_assign($courses[1], 'Essay Beta');
        $a3 = $this->create_assign($courses[2], 'Essay Gamma');
        $this->submit($a1, $students[0][0], self::NOW - 3 * HOURSECS);
        $this->submit($a1, $students[0][1], self::NOW - 1 * HOURSECS);
        $this->submit($a2, $students[1][0], self::NOW - 5 * HOURSECS);
        $this->submit($a3, $students[2][0], self::NOW - 4 * HOURSECS);
        $this->submit($a3, $students[2][1], self::NOW - 2 * HOURSECS);

        $data = $this->build($teacher);
        $this->assertSame(finder::STATE_ITEMS, $data['state']);
        $this->assertSame(5, $data['total']);
        $this->assertSame(['Essay Beta', 'Essay Gamma', 'Essay Alpha'], array_column($data['items'], 'name'));
        $this->assertSame([1, 2, 2], array_column($data['items'], 'count'));
        $this->assertSame(self::NOW - 4 * HOURSECS, $data['items'][1]['oldest']);
        $this->assertSame(self::NOW + DAYSECS, $data['items'][2]['timedue']);
        $this->assertSame('Beta', $data['items'][0]['coursename']);
        $this->assertSame(\block_ltqgrading\local\source\source::UNIT_SUBMISSIONS, $data['items'][0]['unit']);
        // The entries carry no names or ids of participants.
        $this->assertSame(
            ['cmid', 'courseid', 'coursename', 'name', 'modname', 'unit', 'count', 'oldest', 'timedue', 'visible'],
            array_keys($data['items'][0])
        );
    }

    /**
     * Graded submissions drop out; a submission after the grade and a further attempt are open. A grade that is not
     * set (feedback only) counts as graded in an assignment with points, as in the core.
     */
    public function test_grades_and_further_attempts(): void {
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        [$graded, $resubmitted, $notset, $reopened] = [
            $this->create_user_in([$course]),
            $this->create_user_in([$course]),
            $this->create_user_in([$course]),
            $this->create_user_in([$course]),
        ];
        $assign = $this->create_assign($course, 'Report', ['attemptreopenmethod' => 'manual', 'maxattempts' => -1]);
        foreach ([$graded, $resubmitted, $notset, $reopened] as $student) {
            $this->submit($assign, $student, self::NOW - 10 * HOURSECS);
        }
        $this->grade($assign, $graded, 80, self::NOW - 5 * HOURSECS);
        $this->grade($assign, $resubmitted, 70, self::NOW - 5 * HOURSECS);
        $this->submit($assign, $resubmitted, self::NOW - 2 * HOURSECS);
        $this->grade($assign, $notset, -1, self::NOW - 5 * HOURSECS);
        $this->grade($assign, $reopened, 50, self::NOW - 5 * HOURSECS);
        $this->assertSame(1, $this->build($teacher)['total']);
        $this->assertSame(1, $this->assign_object($assign)->count_submissions_need_grading());

        // A further attempt counts once it is submitted again.
        $this->assign_object($assign)->get_user_submission($reopened->id, true, 1);
        $this->assertSame(1, $this->build($teacher)['total']);
        $this->submit($assign, $reopened, self::NOW - HOURSECS);
        $this->assertSame(2, $this->build($teacher)['total']);
    }

    /**
     * Drafts are not open; submissions of suspended or inactive participants and of teachers are not counted.
     */
    public function test_drafts_inactive_participants_and_teachers(): void {
        global $DB;
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $colleague = $this->create_user_in([$course], 'teacher');
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        $this->getDataGenerator()->role_assign($studentrole, $colleague->id, \context_course::instance($course->id));
        $draft = $this->create_user_in([$course]);
        $suspended = $this->create_user_in([$course]);
        $ended = $this->create_user_in([$course]);
        $active = $this->create_user_in([$course]);
        $drafts = $this->create_assign($course, 'Drafts', ['submissiondrafts' => 1]);
        $direct = $this->create_assign($course, 'Direct');
        $this->submit($drafts, $draft, self::NOW - HOURSECS);
        foreach ([$suspended, $ended, $active, $colleague] as $user) {
            $this->submit($direct, $user, self::NOW - HOURSECS);
        }
        $DB->set_field('user', 'suspended', 1, ['id' => $suspended->id]);
        $DB->set_field('user_enrolments', 'timeend', self::NOW - 1, ['userid' => $ended->id]);

        $data = $this->build($teacher);
        $this->assertCount(1, $data['items']);
        $this->assertSame('Direct', $data['items'][0]['name']);
        $this->assertSame(1, $data['items'][0]['count']);
    }

    /**
     * Team submissions count once per team and are open until a member has a current grade.
     */
    public function test_team_submissions(): void {
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $students = [];
        for ($i = 0; $i < 4; $i++) {
            $students[] = $this->create_user_in([$course]);
        }
        $this->create_group($course, [$students[0], $students[1]], 'Team A');
        $this->create_group($course, [$students[2], $students[3]], 'Team B');
        $assign = $this->create_assign($course, 'Team work', ['teamsubmission' => 1, 'preventsubmissionnotingroup' => 1]);
        $this->submit($assign, $students[0], self::NOW - 3 * HOURSECS);
        $this->submit($assign, $students[1], self::NOW - 2 * HOURSECS);
        $this->submit($assign, $students[2], self::NOW - HOURSECS);

        $items = $this->build($teacher)['items'];
        $this->assertCount(1, $items);
        $this->assertSame(2, $items[0]['count']);

        $this->grade($assign, $students[3], 60, self::NOW);
        $this->assertSame(1, $this->build($teacher)['total']);
    }

    /**
     * Team submissions of a team without any active participant (all members unenrolled or suspended) are not open.
     */
    public function test_team_without_active_members(): void {
        global $DB;
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $one = $this->create_user_in([$course]);
        $two = $this->create_user_in([$course]);
        $this->create_group($course, [$one, $two], 'Team A');
        $assign = $this->create_assign($course, 'Team work', ['teamsubmission' => 1, 'preventsubmissionnotingroup' => 1]);
        $this->submit($assign, $one, self::NOW - HOURSECS);
        $this->assertSame(1, $this->build($teacher)['total']);

        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        enrol_get_plugin('manual')->unenrol_user($instance, $one->id);
        $this->assertSame(1, $this->build($teacher)['total']);
        $DB->set_field('user', 'suspended', 1, ['id' => $two->id]);
        $this->assertSame(0, $this->build($teacher)['total']);
    }

    /**
     * Feedback without a grade: in an assignment graded with points the submission counts as graded, as in the core;
     * in an assignment graded with a scale a grade that is not set keeps it open.
     */
    public function test_feedback_without_grade(): void {
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $student = $this->create_user_in([$course]);
        $points = $this->create_assign($course, 'Points');
        $scale = $this->getDataGenerator()->create_scale(['scale' => 'Weak,Good']);
        $scaled = $this->create_assign($course, 'Scale', ['grade' => -$scale->id]);
        $this->submit($points, $student, self::NOW - HOURSECS);
        $this->submit($scaled, $student, self::NOW - HOURSECS);
        $this->assertSame(2, $this->build($teacher)['total']);

        $this->grade($points, $student, -1, self::NOW);
        $this->grade($scaled, $student, -1, self::NOW);
        $items = $this->build($teacher)['items'];
        $this->assertSame(['Scale'], array_column($items, 'name'));
        $this->assertSame(
            $this->assign_object($scaled)->count_submissions_need_grading(),
            $items[0]['count']
        );
        $this->assertSame(0, $this->assign_object($points)->count_submissions_need_grading());
    }

    /**
     * Separate groups: a teacher without moodle/site:accessallgroups counts only own groups, within the grouping and
     * also when the course forces the group mode; a teacher with the capability counts all.
     */
    public function test_separate_groups(): void {
        $course = $this->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $editing = $this->create_user_in([$course], 'editingteacher');
        $tutor = $this->create_user_in([$course], 'teacher');
        $own = $this->create_user_in([$course]);
        $other = $this->create_user_in([$course]);
        $nogroup = $this->create_user_in([$course]);
        $groupa = $this->create_group($course, [$tutor, $own], 'A');
        $this->create_group($course, [$other], 'B');
        $assign = $this->create_assign($course, 'Grouped');
        $grouping = $this->getDataGenerator()->create_grouping(['courseid' => $course->id]);
        $assigngrouping = $this->create_assign($course, 'Grouping without own group', ['groupingid' => $grouping->id]);
        foreach ([$own, $other, $nogroup] as $student) {
            $this->submit($assign, $student, self::NOW - HOURSECS);
            $this->submit($assigngrouping, $student, self::NOW - HOURSECS);
        }

        $this->assertSame([3, 3], array_column($this->build($editing)['items'], 'count'));
        $items = $this->by_cmid($this->build($tutor));
        $this->assertSame(1, $items[$assign->cmid]['count']);
        $this->assertArrayNotHasKey($assigngrouping->cmid, $items);

        // With the group of the tutor in the grouping the tutor sees the own group there as well.
        $this->getDataGenerator()->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $groupa->id]);
        $items = $this->by_cmid($this->build($tutor));
        $this->assertSame(1, $items[$assigngrouping->cmid]['count']);
    }

    /**
     * Hidden activities appear only with the right to see them; without the grading capability nothing appears.
     */
    public function test_hidden_activities_and_capabilities(): void {
        global $DB;
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $student = $this->create_user_in([$course]);
        $hidden = $this->create_assign($course, 'Hidden', ['visible' => 0]);
        $prohibited = $this->create_assign($course, 'Prohibited');
        $this->submit($hidden, $student, self::NOW - HOURSECS);
        $this->submit($prohibited, $student, self::NOW - HOURSECS);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('mod/assign:grade', CAP_PROHIBIT, $roleid, \context_module::instance($prohibited->cmid));

        $items = $this->by_cmid($this->build($teacher));
        $this->assertSame(['Hidden'], array_column($items, 'name'));
        $this->assertFalse($items[$hidden->cmid]['visible']);

        assign_capability('moodle/course:viewhiddenactivities', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));
        $this->assertSame(finder::STATE_EMPTY, $this->build($teacher)['state']);
    }

    /**
     * A person who may not grade anywhere gets no block (AK3); a teacher without open grading gets the empty state.
     */
    public function test_states(): void {
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $student = $this->create_user_in([$course]);
        $this->create_assign($course, 'Nothing submitted');
        $this->assertSame(finder::STATE_NOTGRADER, $this->build($student)['state']);
        $this->assertSame(finder::STATE_NOTGRADER, $this->build($this->getDataGenerator()->create_user())['state']);
        $empty = $this->build($teacher);
        $this->assertSame(finder::STATE_EMPTY, $empty['state']);
        $this->assertSame(0, $empty['total']);
    }

    /**
     * Courses in which the feature is switched off and hidden or other courses are left out.
     */
    public function test_feature_per_course_and_foreign_courses(): void {
        $on = $this->create_course(['fullname' => 'On']);
        $off = $this->create_course(['fullname' => 'Off']);
        $foreign = $this->create_course(['fullname' => 'Foreign']);
        $teacher = $this->create_user_in([$on, $off], 'editingteacher');
        $this->create_user_in([$foreign], 'editingteacher');
        foreach ([$on, $off, $foreign] as $course) {
            $student = $this->create_user_in([$course]);
            $this->submit($this->create_assign($course, 'Task ' . $course->fullname), $student, self::NOW - HOURSECS);
        }
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_course::instance($off->id), false);
        $this->assertSame(['Task On'], array_column($this->build($teacher)['items'], 'name'));
    }

    /**
     * Quizzes: finished attempts with an essay count until graded; previews and attempts in progress do not.
     */
    public function test_quiz_attempts(): void {
        global $DB;
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $first = $this->create_user_in([$course]);
        $second = $this->create_user_in([$course]);
        $quiz = $this->create_quiz($course, 'Essay quiz', ['timeclose' => self::NOW + DAYSECS]);
        $attempt = $this->attempt($quiz, $first, self::NOW - 2 * HOURSECS);
        $this->attempt($quiz, $second, self::NOW - HOURSECS);
        $this->setUser($teacher);
        $preview = $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_attempt($quiz->id, $teacher->id);
        $DB->set_field('quiz_attempts', 'preview', 1, ['id' => $preview->id]);

        $items = $this->build($teacher)['items'];
        $this->assertCount(1, $items);
        $this->assertSame(2, $items[0]['count']);
        $this->assertSame(self::NOW - 2 * HOURSECS, $items[0]['oldest']);
        $this->assertSame(self::NOW + DAYSECS, $items[0]['timedue']);
        $this->assertSame(\block_ltqgrading\local\source\source::UNIT_ATTEMPTS, $items[0]['unit']);

        // Grading the essay by hand completes the attempt.
        $this->grade_attempt($attempt, $teacher);
        $this->assertSame(1, $this->build($teacher)['total']);
    }

    /**
     * Forums with whole forum grading: each participant with posts counts once until graded, again after a new post;
     * forums without grading and posts of teachers do not count.
     */
    public function test_forum_grading(): void {
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $first = $this->create_user_in([$course]);
        $second = $this->create_user_in([$course]);
        $third = $this->create_user_in([$course]);
        $forum = $this->create_forum($course, 'Graded forum', ['duedate' => self::NOW + DAYSECS]);
        $plain = $this->create_forum($course, 'Plain forum', ['grade_forum' => 0]);
        $this->post($forum, $first, self::NOW - 5 * HOURSECS);
        $this->post($forum, $first, self::NOW - 4 * HOURSECS);
        $this->post($forum, $second, self::NOW - 3 * HOURSECS);
        $this->post($forum, $third, self::NOW - 3 * HOURSECS);
        $this->post($forum, $teacher, self::NOW - 3 * HOURSECS);
        $this->post($plain, $first, self::NOW - 3 * HOURSECS);
        $this->grade_forum($forum, $second, 80, self::NOW - 2 * HOURSECS);
        $this->grade_forum($forum, $third, 70, self::NOW - 4 * HOURSECS);

        $items = $this->build($teacher)['items'];
        $this->assertCount(1, $items);
        $this->assertSame('Graded forum', $items[0]['name']);
        $this->assertSame(2, $items[0]['count']);
        $this->assertSame(self::NOW - 5 * HOURSECS, $items[0]['oldest']);
        $this->assertSame(self::NOW + DAYSECS, $items[0]['timedue']);
        $this->assertSame(\block_ltqgrading\local\source\source::UNIT_PARTICIPANTS, $items[0]['unit']);
    }

    /**
     * Links to the grading view: the first open submission, anonymous with participant number, team member, quiz
     * question, forum and overview without open submission (AK2).
     */
    public function test_grading_urls(): void {
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $first = $this->create_user_in([$course]);
        $second = $this->create_user_in([$course]);
        $assign = $this->create_assign($course, 'Named');
        $blind = $this->create_assign($course, 'Anonymous', ['blindmarking' => 1]);
        $team = $this->create_assign($course, 'Team', ['teamsubmission' => 1]);
        $done = $this->create_assign($course, 'Done');
        $this->create_group($course, [$first, $second], 'Team');
        $this->submit($assign, $second, self::NOW - 3 * HOURSECS);
        $this->submit($assign, $first, self::NOW - 2 * HOURSECS);
        $this->submit($blind, $first, self::NOW - HOURSECS);
        $this->submit($team, $second, self::NOW - HOURSECS);
        $quiz = $this->create_quiz($course, 'Quiz');
        $this->attempt($quiz, $first, self::NOW - HOURSECS);
        $forum = $this->create_forum($course, 'Forum');
        $this->setUser($teacher);
        $modinfo = get_fast_modinfo($course);

        $source = sources::get('assign');
        $url = $source->get_grading_url($modinfo->get_cm($assign->cmid), false, (int) $teacher->id);
        $this->assertStringStartsWith('/mod/assign/view.php?', $url->out_as_local_url(false));
        $this->assertSame('grader', $url->get_param('action'));
        $this->assertEquals($second->id, $url->get_param('userid'));

        $url = $source->get_grading_url($modinfo->get_cm($blind->cmid), false, (int) $teacher->id);
        $this->assertNull($url->get_param('userid'));
        $this->assertEquals(\assign::get_uniqueid_for_user_static($blind->id, $first->id), $url->get_param('blindid'));

        $url = $source->get_grading_url($modinfo->get_cm($team->cmid), false, (int) $teacher->id);
        $this->assertEquals(min($first->id, $second->id), $url->get_param('userid'));

        $url = $source->get_grading_url($modinfo->get_cm($done->cmid), false, (int) $teacher->id);
        $this->assertSame('grading', $url->get_param('action'));

        $url = sources::get('quiz')->get_grading_url($modinfo->get_cm($quiz->cmid), false, (int) $teacher->id);
        $this->assertStringStartsWith('/mod/quiz/report.php?', $url->out_as_local_url(false));
        $this->assertSame('grading', $url->get_param('mode'));
        $this->assertEquals(1, $url->get_param('slot'));
        $this->assertSame('needsgrading', $url->get_param('grade'));
        $this->assertNotEmpty($url->get_param('qid'));

        $url = sources::get('forum')->get_grading_url($modinfo->get_cm($forum->cmid), false, (int) $teacher->id);
        $this->assertStringStartsWith('/mod/forum/view.php?', $url->out_as_local_url(false));
    }

    /**
     * Further sources come through the hook; a duplicate source and a failing callback are skipped.
     */
    public function test_source_registration(): void {
        global $CFG;
        require_once(__DIR__ . '/../fixtures/page_source.php');
        require_once(__DIR__ . '/../fixtures/fixture_sources.php');
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Reading']);
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance([
            'block_ltqgrading' => $CFG->dirroot . '/blocks/ltqgrading/db/hooks.php',
            'local_ltqgradingfixture' => __DIR__ . '/../fixtures/hooks.php',
        ]));
        sources::reset();
        $this->assertSame(['assign', 'forum', 'page', 'quiz'], array_keys(sources::all()));
        $this->assertSame('local_ltqgradingfixture', sources::get('page')->get_component());
        $this->assertSame('block_ltqgrading', sources::get('assign')->get_component());
        $this->assertDebuggingCalledCount(2);
        $items = $this->build($teacher)['items'];
        $this->assertSame([(int) $page->cmid], array_column($items, 'cmid'));
        $this->assertSame(2, $items[0]['count']);
    }
}
