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

namespace local_ltqfeedback\output;

use local_ltqfeedback\local\compat;
use local_ltqfeedback\local\hook_callbacks;
use local_ltqfeedback\local\listing;
use local_ltqfeedback\local\seen;
use local_ltqfeedback\tests\feedback_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/feedback_testcase.php');

/**
 * Tests of the output: page, user menu, profile and the view of the app.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(mobile::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqfeedback_myprofile_navigation')]
final class output_test extends feedback_testcase {
    /**
     * A student with one graded assignment.
     *
     * @return array Student, course, assignment.
     */
    private function graded_student(): array {
        $course = $this->create_course(['fullname' => 'Accounting']);
        $student = $this->create_user_in([$course]);
        $assign = $this->create_assign($course, 'Balance sheet');
        $grade = $this->grade_assign($assign, $student, 87, '<p>Clear structure</p>', self::NOW - HOURSECS);
        $this->add_feedback_file($assign, $grade, 'annotated.pdf');
        return [$student, $course, $assign];
    }

    /**
     * Render the page content.
     *
     * @param int $userid Person.
     * @param int $courseid Course filter.
     * @param string $period Period filter.
     * @return string
     */
    private function render_page(int $userid, int $courseid = 0, string $period = 'all'): string {
        global $PAGE;
        $PAGE->set_url('/local/ltqfeedback/index.php');
        $data = listing::get($userid, $courseid, listing::period_start($period, compat::now()));
        $output = $PAGE->get_renderer('core');
        return $output->render(new page($data, $courseid, $period, 0, listing::PERPAGE_DEFAULT));
    }

    /**
     * The page lists the entry with heading, course, grade, feedback, files and the text "New".
     */
    public function test_page_with_entries(): void {
        [$student, $course] = $this->graded_student();
        $this->setUser($student);
        $html = $this->render_page((int) $student->id);
        $this->assertStringContainsString('<h2 class="local-ltqfeedback-heading"', $html);
        $this->assertMatchesRegularExpression('~<h3[^>]*><a href="[^"]*/mod/assign/view.php\?id=\d+">Balance sheet</a>~', $html);
        $this->assertStringContainsString('<span class="local-ltqfeedback-new">New</span>', $html);
        $this->assertStringContainsString('Accounting', $html);
        $this->assertStringContainsString('87.00 out of 100.00', $html);
        $this->assertStringContainsString('Clear structure', $html);
        $this->assertStringContainsString('annotated.pdf', $html);
        $this->assertStringContainsString('1 entry', $html);
        $this->assertStringContainsString('<option value="' . $course->id . '"', $html);
        $this->assertStringNotContainsString('local-ltqfeedback-empty', $html);

        seen::set((int) $student->id, self::NOW);
        $this->assertStringNotContainsString('<span class="local-ltqfeedback-new">', $this->render_page((int) $student->id));
    }

    /**
     * Without entries the page shows the empty state; with filters it offers to show all feedback.
     */
    public function test_page_empty(): void {
        $student = $this->create_user_in([$this->create_course()]);
        $this->setUser($student);
        $html = $this->render_page((int) $student->id);
        $this->assertStringContainsString('No feedback yet', $html);
        $this->assertStringNotContainsString('<ul class="local-ltqfeedback-list">', $html);

        [$graded] = $this->graded_student();
        $this->setUser($graded);
        $html = $this->render_page((int) $graded->id, 0, 'week');
        $this->assertStringContainsString('Balance sheet', $html);
        $this->clock->set_to(self::NOW + 30 * DAYSECS);
        $html = $this->render_page((int) $graded->id, 0, 'week');
        $this->assertStringContainsString('No feedback for this selection', $html);
        $this->assertStringContainsString('Show all feedback', $html);
    }

    /**
     * The user menu has "My feedback" for participants; it is missing for guests, without the capability and with the
     * feature switched off, without an error (US-E06-007 AK1 and AK4).
     */
    public function test_user_menu(): void {
        global $DB;
        $student = $this->create_user_in([$this->create_course()]);
        $this->setUser($student);
        $links = $this->menu_links();
        $this->assertCount(1, $links);
        $this->assertSame('My feedback', $links[0]['title']);
        $this->assertStringContainsString('/local/ltqfeedback/index.php', $links[0]['url']);

        $this->setGuestUser();
        $this->assertSame([], $this->menu_links());

        $this->setUser($student);
        compat::override_for_testing(['feature:local_ltqfeedback' => false]);
        $this->assertSame([], $this->menu_links());
        compat::override_for_testing(null);

        \local_ltqconsole\api\features::set_state('local_ltqfeedback', \context_system::instance(), false);
        $this->assertSame([], $this->menu_links());
        \local_ltqconsole\api\features::set_state('local_ltqfeedback', \context_system::instance(), null);
        $this->assertCount(1, $this->menu_links());

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'user']);
        assign_capability('local/ltqfeedback:view', CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);
        $this->assertSame([], $this->menu_links());
    }

    /**
     * The hook manager of the core calls the callback of the plugin for the user menu, so that the entry appears once.
     */
    public function test_user_menu_through_hook_manager(): void {
        $student = $this->create_user_in([$this->create_course()]);
        $this->setUser($student);
        $hook = new \core_user\hook\extend_user_menu();
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        $urls = array_column(compat::user_menu_links($hook), 'url');
        $this->assertCount(1, array_filter($urls, fn(string $url): bool => str_contains($url, '/local/ltqfeedback/index.php')));
    }

    /**
     * Links that the hook callbacks add to the user menu.
     *
     * @return array
     */
    private function menu_links(): array {
        $hook = new \core_user\hook\extend_user_menu();
        hook_callbacks::extend_user_menu($hook);
        return compat::user_menu_links($hook);
    }

    /**
     * The own profile links to "My feedback"; profiles of other persons do not.
     */
    public function test_profile(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/ltqfeedback/lib.php');
        $student = $this->create_user_in([$this->create_course()]);
        $this->setUser($student);
        $tree = new \core_user\output\myprofile\tree();
        local_ltqfeedback_myprofile_navigation($tree, $student, true, null);
        $this->assertArrayHasKey('local_ltqfeedback', $tree->nodes);

        $tree = new \core_user\output\myprofile\tree();
        local_ltqfeedback_myprofile_navigation($tree, $student, false, null);
        $this->assertArrayNotHasKey('local_ltqfeedback', $tree->nodes);

        compat::override_for_testing(['feature:local_ltqfeedback' => false]);
        $tree = new \core_user\output\myprofile\tree();
        local_ltqfeedback_myprofile_navigation($tree, $student, true, null);
        $this->assertArrayNotHasKey('local_ltqfeedback', $tree->nodes);
    }

    /**
     * The app view contains the same entries as the page, passed as data, and sets the time of the visit
     * (US-E04-011 AK2).
     */
    public function test_mobile_view(): void {
        [$student, $course, $assign] = $this->graded_student();
        $this->setUser($student);
        $result = mobile::mobile_view([]);
        $this->assertSame('main', $result['templates'][0]['id']);
        $this->assertStringNotContainsString('Balance sheet', $result['templates'][0]['html']);
        $this->assertStringContainsString('CONTENT_OTHERDATA.items', $result['templates'][0]['html']);
        $items = json_decode($result['otherdata']['items'], true);
        $this->assertCount(1, $items);
        $this->assertSame('Balance sheet', $items[0]['name']);
        $this->assertSame('Accounting', $items[0]['coursename']);
        $this->assertSame('87.00 out of 100.00', $items[0]['grade']);
        $this->assertStringContainsString('Clear structure', $items[0]['feedback']);
        $this->assertSame('module', $items[0]['contextlevel']);
        $this->assertSame((int) $assign->cmid, $items[0]['contextinstanceid']);
        $this->assertSame((int) $course->id, $items[0]['courseid']);
        $this->assertSame('annotated.pdf', $items[0]['files'][0]['filename']);
        $this->assertTrue($items[0]['isnew']);
        $strings = json_decode($result['otherdata']['strings'], true);
        $this->assertSame('New', $strings['new']);
        $this->assertSame(self::NOW, seen::get((int) $student->id));
    }

    /**
     * The app handler is disabled for persons who cannot open the page, without an error (US-E04-011 AK3).
     */
    public function test_mobile_init(): void {
        $student = $this->create_user_in([$this->create_course()]);
        $this->setUser($student);
        $this->assertFalse(mobile::mobile_init([])['disabled']);
        \local_ltqconsole\api\features::set_state('local_ltqfeedback', \context_system::instance(), false);
        $this->assertTrue(mobile::mobile_init([])['disabled']);
        $this->expectException(\moodle_exception::class);
        mobile::mobile_view([]);
    }

    /**
     * The app handler is declared in db/mobile.php with the main menu of the app.
     */
    public function test_mobile_definition(): void {
        global $CFG;
        $addons = [];
        include($CFG->dirroot . '/local/ltqfeedback/db/mobile.php');
        $handler = $addons['local_ltqfeedback']['handlers']['myfeedback'];
        $this->assertSame('CoreMainMenuDelegate', $handler['delegate']);
        $this->assertTrue(method_exists(mobile::class, $handler['method']));
        $this->assertTrue(method_exists(mobile::class, $handler['init']));
        $this->assertSame('My feedback', get_string($handler['displaydata']['title'], 'local_ltqfeedback'));
    }
}
