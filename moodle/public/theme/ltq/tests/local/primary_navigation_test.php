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

namespace theme_ltq\local;

use core\navigation\views\primary;

/**
 * Tests of the flat primary navigation (US-E02-004 AK1, package 2e).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(primary_navigation::class)]
final class primary_navigation_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        // From 5.3 the site can switch off site home and My courses in the navigation; both are on here.
        $CFG->enablemyhome = 1;
        $CFG->enablemycourses = 1;
        $CFG->enabledashboard = 1;
    }

    /**
     * Primary navigation of a page with a theme, built by the core with all hook callbacks.
     *
     * @param string $theme Theme name.
     * @return string[] Keys of the top level entries.
     */
    private function keys(string $theme = 'ltq'): array {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_url('/my/courses.php');
        $PAGE->set_context(\context_system::instance());
        $PAGE->force_theme($theme);
        $primary = new primary($PAGE);
        $primary->initialise();
        return $primary->get_children_key_list();
    }

    /**
     * Learners see Start, My courses, Calendar, Messages and Help, at most five entries.
     */
    public function test_flat_for_learners(): void {
        global $CFG;
        $CFG->messaging = 1;
        set_config('helpurl', 'https://help.example.com/', 'theme_ltq');
        $this->setUser($this->getDataGenerator()->create_user());
        $keys = $this->keys();
        $this->assertSame(['myhome', 'mycourses', 'calendar', 'messages', primary_navigation::HELP], $keys);
        $this->assertLessThanOrEqual(5, count($keys));
    }

    /**
     * With the site home as home page the entry Start leads there; without messaging and help there is no entry.
     */
    public function test_site_home_without_messaging(): void {
        global $CFG, $PAGE;
        $CFG->messaging = 0;
        $CFG->docroot = '';
        set_config('defaulthomepage', HOMEPAGE_SITE);
        $this->setUser($this->getDataGenerator()->create_user());
        $keys = $this->keys();
        $this->assertSame(['home', 'mycourses', 'calendar'], $keys);
        $PAGE = new \moodle_page();
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());
        $PAGE->force_theme('ltq');
        $primary = new primary($PAGE);
        $primary->initialise();
        $this->assertSame(get_string('nav:start', 'theme_ltq'), $primary->get('home')->text);
    }

    /**
     * Administrators keep Site administration as last entry.
     */
    public function test_admin(): void {
        $this->setAdminUser();
        $keys = $this->keys();
        $this->assertSame('siteadminnode', end($keys));
        $this->assertNotContains('home', $keys);
    }

    /**
     * With the setting off, for guests and on other themes the navigation of the core stays (AK4).
     */
    public function test_boost_behaviour(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $boost = $this->keys('boost');
        set_config('flatprimarynav', 0, 'theme_ltq');
        $this->assertSame($boost, $this->keys());
        $this->assertNotContains('calendar', $boost);

        set_config('flatprimarynav', 1, 'theme_ltq');
        $this->setGuestUser();
        $this->assertNotContains('messages', $this->keys());
    }

    /**
     * Target of the help entry.
     */
    public function test_help_url(): void {
        global $CFG;
        $CFG->docroot = 'https://docs.example.org';
        $this->assertStringStartsWith('https://docs.example.org', primary_navigation::help_url()->out(false));
        set_config('helpurl', 'https://help.example.com/start', 'theme_ltq');
        $this->assertSame('https://help.example.com/start', primary_navigation::help_url()->out(false));
        set_config('helpurl', '', 'theme_ltq');
        $CFG->docroot = '';
        $this->assertNull(primary_navigation::help_url());
        // The default documentation of Moodle is no help of the platform (QA-TH0.3.0-016).
        $CFG->docroot = 'https://docs.moodle.org/';
        $this->assertNull(primary_navigation::help_url());
    }
}
