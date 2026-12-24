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

namespace block_ltqnext\local;

use block_ltqnext\tests\next_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/next_testcase.php');

/**
 * Tests of the determination of the entries (US-E02-001 AK1, AK2; US-E03-001 AK1 to AK3).
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(finder::class)]
final class finder_test extends next_testcase {
    /**
     * Dashboard of the current person.
     *
     * @param \stdClass $user Person.
     * @return array
     */
    private function dashboard(\stdClass $user): array {
        $this->setUser($user);
        get_fast_modinfo(0, 0, true);
        return finder::dashboard(finder::get_courses());
    }

    /**
     * Course entries of the current person.
     *
     * @param \stdClass $user Person.
     * @param \stdClass $course Course.
     * @return array
     */
    private function course(\stdClass $user, \stdClass $course): array {
        global $DB;
        $this->setUser($user);
        get_fast_modinfo(0, 0, true);
        return finder::course($DB->get_record('course', ['id' => $course->id]));
    }

    /**
     * A person without courses gets the state without courses.
     */
    public function test_no_courses(): void {
        $user = $this->getDataGenerator()->create_user();
        $data = $this->dashboard($user);
        $this->assertSame(finder::STATE_NOCOURSES, $data['state']);
        $this->assertSame([], $data['items']);
    }

    /**
     * Deadlines come first, sorted by time, overdue ones first; older overdue deadlines are left out.
     */
    public function test_deadlines_sorted_with_overdue_first(): void {
        $course = $this->create_course();
        $later = $this->create_assign($course, 'Later', self::NOW + 3 * DAYSECS);
        $soon = $this->create_assign($course, 'Soon', self::NOW + DAYSECS);
        $overdue = $this->create_assign($course, 'Overdue', self::NOW - 2 * DAYSECS);
        $this->create_assign($course, 'Long overdue', self::NOW - 10 * DAYSECS);
        $user = $this->create_learner([$course]);

        $data = $this->dashboard($user);
        $this->assertSame(finder::STATE_ITEMS, $data['state']);
        $this->assertSame([$overdue->cmid, $soon->cmid, $later->cmid], array_slice($this->cmids($data['items']), 0, 3));
        $this->assertSame(finder::SOURCE_DEADLINE, $data['items'][0]['source']);
        $this->assertSame(self::NOW - 2 * DAYSECS, $data['items'][0]['timedue']);
        $this->assertNotSame('', $data['items'][0]['actionname']);
        $this->assertSame('Overdue', $data['items'][0]['name']);
        $this->assertArrayHasKey($course->id, $data['courses']);
    }

    /**
     * Without deadlines the next open activity of each course follows in the order of the courses.
     */
    public function test_course_order_without_deadlines(): void {
        set_config('navsortmycoursessort', 'fullname');
        $second = $this->create_course(['fullname' => 'B course']);
        $first = $this->create_course(['fullname' => 'A course']);
        $pageb = $this->create_page($second, 'Page in B');
        $pagea = $this->create_page($first, 'Page in A');
        $user = $this->create_learner([$second, $first]);

        $data = $this->dashboard($user);
        $this->assertSame([$pagea->cmid, $pageb->cmid], $this->cmids($data['items']));
        $this->assertSame(finder::SOURCE_START, $data['items'][0]['source']);
        $this->assertSame('A course', $data['courses'][$first->id]['fullname']);
    }

    /**
     * Deadline entries come before the entries of the course order, an activity appears only once.
     */
    public function test_deadline_before_course_order_without_duplicates(): void {
        $course = $this->create_course();
        $other = $this->create_course();
        $assign = $this->create_assign($course, 'Due', self::NOW + DAYSECS);
        $page = $this->create_page($other, 'Open page');
        $user = $this->create_learner([$course, $other]);

        $data = $this->dashboard($user);
        $this->assertSame([$assign->cmid, $page->cmid], $this->cmids($data['items']));
    }

    /**
     * Completed activities are left out; when all are completed the state is "all done" (US-E02-001 AK2).
     */
    public function test_completed_activities_and_all_done(): void {
        $course = $this->create_course();
        $assign = $this->create_assign($course, 'Due', self::NOW + DAYSECS);
        $page = $this->create_page($course, 'Page');
        $user = $this->create_learner([$course]);

        $this->complete($assign, $user);
        $data = $this->dashboard($user);
        $this->assertSame([$page->cmid], $this->cmids($data['items']));
        $this->assertSame(1, $data['courses'][$course->id]['completed']);
        $this->assertSame(2, $data['courses'][$course->id]['total']);
        $this->assertSame(50, $data['courses'][$course->id]['percent']);

        $this->complete($page, $user);
        $data = $this->dashboard($user);
        $this->assertSame(finder::STATE_ALLDONE, $data['state']);
        $this->assertSame([], $data['items']);
    }

    /**
     * Hidden activities, activities hidden on the course page and activities not available yet are skipped.
     */
    public function test_visibility_and_availability(): void {
        set_config('allowstealth', 1);
        $course = $this->create_course();
        $this->create_page($course, 'Hidden', ['visible' => 0]);
        $this->create_page($course, 'Stealth', ['visibleoncoursepage' => 0]);
        // The date condition of the core compares with the real time, not with the frozen clock of the tests.
        $restriction = json_encode(\core_availability\tree::get_root_json([
            \availability_date\condition::get_json(\availability_date\condition::DIRECTION_FROM, time() + WEEKSECS),
        ], \core_availability\tree::OP_AND, true));
        $this->create_page($course, 'Not yet', ['availability' => $restriction]);
        $this->create_page($course, 'First visible');
        $open = $this->create_page($course, 'Open');
        $this->create_assign($course, 'Hidden deadline', self::NOW + DAYSECS, ['visible' => 0]);
        $user = $this->create_learner([$course]);

        $data = $this->dashboard($user);
        $names = array_map(fn(array $item): string => $item['name'], $data['items']);
        $this->assertNotContains('Hidden', $names);
        $this->assertNotContains('Stealth', $names);
        $this->assertNotContains('Not yet', $names);
        $this->assertNotContains('Hidden deadline', $names);

        $course = $this->course($user, $course);
        $this->assertSame(finder::SOURCE_START, $course['items'][0]['source']);
        $this->assertSame('First visible', $course['items'][0]['name']);
        $this->assertContains($open->cmid, $this->cmids($course['items']));
    }

    /**
     * An activity restricted to a group is skipped for persons outside the group and included for members.
     */
    public function test_group_restriction(): void {
        $course = $this->create_course();
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        $restriction = json_encode(\core_availability\tree::get_root_json([
            \availability_group\condition::get_json($group->id),
        ], \core_availability\tree::OP_AND, false));
        $restricted = $this->create_page($course, 'Group page', ['availability' => $restriction]);
        $user = $this->create_learner([$course]);

        $this->assertNotContains($restricted->cmid, $this->cmids($this->dashboard($user)['items']));
        $this->assertSame(finder::STATE_ALLDONE, $this->dashboard($user)['state']);

        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
        $this->reset_request_caches();
        $this->assertSame([$restricted->cmid], $this->cmids($this->dashboard($user)['items']));
    }

    /**
     * Only courses in which the person is a learner count; hidden courses and inactive enrolments are left out.
     */
    public function test_rights_and_course_visibility(): void {
        $course = $this->create_course();
        $this->create_page($course, 'Page');
        $this->create_assign($course, 'Due', self::NOW + DAYSECS);
        $teacher = $this->create_learner([$course], 'editingteacher');
        $data = $this->dashboard($teacher);
        // A person who only teaches gets no "All done" (nothing was completed), the block is not shown.
        $this->assertSame(finder::STATE_NOLEARNING, $data['state']);
        $this->assertSame([], $data['items']);

        $hidden = $this->create_course(['visible' => 0]);
        $this->create_page($hidden, 'Hidden course page');
        $student = $this->create_learner([$hidden]);
        $this->assertSame(finder::STATE_NOCOURSES, $this->dashboard($student)['state']);

        $suspended = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($suspended->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->assertSame(finder::STATE_NOCOURSES, $this->dashboard($suspended)['state']);
    }

    /**
     * Deadlines of another person never appear; entries depend on the completion of the current person only.
     */
    public function test_entries_of_the_current_person_only(): void {
        $course = $this->create_course();
        $assign = $this->create_assign($course, 'Due', self::NOW + DAYSECS);
        $page = $this->create_page($course, 'Page');
        $one = $this->create_learner([$course]);
        $two = $this->create_learner([$course]);
        $this->complete($assign, $one);

        $this->assertSame([$page->cmid], $this->cmids($this->dashboard($one)['items']));
        // One entry per course: the deadline is also where the second person starts.
        $this->assertSame([$assign->cmid], $this->cmids($this->dashboard($two)['items']));
    }

    /**
     * Course page: never visited means "start course" with the first activity (US-E03-001 AK2).
     */
    public function test_course_start(): void {
        $course = $this->create_course();
        $first = $this->create_page($course, 'First', ['section' => 1]);
        $second = $this->create_page($course, 'Second', ['section' => 1]);
        $intro = $this->create_page($course, 'Intro', ['section' => 0]);
        $user = $this->create_learner([$course]);

        $data = $this->course($user, $course);
        $this->assertSame(finder::STATE_ITEMS, $data['state']);
        $this->assertSame(finder::SOURCE_START, $data['items'][0]['source']);
        $this->assertSame([$intro->cmid, $first->cmid, $second->cmid], $this->cmids($data['items']));
        $this->assertSame(finder::SOURCE_NEXT, $data['items'][1]['source']);
        $summary = $data['courses'][$course->id];
        $this->assertTrue($summary['tracking']);
        $this->assertSame(0, $summary['percent']);
        $this->assertSame(3, $summary['total']);
        $this->assertFalse($summary['started']);
    }

    /**
     * Course page: the last visited open activity, or the next open one after it (US-E03-001 AK1).
     */
    public function test_course_continue_at_last_visit(): void {
        $course = $this->create_course();
        $one = $this->create_page($course, 'One', ['section' => 1]);
        $two = $this->create_page($course, 'Two', ['section' => 1]);
        $three = $this->create_page($course, 'Three', ['section' => 2]);
        $user = $this->create_learner([$course]);

        $this->visit($one, $user, self::NOW - 100);
        $this->visit($two, $user, self::NOW - 50);
        $data = $this->course($user, $course);
        $this->assertSame(finder::SOURCE_CONTINUE, $data['items'][0]['source']);
        $this->assertSame($two->cmid, $data['items'][0]['cmid']);
        $this->assertSame([$two->cmid, $three->cmid, $one->cmid], $this->cmids($data['items']));

        // The last visited activity is completed: the next open one after it, named as next open activity, because the
        // person has not visited it yet.
        $this->complete($two, $user);
        $data = $this->course($user, $course);
        $this->assertSame($three->cmid, $data['items'][0]['cmid']);
        $this->assertSame(finder::SOURCE_NEXT, $data['items'][0]['source']);

        // After the last activity the search starts again at the beginning.
        $this->complete($three, $user);
        $this->visit($three, $user, self::NOW - 10);
        $data = $this->course($user, $course);
        $this->assertSame($one->cmid, $data['items'][0]['cmid']);
        $this->assertSame(66, $data['courses'][$course->id]['percent']);
        $this->assertTrue($data['courses'][$course->id]['started']);

        // The dashboard uses the same point for the course.
        $this->assertSame([$one->cmid], $this->cmids($this->dashboard($user)['items']));
    }

    /**
     * Course page: all activities completed gives "all done" with full progress.
     */
    public function test_course_all_done(): void {
        $course = $this->create_course();
        $page = $this->create_page($course, 'Only');
        $user = $this->create_learner([$course]);
        $this->complete($page, $user);
        $data = $this->course($user, $course);
        $this->assertSame(finder::STATE_ALLDONE, $data['state']);
        $this->assertSame(100, $data['courses'][$course->id]['percent']);
    }

    /**
     * Course page without activity completion: no progress, last visited activity or the first one (AK3).
     */
    public function test_course_without_completion(): void {
        $course = $this->create_course(['enablecompletion' => 0]);
        $first = $this->create_page($course, 'First', ['completion' => COMPLETION_TRACKING_NONE]);
        $second = $this->create_page($course, 'Second', ['completion' => COMPLETION_TRACKING_NONE]);
        $user = $this->create_learner([$course]);

        $data = $this->course($user, $course);
        $this->assertFalse($data['courses'][$course->id]['tracking']);
        $this->assertSame([$first->cmid], $this->cmids($data['items']));
        $this->assertSame(finder::SOURCE_START, $data['items'][0]['source']);

        $this->visit($second, $user);
        $data = $this->course($user, $course);
        $this->assertSame([$second->cmid], $this->cmids($data['items']));
        $this->assertSame(finder::SOURCE_CONTINUE, $data['items'][0]['source']);

        // The dashboard has the same entry in the order of the courses (US-E02-001 AK1), without progress and never
        // "All done", because nothing can be completed.
        $data = $this->dashboard($user);
        $this->assertSame(finder::STATE_ITEMS, $data['state']);
        $this->assertSame([$second->cmid], $this->cmids($data['items']));
        $this->assertSame(finder::SOURCE_CONTINUE, $data['items'][0]['source']);
        $this->assertFalse($data['courses'][$course->id]['tracking']);
    }

    /**
     * Dashboard: a course without completion comes in the order of the courses together with courses with completion;
     * without any activity to open the state is empty and not "All done".
     */
    public function test_dashboard_with_course_without_completion(): void {
        set_config('navsortmycoursessort', 'fullname');
        $plain = $this->create_course(['fullname' => 'A plain', 'enablecompletion' => 0]);
        $tracked = $this->create_course(['fullname' => 'B tracked']);
        $first = $this->create_page($plain, 'Plain page', ['completion' => COMPLETION_TRACKING_NONE]);
        $page = $this->create_page($tracked, 'Tracked page');
        $user = $this->create_learner([$plain, $tracked]);
        $data = $this->dashboard($user);
        $this->assertSame([$first->cmid, $page->cmid], $this->cmids($data['items']));
        $this->assertSame(finder::SOURCE_START, $data['items'][0]['source']);

        $empty = $this->create_course(['enablecompletion' => 0]);
        $other = $this->create_learner([$empty]);
        $this->assertSame(finder::STATE_EMPTY, $this->dashboard($other)['state']);
    }

    /**
     * Completed activity without a visit: the next open activity is named as such, not as "continue where you left
     * off" (the person never opened it).
     */
    public function test_next_open_activity_without_visit(): void {
        $course = $this->create_course();
        $one = $this->create_page($course, 'One');
        $two = $this->create_page($course, 'Two');
        $user = $this->create_learner([$course]);
        $this->complete($one, $user);
        $data = $this->course($user, $course);
        $this->assertSame($two->cmid, $data['items'][0]['cmid']);
        $this->assertSame(finder::SOURCE_NEXT, $data['items'][0]['source']);
        $this->assertSame(finder::SOURCE_NEXT, $this->dashboard($user)['items'][0]['source']);
    }

    /**
     * The feature switched off in a course or its category removes the entries of that course from the dashboard; the
     * entries of other courses stay. Without any course left the block is not shown.
     */
    public function test_feature_off_per_course_and_category(): void {
        $category = $this->getDataGenerator()->create_category();
        $off = $this->create_course(['category' => $category->id]);
        $on = $this->create_course();
        $assign = $this->create_assign($off, 'Due in off', self::NOW + DAYSECS);
        $page = $this->create_page($on, 'Page in on');
        $user = $this->create_learner([$off, $on]);
        $this->assertSame([$assign->cmid, $page->cmid], $this->cmids($this->dashboard($user)['items']));

        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_course::instance($off->id), false);
        $data = $this->dashboard($user);
        $this->assertSame([$page->cmid], $this->cmids($data['items']));
        $this->assertArrayNotHasKey($off->id, $data['courses']);

        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_course::instance($off->id), null);
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_coursecat::instance($category->id), false);
        $this->assertSame([$page->cmid], $this->cmids($this->dashboard($user)['items']));

        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_course::instance($on->id), false);
        $this->assertSame(finder::STATE_NOLEARNING, $this->dashboard($user)['state']);
    }

    /**
     * Action events that the block leaves out do not hide later deadlines: here activities hidden on the course page
     * in the course of the person fill the first page of the calendar.
     */
    public function test_left_out_events_do_not_hide_later_deadlines(): void {
        set_config('allowstealth', 1);
        $course = $this->create_course();
        for ($i = 1; $i <= finder::EVENT_LIMIT + 2; $i++) {
            $this->create_assign($course, "Stealth {$i}", self::NOW + $i * HOURSECS, ['visibleoncoursepage' => 0]);
        }
        $later = $this->create_assign($course, 'Visible later', self::NOW + 3 * DAYSECS);
        $user = $this->create_learner([$course]);
        $data = $this->dashboard($user);
        $this->assertSame($later->cmid, $data['items'][0]['cmid']);
        $this->assertSame(finder::SOURCE_DEADLINE, $data['items'][0]['source']);
    }

    /**
     * Restrictions on completion or dates do not apply to lists of persons, restrictions on groups do; unreadable
     * restrictions are left to the check of the core.
     */
    public function test_restricts_user_lists(): void {
        $course = $this->create_course();
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        $page = $this->create_page($course, 'Page');
        $completion = json_encode(\core_availability\tree::get_root_json([
            \availability_completion\condition::get_json($page->cmid, COMPLETION_COMPLETE),
            \availability_date\condition::get_json(\availability_date\condition::DIRECTION_FROM, self::NOW),
        ]));
        $nested = json_encode(\core_availability\tree::get_root_json([
            \core_availability\tree::get_nested_json([\availability_group\condition::get_json($group->id)]),
        ]));
        $this->assertFalse(finder::restricts_user_lists(null));
        $this->assertFalse(finder::restricts_user_lists(''));
        $this->assertFalse(finder::restricts_user_lists($completion));
        $this->assertTrue(finder::restricts_user_lists($nested));
        $this->assertTrue(finder::restricts_user_lists('{"op":"&","c":[{"type":"unknownplugin"}],"showc":[true]}'));
        $this->assertTrue(finder::restricts_user_lists('not json'));
    }

    /**
     * The last visit is read per activity of the person; visits of other persons and of other courses do not count.
     */
    public function test_last_visit_of_the_person_only(): void {
        $course = $this->create_course();
        $other = $this->create_course();
        $one = $this->create_page($course, 'One');
        $two = $this->create_page($course, 'Two');
        $elsewhere = $this->create_page($other, 'Elsewhere');
        $user = $this->create_learner([$course, $other]);
        $someone = $this->create_learner([$course]);
        $this->visit($two, $user, self::NOW - 100);
        $this->visit($one, $someone, self::NOW - 10);
        $this->visit($elsewhere, $user, self::NOW - 5);
        $this->setUser($user);
        $this->assertSame(
            [(int) $course->id => (int) $two->cmid, (int) $other->id => (int) $elsewhere->cmid],
            finder::last_views([(int) $course->id, (int) $other->id])
        );
        $this->setUser($someone);
        $this->assertSame([(int) $course->id => (int) $one->cmid], finder::last_views([(int) $course->id]));
    }

    /**
     * Course page: a course without activities is empty; the next deadline of the course is named.
     */
    public function test_course_empty_and_next_deadline(): void {
        $empty = $this->create_course();
        $user = $this->create_learner([$empty]);
        $this->assertSame(finder::STATE_EMPTY, $this->course($user, $empty)['state']);

        $course = $this->create_course();
        $this->create_page($course, 'Page');
        $assign = $this->create_assign($course, 'Due', self::NOW + 2 * DAYSECS);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        $data = $this->course($user, $course);
        $this->assertSame($assign->cmid, $data['nextdue']['cmid']);
        $this->assertSame(self::NOW + 2 * DAYSECS, $data['nextdue']['timedue']);
    }

    /**
     * Without a log store with SQL access the course order applies.
     */
    public function test_without_log_store(): void {
        $course = $this->create_course();
        $one = $this->create_page($course, 'One');
        $two = $this->create_page($course, 'Two');
        $user = $this->create_learner([$course]);
        $this->visit($two, $user);
        compat::override_for_testing(['logtable' => null]);
        $data = $this->course($user, $course);
        $this->assertSame($one->cmid, $data['items'][0]['cmid']);
    }

    /**
     * Activities of a subsection follow the module that delegates the section.
     */
    public function test_order_with_subsection(): void {
        if (!\core_component::get_component_directory('mod_subsection')) {
            $this->markTestSkipped('No subsections on this site.');
        }
        $course = $this->create_course(['numsections' => 2]);
        $one = $this->create_page($course, 'One', ['section' => 1]);
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $course->id, 'section' => 1]);
        $two = $this->create_page($course, 'Two', ['section' => 2]);
        $modinfo = get_fast_modinfo($course);
        $delegated = $modinfo->get_cm($subsection->cmid)->get_delegated_section_info();
        $inner = $this->create_page($course, 'Inner', ['section' => $delegated->section]);
        $this->setAdminUser();
        $order = array_map(fn(\cm_info $cm): int => (int) $cm->id, finder::ordered_cms(get_fast_modinfo($course->id)));
        $this->assertSame([(int) $one->cmid, (int) $subsection->cmid, (int) $inner->cmid, (int) $two->cmid], $order);
    }
}
