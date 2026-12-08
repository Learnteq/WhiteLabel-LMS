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
 * Tests of the cache and its invalidation by events, stamps, signature and age.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(store::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_ltqgrading\observer::class)]
final class store_test extends grading_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Teacher. */
    private \stdClass $teacher;

    /** @var \stdClass Assignment. */
    private \stdClass $assign;

    /**
     * A course with a teacher and an assignment with one submission.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->course = $this->create_course();
        $this->teacher = $this->create_user_in([$this->course], 'editingteacher');
        $this->assign = $this->create_assign($this->course, 'Essay');
        $this->submit($this->assign, $this->create_user_in([$this->course]), self::NOW - HOURSECS);
    }

    /**
     * Total of the teacher from the store, read as the teacher.
     *
     * @return int
     */
    private function total(): int {
        $this->setUser($this->teacher);
        return store::get((int) $this->teacher->id)['total'];
    }

    /**
     * The second request uses the cache: no query apart from the courses of the person.
     */
    public function test_cached_entry_is_reused(): void {
        global $DB;
        $this->assertSame(1, $this->total());
        $queries = $DB->perf_get_queries();
        $this->assertSame(1, $this->total());
        $this->assertSame(1, $DB->perf_get_queries() - $queries);
    }

    /**
     * Submissions and grades are events of the course; the graders get a new list at once.
     */
    public function test_submission_and_grade_events(): void {
        $this->assertSame(1, $this->total());
        $student = $this->create_user_in([$this->course]);
        $this->submit($this->assign, $student, self::NOW);
        $this->assertSame(2, $this->total());

        $this->clock->set_to(self::NOW + 10);
        $object = $this->assign_object($this->assign);
        $grade = $object->get_user_grade($student->id, true);
        $grade->grade = 50;
        $object->update_grade($grade);
        \mod_assign\event\submission_graded::create_from_grade($object, $grade)->trigger();
        $this->assertSame(1, $this->total());
    }

    /**
     * Quiz attempts and forum posts are events of the course as well.
     */
    public function test_quiz_and_forum_events(): void {
        $this->assertSame(1, $this->total());
        $quiz = $this->create_quiz($this->course, 'Quiz');
        $this->assertSame(1, $this->total());
        $this->attempt($quiz, $this->create_user_in([$this->course]), self::NOW);
        $this->assertSame(2, $this->total());

        $student = $this->create_user_in([$this->course]);
        $forum = $this->create_forum($this->course, 'Forum');
        $this->assertSame(2, $this->total());
        $this->setUser($student);
        $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $this->course->id,
            'forum' => $forum->id,
            'userid' => $student->id,
        ]);
        // Adding the discussion triggers assessable_uploaded (forum_add_discussion()).
        $this->assertSame(3, $this->total());
    }

    /**
     * Enrolment of the teacher in a new course removes the entry of the teacher; group changes stamp the course.
     */
    public function test_enrolment_and_group_events(): void {
        global $DB;
        $this->assertSame(1, $this->total());
        $other = $this->create_course();
        $student = $this->create_user_in([$other]);
        $assign = $this->create_assign($other, 'Other');
        $this->submit($assign, $student, self::NOW - HOURSECS);
        $this->getDataGenerator()->enrol_user($this->teacher->id, $other->id, 'editingteacher');
        $this->assertSame(2, $this->total());

        // Separate groups for a tutor: joining the group of the participant changes the list.
        $tutor = $this->create_user_in([$other], 'teacher');
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['id' => $assign->cmid]);
        rebuild_course_cache($other->id, true);
        $group = $this->create_group($other, [$student]);
        $this->setUser($tutor);
        $this->assertSame(0, store::get((int) $tutor->id)['total']);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $tutor->id]);
        $this->assertSame(1, store::get((int) $tutor->id)['total']);
    }

    /**
     * Changes of an activity change the cache revision of the course (signature); old entries expire after MAX_AGE.
     */
    public function test_signature_and_age(): void {
        global $DB;
        $this->assertSame(1, $this->total());
        // A change without event: the stamp stays, the cached number too.
        $DB->set_field('assign_submission', 'status', 'draft', ['assignment' => $this->assign->id]);
        $this->assertSame(1, $this->total());
        // After MAX_AGE the entry is built again.
        $this->clock->set_to(self::NOW + store::MAX_AGE);
        $this->assertSame(0, $this->total());

        $DB->set_field('assign_submission', 'status', 'submitted', ['assignment' => $this->assign->id]);
        $this->assertSame(0, $this->total());
        // Hiding the activity changes the cache revision of the course.
        set_coursemodule_visible($this->assign->cmid, 0);
        $this->assertSame(1, $this->total());
        $this->assertSame([false], array_column(store::get((int) $this->teacher->id)['items'], 'visible'));
    }

    /**
     * Stamps of a course apply to all its graders; deleting an account or purging removes the entries.
     */
    public function test_stamp_for_all_graders_and_removal(): void {
        global $DB;
        $second = $this->create_user_in([$this->course], 'teacher');
        $this->assertSame(1, $this->total());
        $this->setUser($second);
        $this->assertSame(1, store::get((int) $second->id)['total']);
        $DB->set_field('assign_submission', 'status', 'draft', ['assignment' => $this->assign->id]);
        store::course_changed((int) $this->course->id);
        $this->assertSame(0, $this->total());
        $this->setUser($second);
        $this->assertSame(0, store::get((int) $second->id)['total']);

        $cache = \cache::make('block_ltqgrading', 'items');
        $this->assertNotFalse($cache->get($second->id));
        delete_user($second);
        $this->assertFalse($cache->get($second->id));
        store::purge();
        $this->assertFalse($cache->get($this->teacher->id));
    }

    /**
     * Rights, groups and accounts changed without an event about the grader: (a) the grading capability prohibited in
     * the activity, (b) the own group of a tutor deleted under separate groups, (c) a participant suspended, (d) the
     * feature switched off in the course. Each change takes effect at once, not after MAX_AGE.
     */
    public function test_rights_groups_accounts_and_feature(): void {
        global $DB;
        // Case a: capability override in the activity.
        $this->assertSame(1, $this->total());
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('mod/assign:grade', CAP_PROHIBIT, $role, \context_module::instance($this->assign->cmid));
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertSame(0, $this->total());
        unassign_capability('mod/assign:grade', $role, \context_module::instance($this->assign->cmid));
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertSame(1, $this->total());

        // Case b: deleted group of a tutor under separate groups.
        $tutor = $this->create_user_in([$this->course], 'teacher');
        $student = $DB->get_field('assign_submission', 'userid', ['assignment' => $this->assign->id], MUST_EXIST);
        $group = $this->create_group($this->course, [$tutor, (object) ['id' => $student]]);
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['id' => $this->assign->cmid]);
        rebuild_course_cache($this->course->id, true);
        $this->setUser($tutor);
        $this->assertSame(1, store::get((int) $tutor->id)['total']);
        groups_delete_group($group->id);
        $this->assertSame(0, store::get((int) $tutor->id)['total']);

        // Case c: suspended participant, the submission no longer counts.
        $second = $this->create_user_in([$this->course]);
        $this->submit($this->assign, $second, self::NOW - 2 * HOURSECS);
        $this->assertSame(2, $this->total());
        $this->setAdminUser();
        compat::update_user((object) ['id' => $second->id, 'suspended' => 1]);
        $this->assertSame(1, $this->total());

        // Case d: feature switched off in the course, the cached entry is not used.
        \local_ltqconsole\api\features::set_state('block_ltqgrading', \context_course::instance($this->course->id), false);
        $this->assertSame(finder::STATE_NOTGRADER, store::get((int) $this->teacher->id)['state']);
    }

    /**
     * Changes above the course level (role definition in the system context) remove all entries.
     */
    public function test_role_definition_removes_all_entries(): void {
        global $DB;
        $this->assertSame(1, $this->total());
        $cache = \cache::make('block_ltqgrading', 'items');
        $this->assertNotFalse($cache->get($this->teacher->id));
        $role = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability('moodle/course:isincompletionreports', CAP_ALLOW, $role, \context_system::instance(), true);
        $this->assertFalse($cache->get($this->teacher->id));
    }

    /**
     * Deleting an activity removes it from the list.
     */
    public function test_deleted_activity(): void {
        $this->assertSame(1, $this->total());
        compat::delete_module((int) $this->assign->cmid);
        $this->assertSame(0, $this->total());
    }
}
