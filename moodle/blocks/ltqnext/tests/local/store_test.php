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
 * Tests of the cache and its invalidation (MUC, hook after_cm_completion_updated, events, course changes).
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(store::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_ltqnext\observer::class)]
final class store_test extends next_testcase {
    /**
     * Number of database queries of a call.
     *
     * @param callable $call Call.
     * @return int
     */
    private function queries(callable $call): int {
        global $DB;
        $before = $DB->perf_get_queries();
        $call();
        return $DB->perf_get_queries() - $before;
    }

    /**
     * The second call reads the cache: same result with fewer queries, and no query at all for a course page.
     */
    public function test_cache_is_used(): void {
        global $DB;
        $course = $this->create_course();
        $this->create_assign($course, 'Due', self::NOW + DAYSECS);
        $this->create_page($course, 'Page');
        $user = $this->create_learner([$course]);
        $this->setUser($user);

        $first = null;
        $cold = $this->queries(function () use (&$first): void {
            $first = store::dashboard();
        });
        $second = null;
        $warm = $this->queries(function () use (&$second): void {
            $second = store::dashboard();
        });
        $this->assertSame($first, $second);
        $this->assertLessThan($cold, $warm);

        $record = $DB->get_record('course', ['id' => $course->id]);
        store::course($record);
        $this->assertSame(0, $this->queries(fn() => store::course($record)));
    }

    /**
     * Changing the completion of an activity removes the entries of that person (hook after_cm_completion_updated).
     */
    public function test_completion_hook_invalidates(): void {
        $course = $this->create_course();
        $page = $this->create_page($course, 'Page');
        $other = $this->create_page($course, 'Other');
        $user = $this->create_learner([$course]);
        $this->setUser($user);
        $this->assertSame([$page->cmid], $this->cmids(store::dashboard()['items']));

        $this->complete($page, $user);
        get_fast_modinfo(0, 0, true);
        $this->assertSame([$other->cmid], $this->cmids(store::dashboard()['items']));
    }

    /**
     * The hook callback removes only the entries of the person in the completion data.
     */
    public function test_completion_hook_callback(): void {
        $cache = \cache::make('block_ltqnext', 'items');
        $cache->set(5, ['dashboard' => null, 'courses' => []]);
        $cache->set(6, ['dashboard' => null, 'courses' => []]);
        $course = $this->create_course();
        $page = $this->create_page($course, 'Page');
        $cm = get_fast_modinfo($course)->get_cm($page->cmid);
        hook_callbacks::completion_updated(new \core_completion\hook\after_cm_completion_updated($cm, (object) ['userid' => 5]));
        $this->assertFalse($cache->get(5));
        $this->assertNotFalse($cache->get(6));
    }

    /**
     * Viewing an activity moves the point where to continue (event course_module_viewed of the module).
     */
    public function test_view_event_invalidates(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/page/lib.php');
        $course = $this->create_course();
        $page = $this->create_page($course, 'Page');
        $user = $this->create_learner([$course]);
        $this->setUser($user);
        store::dashboard();
        $cache = \cache::make('block_ltqnext', 'items');
        $this->assertNotFalse($cache->get($user->id));

        [$courserecord, $cm] = get_course_and_cm_from_cmid($page->cmid);
        $pagerecord = $DB->get_record('page', ['id' => $page->id]);
        page_view($pagerecord, $courserecord, $cm, \context_module::instance($cm->id));
        $entry = $cache->get($user->id);
        $this->assertSame(['deadlines'], array_keys($entry));

        // A submission removes the deadlines as well.
        store::dashboard();
        $event = \mod_assign\event\assessable_submitted::create([
            'objectid' => 1,
            'context' => \context_module::instance($cm->id),
            'other' => ['submission_editable' => false],
        ]);
        \block_ltqnext\observer::acting_user($event);
        $this->assertFalse($cache->get($user->id));
    }

    /**
     * Enrolment, group membership and grades remove the entries of the person concerned.
     */
    public function test_enrolment_and_group_events_invalidate(): void {
        $course = $this->create_course();
        $this->create_page($course, 'Page');
        $user = $this->create_learner([]);
        $cache = \cache::make('block_ltqnext', 'items');
        $this->setUser($user);
        $this->assertSame(finder::STATE_NOCOURSES, store::dashboard()['state']);
        $this->assertNotFalse($cache->get($user->id));

        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        $this->assertFalse($cache->get($user->id));
        $this->assertSame(finder::STATE_ITEMS, store::dashboard()['state']);

        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
        $this->assertFalse($cache->get($user->id));

        store::dashboard();
        $plugin = enrol_get_plugin('manual');
        $instance = $this->get_manual_instance((int) $course->id);
        $plugin->unenrol_user($instance, $user->id);
        $this->assertFalse($cache->get($user->id));
        $this->assertSame(finder::STATE_NOCOURSES, store::dashboard()['state']);
    }

    /**
     * Rights and groups changed without an event about the person: capability override in the course, deleted group,
     * changed role definition. The course gets a new stamp or, above the course level, all entries are removed.
     */
    public function test_rights_and_group_changes_invalidate(): void {
        global $DB;
        $course = $this->create_course();
        $page = $this->create_page($course, 'Page');
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id]);
        $restriction = json_encode(\core_availability\tree::get_root_json([
            \availability_group\condition::get_json($group->id),
        ], \core_availability\tree::OP_AND, false));
        $grouppage = $this->create_page($course, 'Group page', ['availability' => $restriction]);
        $user = $this->create_learner([$course]);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
        $this->setUser($user);
        $record = $DB->get_record('course', ['id' => $course->id]);
        $this->assertContains($grouppage->cmid, $this->cmids(store::course($record)['items']));
        $this->assertSame([$page->cmid], $this->cmids(store::dashboard()['items']));

        // The group is deleted: no event about the member, the restricted page disappears at once.
        groups_delete_group($group->id);
        get_fast_modinfo(0, 0, true);
        $record = $DB->get_record('course', ['id' => $course->id]);
        $this->assertNotContains($grouppage->cmid, $this->cmids(store::course($record)['items']));

        // An override in the course takes the role of a learner away: the course disappears from the dashboard.
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability(
            'moodle/course:isincompletionreports',
            CAP_PROHIBIT,
            $studentrole,
            \context_course::instance($course->id)
        );
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($user);
        $this->assertSame(finder::STATE_NOLEARNING, store::dashboard()['state']);

        // Changes above the course level (role definition in the system context) remove all entries.
        $cache = \cache::make('block_ltqnext', 'items');
        $this->assertNotFalse($cache->get($user->id));
        assign_capability('moodle/course:isincompletionreports', CAP_ALLOW, $studentrole, \context_system::instance(), true);
        $this->assertFalse($cache->get($user->id));
    }

    /**
     * Guests get no entries, and nothing is cached for the shared guest account.
     */
    public function test_guest_is_not_cached(): void {
        global $DB;
        $course = $this->create_course();
        $this->create_page($course, 'Page');
        $this->setGuestUser();
        $record = $DB->get_record('course', ['id' => $course->id]);
        $this->assertSame(finder::STATE_EMPTY, store::course($record)['state']);
        $this->assertSame(finder::STATE_NOCOURSES, store::dashboard()['state']);
        $this->assertFalse(\cache::make('block_ltqnext', 'items')->get(guest_user()->id));
    }

    /**
     * Changes of a course take effect for all participants through the cache revision of the course, without
     * removing the entries of each participant.
     */
    public function test_course_change_via_cache_revision(): void {
        global $DB;
        $course = $this->create_course(['fullname' => 'Old name']);
        $this->create_page($course, 'Page');
        $user = $this->create_learner([$course]);
        $this->setUser($user);
        $this->assertSame('Old name', store::dashboard()['courses'][$course->id]['fullname']);

        $this->setAdminUser();
        update_course((object) ['id' => $course->id, 'fullname' => 'New name']);
        $this->setUser($user);
        $this->assertSame('New name', store::dashboard()['courses'][$course->id]['fullname']);

        $record = $DB->get_record('course', ['id' => $course->id]);
        $before = store::course($record);
        $newpage = $this->create_page($course, 'New page', ['section' => 0]);
        $record = $DB->get_record('course', ['id' => $course->id]);
        $this->assertNotSame($before, store::course($record));
        $this->assertContains($newpage->cmid, $this->cmids(store::course($record)['items']));
    }

    /**
     * Entries older than the maximum age are computed again, for deadlines and availability by date.
     */
    public function test_maximum_age(): void {
        global $DB;
        $course = $this->create_course();
        $page = $this->create_page($course, 'Page');
        $other = $this->create_page($course, 'Other');
        $user = $this->create_learner([$course]);
        $this->setUser($user);
        $this->assertSame([$page->cmid], $this->cmids(store::dashboard()['items']));

        // A change without event or hook, written directly to the table.
        $DB->insert_record('course_modules_completion', (object) [
            'coursemoduleid' => $page->cmid, 'userid' => $user->id, 'completionstate' => COMPLETION_COMPLETE,
            'timemodified' => self::NOW,
        ]);
        $this->assertSame([$page->cmid], $this->cmids(store::dashboard()['items']));

        $this->mock_clock_with_frozen(self::NOW + store::MAX_AGE);
        $this->assertSame([$other->cmid], $this->cmids(store::dashboard()['items']));
    }

    /**
     * The number of cached course pages per person is limited.
     */
    public function test_course_pages_are_limited(): void {
        global $DB;
        $courses = [];
        for ($i = 0; $i <= store::MAX_COURSES; $i++) {
            $courses[] = $this->create_course();
        }
        $user = $this->create_learner($courses);
        $this->setUser($user);
        foreach ($courses as $course) {
            store::course($DB->get_record('course', ['id' => $course->id]));
        }
        $entry = \cache::make('block_ltqnext', 'items')->get($user->id);
        $this->assertCount(store::MAX_COURSES, $entry['courses']);
        $this->assertArrayNotHasKey($courses[0]->id, $entry['courses']);
    }

    /**
     * Manual enrolment instance of a course.
     *
     * @param int $courseid Course id.
     * @return \stdClass
     */
    private function get_manual_instance(int $courseid): \stdClass {
        global $DB;
        return $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual'], '*', MUST_EXIST);
    }
}
