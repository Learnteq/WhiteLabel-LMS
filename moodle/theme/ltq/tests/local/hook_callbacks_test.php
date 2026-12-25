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

use core\hook\output\before_html_attributes;
use core\hook\output\before_standard_head_html_generation;

/**
 * Tests of the hook callbacks of theme_ltq.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class hook_callbacks_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $PAGE;
        parent::setUp();
        $this->resetAfterTest();
        $PAGE = new \moodle_page();
        $PAGE->set_url('/my/');
        $PAGE->force_theme('ltq');
    }

    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * The theme reports its own limitation, only when it is the theme of the site (OP-7.Y06).
     */
    public function test_known_limitations(): void {
        if (!class_exists(\local_ltqa11y\hook\known_limitations::class)) {
            $this->markTestSkipped('local_ltqa11y is not installed.');
        }
        set_config('theme', 'boost');
        $hook = new \local_ltqa11y\hook\known_limitations('en');
        hook_callbacks::known_limitations($hook);
        $this->assertSame([], $hook->get_limitations());

        set_config('theme', 'ltq');
        $hook = new \local_ltqa11y\hook\known_limitations('en');
        hook_callbacks::known_limitations($hook);
        $this->assertSame(['theme_ltq'], array_column($hook->get_limitations(), 'component'));
        $this->assertSame(
            get_string('limitation:darkalert:title', 'theme_ltq'),
            $hook->get_limitations()[0]['title']
        );
    }

    /**
     * Own layer (5.1, 5.2): the html element carries the rendered and the chosen mode.
     */
    public function test_html_attributes_own_layer(): void {
        global $PAGE;
        compat::override_for_testing(['corecolourmode' => false]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        set_user_preference(compat::OWN_COLOUR_PREFERENCE, 'dark');
        $hook = new before_html_attributes($PAGE->get_renderer('core'));
        hook_callbacks::before_html_attributes($hook);
        $this->assertSame('dark', $hook->get_attributes()['data-bs-theme']);
        $this->assertSame('dark', $hook->get_attributes()['data-colourmode']);

        set_user_preference(compat::OWN_COLOUR_PREFERENCE, 'auto');
        $hook = new before_html_attributes($PAGE->get_renderer('core'));
        hook_callbacks::before_html_attributes($hook);
        $this->assertSame('light', $hook->get_attributes()['data-bs-theme']);
        $this->assertSame('auto', $hook->get_attributes()['data-colourmode']);
    }

    /**
     * Core layer (5.3): the core sets the attributes, the theme adds none (no second mode, US-E12-010 AK6).
     */
    public function test_html_attributes_core_layer(): void {
        global $PAGE;
        if (!class_exists('\theme_boost\colour_mode')) {
            $this->markTestSkipped('No core colour mode in this version.');
        }
        set_config('enablecolourmodes', 1, 'theme_boost');
        $hook = new before_html_attributes($PAGE->get_renderer('core'));
        hook_callbacks::before_html_attributes($hook);
        $this->assertArrayNotHasKey('data-colourmode', $hook->get_attributes());
        // The start script of the core is active, so the theme adds none (QA-T0.1.0-016).
        $head = new before_standard_head_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::before_standard_head_html_generation($head);
        $this->assertSame('', $head->get_output());
        // With the listener of the core disabled, the theme adds its own.
        compat::override_for_testing(['corestartscript' => false]);
        $head = new before_standard_head_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::before_standard_head_html_generation($head);
        $this->assertStringContainsString('/theme/ltq/js/colourmode-boot.js', $head->get_output());
    }

    /**
     * Core colour mode present but switched off (after an upgrade from 5.2 to 5.3): the theme renders the mode
     * with its own layer and its own start script (QA-T0.1.0-004).
     */
    public function test_core_colour_mode_switched_off(): void {
        global $PAGE;
        if (!class_exists('\theme_boost\colour_mode')) {
            $this->markTestSkipped('No core colour mode in this version.');
        }
        set_config('enablecolourmodes', 0, 'theme_boost');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        set_user_preference(compat::OWN_COLOUR_PREFERENCE, 'dark');
        $hook = new before_html_attributes($PAGE->get_renderer('core'));
        hook_callbacks::before_html_attributes($hook);
        $this->assertSame('dark', $hook->get_attributes()['data-bs-theme']);
        $head = new before_standard_head_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::before_standard_head_html_generation($head);
        $this->assertStringContainsString('/theme/ltq/js/colourmode-boot.js', $head->get_output());
        $menu = new \core_user\hook\extend_user_menu();
        hook_callbacks::extend_user_menu($menu);
        $this->assertCount(1, compat::user_menu_takes_items() ? $menu->get_menu_items() : $menu->get_navitems());
    }

    /**
     * After login the mode chosen before login is taken over through the hook (US-E12-003 AK7).
     */
    public function test_after_login_completed(): void {
        compat::override_for_testing(['corecolourmode' => false]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $_COOKIE[compat::OWN_COLOUR_PREFERENCE] = 'dark';
        try {
            \core\di::get(\core\hook\manager::class)->dispatch(new \core_user\hook\after_login_completed());
        } finally {
            unset($_COOKIE[compat::OWN_COLOUR_PREFERENCE]);
        }
        $this->assertSame('dark', get_user_preferences(compat::OWN_COLOUR_PREFERENCE, null, $user->id));
    }

    /**
     * Other themes are left alone.
     */
    public function test_other_theme_untouched(): void {
        global $PAGE;
        compat::override_for_testing(['corecolourmode' => false]);
        $PAGE = new \moodle_page();
        $PAGE->force_theme('boost');
        $hook = new before_html_attributes($PAGE->get_renderer('core'));
        hook_callbacks::before_html_attributes($hook);
        $this->assertArrayNotHasKey('data-colourmode', $hook->get_attributes());
        $head = new before_standard_head_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::before_standard_head_html_generation($head);
        $this->assertSame('', $head->get_output());
    }

    /**
     * The start script is an external file, not inline code (US-E19-002), and stays below 1 KB gzip.
     */
    public function test_start_script_external(): void {
        global $PAGE, $CFG;
        compat::override_for_testing(['corecolourmode' => false]);
        $hook = new before_standard_head_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::before_standard_head_html_generation($hook);
        $html = $hook->get_output();
        $this->assertMatchesRegularExpression('#<script src="[^"]+/theme/ltq/js/colourmode-boot\.js\?rev=[^"]+"></script>#', $html);
        $file = $CFG->dirroot . '/theme/ltq/js/colourmode-boot.js';
        $this->assertLessThan(1024, strlen(gzencode(file_get_contents($file), 9)));
    }

    /**
     * The user menu offers one entry "Appearance" that leads to the page Appearance (US-E01-008 AK1, US-E12-003 AK6).
     */
    public function test_user_menu_items(): void {
        global $PAGE;
        compat::override_for_testing(['corecolourmode' => false]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $hook = new \core_user\hook\extend_user_menu();
        hook_callbacks::extend_user_menu($hook);
        $items = compat::user_menu_takes_items() ? $hook->get_menu_items() : $hook->get_navitems();
        $this->assertCount(1, $items);
        $item = reset($items);
        $exported = compat::user_menu_takes_items() ? (object) $item->export_for_template($PAGE->get_renderer('core')) : $item;
        $this->assertSame(get_string('appearance', 'theme_ltq'), $exported->title);
        $this->assertStringContainsString('/theme/ltq/colourmode.php', (string) $exported->url);
        $this->assertStringNotContainsString('sesskey=', (string) $exported->url);
    }

    /**
     * The personal appearance is rendered on the html element, also when the core colour mode is in use.
     */
    public function test_appearance_attributes(): void {
        global $PAGE;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        appearance::set(appearance::PREF_FONTSCALE, '150');
        appearance::set(appearance::PREF_READABLEFONT, '1');
        appearance::set(appearance::PREF_MOTION, 'reduce');
        foreach ([false, true] as $core) {
            compat::override_for_testing(['corecolourmode' => $core]);
            $hook = new before_html_attributes($PAGE->get_renderer('core'));
            hook_callbacks::before_html_attributes($hook);
            $attributes = $hook->get_attributes();
            $this->assertSame('150', $attributes['data-ltq-fontscale']);
            $this->assertSame('readable', $attributes['data-ltq-font']);
            $this->assertSame('reduce', $attributes['data-ltq-motion']);
        }
    }

    /**
     * Guests get no user menu items.
     */
    public function test_user_menu_not_for_guests(): void {
        $this->setGuestUser();
        $hook = new \core_user\hook\extend_user_menu();
        hook_callbacks::extend_user_menu($hook);
        $items = compat::user_menu_takes_items() ? $hook->get_menu_items() : $hook->get_navitems();
        $this->assertCount(0, $items);
    }
}
