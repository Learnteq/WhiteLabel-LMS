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

namespace local_ltqcalendar;

use local_ltqcalendar\local\hook_callbacks;
use local_ltqcalendar\local\token;
use local_ltqcalendar\tests\calendar_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/calendar_testcase.php');

/**
 * Tests of installation, uninstallation, the feature declaration and the link in the calendar of the core.
 *
 * @package    local_ltqcalendar
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcalendar\local\access::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqcalendar_uninstall')]
final class lifecycle_test extends calendar_testcase {
    /**
     * The installation created the table and registered capability, external function, observer and hook callbacks.
     */
    public function test_installation(): void {
        global $DB;
        $this->assertTrue($DB->get_manager()->table_exists(token::TABLE));
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'local/ltqcalendar:subscribe']));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqcalendar_reset_token']));
        $manager = \core\di::get(\core\hook\manager::class);
        foreach ([\local_ltqconsole\hook\feature_registration::class, \core\hook\output\before_http_headers::class] as $hook) {
            $this->assertContains('local_ltqcalendar', array_column($manager->get_callbacks_for_hook($hook), 'component'));
        }
    }

    /**
     * The control console knows the feature key, on by default, on the instance level only, and counts the
     * subscriptions.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(hook_callbacks::FEATURE));
        $this->assertTrue($features::enabled(hook_callbacks::FEATURE));
        $this->assertSame([CONTEXT_SYSTEM], array_values($features::get_declaration(hook_callbacks::FEATURE)->levels));

        $course = $this->getDataGenerator()->create_course();
        $this->assertSame(0, $features::count_data(hook_callbacks::FEATURE, \context_system::instance()));
        token::reset((int) $this->getDataGenerator()->create_user()->id);
        token::reset((int) $this->getDataGenerator()->create_user()->id);
        $this->assertSame(2, $features::count_data(hook_callbacks::FEATURE, \context_system::instance()));
        $this->assertSame(0, hook_callbacks::count_data(\context_course::instance($course->id)));
    }

    /**
     * The uninstallation removes the flags of the control console.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));

        require_once($CFG->dirroot . '/local/ltqcalendar/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqcalendar_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
    }

    /**
     * Header actions of a page after the callback ran on it.
     *
     * @param string $pagetype Page type.
     * @return string[]
     */
    private function header_actions(string $pagetype): array {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/calendar/view.php');
        $PAGE->set_pagetype($pagetype);
        hook_callbacks::add_calendar_action(new \core\hook\output\before_http_headers($PAGE->get_renderer('core')));
        return $PAGE->get_header_actions();
    }

    /**
     * The calendar of the core gets the link "Subscribe" (AK1); other pages do not.
     */
    public function test_calendar_action(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $actions = $this->header_actions(hook_callbacks::CALENDAR_PAGETYPE);
        $this->assertCount(1, $actions);
        $this->assertStringContainsString('/local/ltqcalendar/index.php', $actions[0]);
        $this->assertStringContainsString(get_string('subscribe', 'local_ltqcalendar'), $actions[0]);

        $this->assertSame([], $this->header_actions('site-index'));
        $this->assertSame([], $this->header_actions('calendar-export'));
    }

    /**
     * Guests and persons on a site with the feature switched off get no link, and nothing fails.
     */
    public function test_calendar_action_missing(): void {
        $this->setGuestUser();
        $this->assertSame([], $this->header_actions(hook_callbacks::CALENDAR_PAGETYPE));

        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame([], $this->header_actions(hook_callbacks::CALENDAR_PAGETYPE));
        $this->assertDebuggingNotCalled();
    }
}
