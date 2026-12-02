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

namespace tool_ltqexport\local;

use tool_ltqexport\tests\export_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/export_testcase.php');

/**
 * Tests of the rights and of the selection of courses (US-E20-002; 07, section 6.2).
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
final class access_test extends export_testcase {
    /**
     * Courses of a category with and without subcategories; category 0 means all courses without the front page.
     */
    public function test_courses_in_category(): void {
        $parent = $this->getDataGenerator()->create_category();
        $child = $this->getDataGenerator()->create_category(['parent' => $parent->id]);
        $a = $this->getDataGenerator()->create_course(['category' => $parent->id]);
        $b = $this->getDataGenerator()->create_course(['category' => $child->id]);
        $this->assertSame([(int) $a->id], access::courses_in_category((int) $parent->id, false));
        $this->assertSame([(int) $a->id, (int) $b->id], access::courses_in_category((int) $parent->id, true));
        $all = access::courses_in_category(0, true);
        $this->assertNotContains(SITEID, $all);
        $this->assertContains((int) $b->id, $all);
    }

    /**
     * A list accepts ids, short names and ID numbers, separated by lines or commas; unknown entries and the front
     * page are reported.
     */
    public function test_resolve_list(): void {
        $a = $this->getDataGenerator()->create_course(['shortname' => 'ALPHA', 'idnumber' => 'ID-B']);
        $b = $this->getDataGenerator()->create_course(['shortname' => 'BETA']);
        [$found, $unknown] = access::resolve_list("ALPHA\n{$b->id}, ID-B\n\n NOPE ," . SITEID);
        $this->assertSame([(int) $a->id, (int) $b->id], $found);
        $this->assertSame(['NOPE', (string) SITEID], $unknown);
    }

    /**
     * A manager of a category may export its courses only, without user data unless the role allows it; the site
     * administrator may export everything.
     */
    public function test_check_request_rights(): void {
        global $DB;
        $own = $this->getDataGenerator()->create_category();
        $other = $this->getDataGenerator()->create_category();
        $mine = $this->getDataGenerator()->create_course(['category' => $own->id, 'shortname' => 'MINE']);
        $this->getDataGenerator()->create_course(['category' => $other->id, 'shortname' => 'THEIRS']);
        $manager = $this->create_category_manager((int) $own->id);
        $this->setUser($manager);

        [$ids, $params, $errors] = access::check_request((object) ['scope' => 'category', 'categoryid' => $own->id,
            'includesub' => 1], (int) $manager->id);
        $this->assertSame([], $errors);
        $this->assertSame([(int) $mine->id], $ids);
        $this->assertSame(\context_coursecat::instance($own->id)->id, $params['contextid']);
        $this->assertFalse($params['userdata']);

        [, , $errors] = access::check_request(
            (object) ['scope' => 'category', 'categoryid' => $other->id],
            (int) $manager->id
        );
        $this->assertArrayHasKey('categoryid', $errors);
        [, , $errors] = access::check_request((object) ['scope' => 'category', 'categoryid' => 0], (int) $manager->id);
        $this->assertArrayHasKey('categoryid', $errors);
        [, , $errors] = access::check_request(
            (object) ['scope' => 'list', 'courselist' => "MINE\nTHEIRS"],
            (int) $manager->id
        );
        $this->assertStringContainsString('THEIRS', $errors['courselist']);
        [$ids, $params, $errors] = access::check_request(
            (object) ['scope' => 'list', 'courselist' => 'MINE'],
            (int) $manager->id
        );
        $this->assertSame([], $errors);
        $this->assertSame([(int) $own->id], $params['categoryids']);
        $this->assertSame(\context_coursecat::instance($own->id)->id, $params['contextid']);

        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        assign_capability(access::CAP_USERDATA, CAP_PROHIBIT, $roleid, \context_coursecat::instance($own->id));
        [, , $errors] = access::check_request((object) ['scope' => 'category', 'categoryid' => $own->id,
            'userdata' => 1], (int) $manager->id);
        $this->assertStringContainsString('MINE', $errors['categoryid']);
        $this->assertFalse(access::can_export_userdata(\context_coursecat::instance($own->id), (int) $manager->id));
        $this->assertTrue(access::can_export(\context_coursecat::instance($own->id), (int) $manager->id));
        $this->assertSame([(int) $own->id], array_keys(access::categories()));
    }

    /**
     * Invalid selections are rejected with a message for the field.
     */
    public function test_check_request_errors(): void {
        global $USER;
        $category = $this->getDataGenerator()->create_category();
        [, , $errors] = access::check_request(
            (object) ['scope' => 'category', 'categoryid' => $category->id],
            (int) $USER->id
        );
        $this->assertSame(get_string('error_nocourses', 'tool_ltqexport'), $errors['categoryid']);
        [, , $errors] = access::check_request((object) ['scope' => 'category', 'categoryid' => 99999], (int) $USER->id);
        $this->assertSame(get_string('error_unknowncategory', 'tool_ltqexport'), $errors['categoryid']);
        [, , $errors] = access::check_request((object) ['scope' => 'other'], (int) $USER->id);
        $this->assertArrayHasKey('scope', $errors);
        [, , $errors] = access::check_request((object) ['scope' => 'list', 'courselist' => '<b>X</b>'], (int) $USER->id);
        $this->assertStringContainsString('&lt;b&gt;X&lt;/b&gt;', $errors['courselist']);

        $courses = [];
        for ($i = 0; $i < 3; $i++) {
            $courses[] = (int) $this->getDataGenerator()->create_course(['category' => $category->id])->id;
        }
        set_config('maxcourses', 2, 'tool_ltqexport');
        [, , $errors] = access::check_request(
            (object) ['scope' => 'category', 'categoryid' => $category->id],
            (int) $USER->id
        );
        $this->assertStringContainsString('3 courses', $errors['categoryid']);
        set_config('maxcourses', 10, 'tool_ltqexport');
        set_config('maxactivejobs', 1, 'tool_ltqexport');
        $this->start_list([$courses[0]]);
        [, , $errors] = access::check_request((object) ['scope' => 'list', 'courseids' => [$courses[1]]], (int) $USER->id);
        $this->assertSame(get_string('error_toomanyjobs', 'tool_ltqexport', 1), $errors['courselist']);
        $this->expectException(\moodle_exception::class);
        $this->start_list([$courses[1]]);
    }

    /**
     * A list of courses in two sibling categories with rights in both: the job belongs to the system context, and
     * access needs the right in both categories.
     */
    public function test_list_in_sibling_categories_and_job_access(): void {
        global $DB;
        $a = $this->getDataGenerator()->create_category();
        $b = $this->getDataGenerator()->create_category();
        $ca = $this->getDataGenerator()->create_course(['category' => $a->id]);
        $cb = $this->getDataGenerator()->create_course(['category' => $b->id]);
        $manager = $this->create_category_manager((int) $a->id);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $this->getDataGenerator()->role_assign($roleid, $manager->id, \context_coursecat::instance($b->id)->id);
        $this->setUser($manager);
        $job = $this->start_list([$ca->id, $cb->id]);
        $params = job::params($job);
        $this->assertSame(\context_system::instance()->id, $params['contextid']);
        $this->assertEqualsCanonicalizing([(int) $a->id, (int) $b->id], $params['categoryids']);
        $this->assertTrue(access::can_access_job($job, (int) $manager->id));

        $other = $this->getDataGenerator()->create_user();
        $this->assertFalse(access::can_access_job($job, (int) $other->id));
        $this->assertFalse(access::can_access_job($job, (int) get_admin()->id));

        role_unassign($roleid, $manager->id, \context_coursecat::instance($b->id)->id);
        $this->assertFalse(access::can_access_job($job, (int) $manager->id));
    }

    /**
     * The feature flag of the console switches the start off.
     */
    public function test_feature_off(): void {
        $course = $this->getDataGenerator()->create_course();
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertFalse(compat::feature_enabled());
        try {
            $this->start_list([$course->id]);
            $this->fail('Exception expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), true);
        $this->assertTrue(compat::feature_enabled());
    }
}
