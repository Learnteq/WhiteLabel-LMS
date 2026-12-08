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

namespace local_ltqplatform\local;

use local_ltqplatform\tests\platform_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/platform_testcase.php');

/**
 * Tests of the banner: visibility by role and page, closing per level, costs per page.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(banner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class banner_test extends platform_testcase {
    /**
     * Reach the 100 percent level of the accounts.
     *
     * @return void
     */
    private function reach_full_level(): void {
        $this->set_limits(['users' => ['max' => $this->count_accounts(), 'warnAt' => [80, 100]]]);
        $sink = $this->redirectMessages();
        limits::refresh();
        $sink->close();
    }

    /**
     * A page with a layout.
     *
     * @param string $layout Page layout.
     * @return \moodle_page
     */
    private function page(string $layout = 'standard'): \moodle_page {
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url(new \moodle_url('/my/'));
        $page->set_pagelayout($layout);
        return $page;
    }

    /**
     * Render the banner for a page.
     *
     * @param \moodle_page $page Page.
     * @return string
     */
    private function render(\moodle_page $page): string {
        return banner::render($page->get_renderer('core'), $page);
    }

    /**
     * The most urgent level comes first, not the first key in alphabetical order (QA-L0.1.0-011).
     */
    public function test_items_ordered_by_level(): void {
        global $DB;
        $this->getDataGenerator()->create_course();
        $courses = $DB->count_records('course') - 1;
        // Courses at 80 percent sort before users alphabetically; users are at 100 percent.
        $this->set_limits([
            'courses' => ['max' => $courses / 0.8, 'warnAt' => [80, 100]],
            'users' => ['max' => $this->count_accounts(), 'warnAt' => [80, 100]],
        ]);
        $sink = $this->redirectMessages();
        limits::refresh();
        $sink->close();
        $this->setAdminUser();
        $items = banner::items($this->page());
        $this->assertSame(['local-ltqplatform-banner-users', 'local-ltqplatform-banner-courses'], array_column($items, 'id'));
        $this->assertSame('alert-danger', $items[0]['alertclass']);
    }

    /**
     * Administrators see the banner with the level, the usage and the links; the region has a name.
     */
    public function test_admin_sees_banner(): void {
        $this->force('portalurl', 'https://portal.example.org/instance');
        $this->reach_full_level();
        $this->setAdminUser();
        $html = $this->render($this->page());
        $this->assertStringContainsString('data-region="local_ltqplatform-banners"', $html);
        $this->assertStringContainsString('aria-label="' . get_string('banner_label', 'local_ltqplatform') . '"', $html);
        $this->assertStringContainsString('alert-danger', $html);
        $this->assertStringContainsString(s(get_string(
            'banner_full_title',
            'local_ltqplatform',
            (object) ['limit' => get_string('limit_users', 'local_ltqplatform')]
        )), $html);
        $this->assertStringContainsString('/local/ltqplatform/limits.php', $html);
        $this->assertStringContainsString('https://portal.example.org/instance', $html);
        $this->assertStringContainsString('/local/ltqplatform/dismiss.php', $html);
        $this->assertStringContainsString('name="sesskey"', $html);
    }

    /**
     * Only holders of local/ltqplatform:viewlimits see the warning levels.
     */
    public function test_visibility_by_role(): void {
        $this->reach_full_level();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $manager = $this->getDataGenerator()->create_user();
        $managerrole = $this->getDataGenerator()->create_role();
        assign_capability('local/ltqplatform:viewlimits', CAP_ALLOW, $managerrole, \context_system::instance());
        role_assign($managerrole, $manager->id, \context_system::instance());

        foreach ([$teacher, $student] as $user) {
            $this->setUser($user);
            $this->assertSame('', $this->render($this->page()));
        }
        $this->setUser($manager);
        $this->assertStringContainsString('local-ltqplatform-banner-users', $this->render($this->page()));
        $this->setGuestUser();
        $this->assertSame('', $this->render($this->page()));
        $this->setUser(null);
        $this->assertSame('', $this->render($this->page()));
    }

    /**
     * No banner on login, maintenance, embedded, popup, print and secure pages.
     */
    public function test_excluded_layouts(): void {
        $this->reach_full_level();
        $this->setAdminUser();
        foreach (banner::EXCLUDED_LAYOUTS as $layout) {
            $this->assertSame('', $this->render($this->page($layout)), $layout);
        }
        foreach (['standard', 'admin', 'course', 'frontpage', 'mydashboard', 'incourse'] as $layout) {
            $this->assertNotSame('', $this->render($this->page($layout)), $layout);
        }
    }

    /**
     * Closing hides the level until a higher one is reached; an unknown limit cannot be closed.
     */
    public function test_dismiss_per_level(): void {
        $this->getDataGenerator()->create_user();
        $count = $this->count_accounts();
        $this->set_limits(['users' => ['max' => $count + 0.5, 'warnAt' => [80, 100]]]);
        $sink = $this->redirectMessages();
        limits::refresh();
        $this->setAdminUser();
        $this->assertStringContainsString('alert-warning', $this->render($this->page()));
        $this->assertTrue(banner::dismiss('users'));
        $this->assertFalse(banner::dismiss('courses'));
        $this->assertSame('', $this->render($this->page()));

        // The next level shows the banner again.
        $this->getDataGenerator()->create_user();
        limits::refresh();
        $html = $this->render($this->page());
        $this->assertStringContainsString('alert-danger', $html);
        $sink->close();
    }

    /**
     * Below every level, without setting or with the feature off there is no banner.
     */
    public function test_no_banner_without_reached_level(): void {
        $this->setAdminUser();
        $this->assertSame('', $this->render($this->page()));
        $this->set_limits(['users' => ['max' => $this->count_accounts() * 10]]);
        limits::refresh();
        $this->assertSame('', $this->render($this->page()));
        $this->reach_full_level();
        compat::override_for_testing(['feature:local_ltqplatform:limits' => false]);
        $this->assertSame('', $this->render($this->page()));
    }

    /**
     * Unread notices appear for holders of local/ltqplatform:viewnotices.
     */
    public function test_notices_in_banner(): void {
        $this->force('notices', json_encode(['schemaVersion' => '1.0.0', 'notices' => [
            ['id' => 'one', 'title' => 'First', 'body' => 'Text'],
            ['id' => 'two', 'title' => 'Second', 'body' => 'Text'],
        ]]));
        $this->setAdminUser();
        $html = $this->render($this->page());
        $this->assertStringContainsString(get_string('banner_notices', 'local_ltqplatform', 2), $html);
        $this->assertStringContainsString('/local/ltqplatform/notices.php', $html);
        notices::mark_read();
        $this->assertSame('', $this->render($this->page()));
        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);
        $this->assertSame(0, count(banner::items($this->page())));
    }

    /**
     * With a filled cache a page costs no database query; people without the capability not even a cache access.
     */
    public function test_costs_per_page(): void {
        global $DB;
        $this->reach_full_level();
        $this->setAdminUser();
        $page = $this->page();
        $this->assertNotSame([], banner::items($page));
        $reads = $DB->perf_get_reads();
        banner::items($page);
        $this->assertSame($reads, $DB->perf_get_reads());

        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);
        banner::items($page);
        $reads = $DB->perf_get_reads();
        banner::items($page);
        $this->assertSame($reads, $DB->perf_get_reads());
    }

    /**
     * The hook adds the banner to the top of the body; the module that places it is required.
     */
    public function test_hook_callback(): void {
        global $PAGE;
        $this->reach_full_level();
        $this->setAdminUser();
        $PAGE = $this->page();
        $hook = new \core\hook\output\before_standard_top_of_body_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::before_standard_top_of_body_html($hook);
        $this->assertStringContainsString('local-ltqplatform-banner-users', $hook->get_output());
        $this->assertStringContainsString('local_ltqplatform/banner', $PAGE->requires->get_end_code());
    }

    /**
     * Uninstalling removes the preferences of all persons and the flags of the console.
     */
    public function test_uninstall_removes_preferences(): void {
        global $CFG, $DB;
        $user = $this->getDataGenerator()->create_user();
        set_user_preference(banner::PREFERENCE, '{"users":"80:1"}', $user->id);
        set_user_preference(notices::PREFERENCE, 'one', $user->id);
        set_user_preference('local_other_setting', 'keep', $user->id);
        require_once($CFG->dirroot . '/local/ltqplatform/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqplatform_uninstall());
        $this->assertSame(0, $DB->count_records_select(
            'user_preferences',
            $DB->sql_like('name', ':name'),
            ['name' => 'local\\_ltqplatform\\_%']
        ));
        $this->assertSame('keep', get_user_preferences('local_other_setting', null, $user->id));
    }
}
