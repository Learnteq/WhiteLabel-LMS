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

namespace block_ltqnext\external;

use block_ltqnext\local\finder;
use block_ltqnext\tests\next_testcase;
use core_external\external_api;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/next_testcase.php');

/**
 * Tests of the web service block_ltqnext_get_items.
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_items::class)]
final class get_items_test extends next_testcase {
    /**
     * Call the function as the AJAX interface does and clean the result.
     *
     * @param int $courseid Course id.
     * @param int $page Page.
     * @param int $perpage Entries per page.
     * @return array
     */
    private function call(int $courseid = 0, int $page = 0, int $perpage = get_items::PERPAGE_DEFAULT): array {
        $result = get_items::execute($courseid, $page, $perpage);
        return external_api::clean_returnvalue(get_items::execute_returns(), $result);
    }

    /**
     * The dashboard returns the entries of the calling person only.
     */
    public function test_dashboard_returns_own_entries(): void {
        $course = $this->create_course();
        $assign = $this->create_assign($course, 'Due <b>soon</b>', self::NOW - DAYSECS);
        $page = $this->create_page($course, 'Page');
        $one = $this->create_learner([$course]);
        $two = $this->create_learner([$course]);
        $this->complete($assign, $two);

        $this->setUser($one);
        $result = $this->call();
        $this->assertSame('dashboard', $result['mode']);
        $this->assertSame(finder::STATE_ITEMS, $result['state']);
        $this->assertSame($assign->cmid, $result['items'][0]['cmid']);
        $this->assertTrue($result['items'][0]['overdue']);
        $this->assertSame('Due soon', $result['items'][0]['name']);
        $this->assertSame((int) $course->id, $result['courses'][0]['courseid']);

        $this->setUser($two);
        $result = $this->call();
        $this->assertSame([$page->cmid], array_column($result['items'], 'cmid'));
    }

    /**
     * The function has no parameter for another person.
     */
    public function test_no_parameter_for_another_person(): void {
        $keys = array_keys(get_items::execute_parameters()->keys);
        $this->assertSame(['courseid', 'page', 'perpage'], $keys);
    }

    /**
     * Course entries need access to the course.
     */
    public function test_course_requires_access(): void {
        $course = $this->create_course();
        $page = $this->create_page($course, 'Page');
        $user = $this->create_learner([$course]);
        $this->setUser($user);
        $result = $this->call((int) $course->id);
        $this->assertSame('course', $result['mode']);
        $this->assertSame($page->cmid, $result['items'][0]['cmid']);
        $this->assertSame(finder::SOURCE_START, $result['items'][0]['source']);
        $this->assertTrue($result['courses'][0]['tracking']);

        $stranger = $this->getDataGenerator()->create_user();
        $this->setUser($stranger);
        $this->expectException(\require_login_exception::class);
        $this->call((int) $course->id);
    }

    /**
     * Paging with total and page size.
     */
    public function test_paging(): void {
        $courses = [];
        for ($i = 0; $i < 3; $i++) {
            $course = $this->create_course();
            $this->create_page($course, 'Page ' . $i);
            $courses[] = $course;
        }
        $user = $this->create_learner($courses);
        $this->setUser($user);
        $all = $this->call();
        $this->assertSame(3, $all['total']);
        $this->assertSame(50, get_items::PERPAGE_DEFAULT);
        $this->assertSame(500, get_items::MAX_PERPAGE);
        $this->assertCount(3, $this->call(0, 0, get_items::MAX_PERPAGE)['items']);
        $second = $this->call(0, 1, 2);
        $this->assertSame(3, $second['total']);
        $this->assertCount(1, $second['items']);
        $this->assertSame($all['items'][2]['cmid'], $second['items'][0]['cmid']);
    }

    /**
     * Invalid input is rejected.
     *
     * @param int $courseid Course id.
     * @param int $page Page.
     * @param int $perpage Entries per page.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_input_provider')]
    public function test_invalid_input(int $courseid, int $page, int $perpage): void {
        $this->setUser($this->getDataGenerator()->create_user());
        if ($courseid === -2) {
            $courseid = SITEID;
        }
        $this->expectException(\invalid_parameter_exception::class);
        $this->call($courseid, $page, $perpage);
    }

    /**
     * Invalid inputs.
     *
     * @return array
     */
    public static function invalid_input_provider(): array {
        return [
            'negative page' => [0, -1, 10],
            'page size zero' => [0, 0, 0],
            'page size too large' => [0, 0, 501],
            'negative course' => [-1, 0, 10],
            'site course' => [-2, 0, 10],
            'missing course' => [987654, 0, 10],
        ];
    }

    /**
     * With the feature switched off the function fails with featuredisabled.
     */
    public function test_feature_off(): void {
        $course = $this->create_course();
        $user = $this->create_learner([$course]);
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_system::instance(), false);
        $this->setUser($user);
        try {
            $this->call();
            $this->fail('The function must fail with the feature switched off.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_system::instance(), true);
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_course::instance($course->id), false);
        $result = $this->call();
        $this->assertSame('dashboard', $result['mode']);
        // The only course is switched off: no entries of it on the dashboard.
        $this->assertSame(finder::STATE_NOLEARNING, $result['state']);
        $this->assertSame([], $result['items']);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqconsole'));
        $this->call((int) $course->id);
    }

    /**
     * Guests are rejected, also in a course with guest access: all guests share one account, its cache entry and log.
     */
    public function test_guest_is_rejected(): void {
        global $DB;
        $course = $this->create_course();
        $page = $this->create_page($course, 'Page');
        $guest = enrol_get_plugin('guest');
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'guest'], '*', MUST_EXIST);
        $guest->update_status($instance, ENROL_INSTANCE_ENABLED);
        $this->setGuestUser();
        $this->visit($page, guest_user());
        try {
            $this->call((int) $course->id);
            $this->fail('Guests must be rejected.');
        } catch (\require_login_exception $e) {
            $this->assertFalse(\cache::make('block_ltqnext', 'items')->get(guest_user()->id));
        }
        $this->expectException(\require_login_exception::class);
        $this->call();
    }

    /**
     * The function is declared for AJAX, reads only and needs a login.
     */
    public function test_declaration(): void {
        global $DB;
        $function = $DB->get_record('external_functions', ['name' => 'block_ltqnext_get_items'], '*', MUST_EXIST);
        $this->assertSame('block_ltqnext', $function->component);
        $info = external_api::external_function_info('block_ltqnext_get_items');
        $this->assertTrue($info->allowed_from_ajax);
        $this->assertTrue($info->loginrequired);
        $this->assertSame('read', $info->type);
    }
}
