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

/**
 * Tests of the compatibility layer (feature detection, ADR-0012).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
final class compat_test extends \advanced_testcase {
    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Detection follows the classes and methods of the running core.
     */
    public function test_detection_follows_core(): void {
        $this->assertSame(class_exists('\theme_boost\colour_mode'), compat::has_core_colour_mode());
        $this->assertSame(interface_exists('\core\output\react_component_renderable'), compat::has_react_design_system());
        $this->assertSame(method_exists('\core_user\hook\extend_user_menu', 'add_menu_item'), compat::user_menu_takes_items());
    }

    /**
     * Preference name: the core one when the core has a colour mode, else the own one.
     */
    public function test_colour_preference(): void {
        compat::override_for_testing(['corecolourmode' => false]);
        $this->assertSame('theme_ltq_colourmode', compat::colour_preference());
        $this->assertTrue(compat::colour_modes_enabled());
        if (class_exists('\theme_boost\colour_mode')) {
            compat::override_for_testing(['corecolourmode' => true, 'corecolourmodeenabled' => true]);
            $this->assertSame(\theme_boost\colour_mode::PREFERENCE, compat::colour_preference());
        }
    }

    /**
     * Where the core colour mode exists but is switched off, the own layer stays in use; the core takes over only
     * when it is switched on (QA-T0.1.0-004).
     */
    public function test_core_colour_mode_switched_off(): void {
        $this->resetAfterTest();
        if (!class_exists('\theme_boost\colour_mode')) {
            $this->markTestSkipped('No core colour mode in this version.');
        }
        set_config('enablecolourmodes', 0, 'theme_boost');
        $this->assertTrue(compat::has_core_colour_mode());
        $this->assertFalse(compat::uses_core_colour_mode());
        $this->assertTrue(compat::colour_modes_enabled());
        $this->assertSame(compat::OWN_COLOUR_PREFERENCE, compat::colour_preference());
        $this->assertNull(compat::core_current_mode());
        set_config('defaultcolourmode', 'dark', 'theme_ltq');
        $this->assertSame('dark', compat::colour_site_default());
        $check = (new \theme_ltq\check\colourmode())->get_result();
        $this->assertSame(\core\check\result::INFO, $check->get_status());

        set_config('enablecolourmodes', 1, 'theme_boost');
        set_config('defaultcolourmode', 'light', 'theme_boost');
        $this->assertTrue(compat::uses_core_colour_mode());
        $this->assertSame(\theme_boost\colour_mode::PREFERENCE, compat::colour_preference());
        $this->assertSame('light', compat::colour_site_default());
        $this->assertSame(\core\check\result::OK, (new \theme_ltq\check\colourmode())->get_result()->get_status());
    }

    /**
     * The theme does not change the configuration of theme_boost when it is installed (QA-T0.1.0-005).
     */
    public function test_installation_leaves_boost_configuration_alone(): void {
        $this->assertFileDoesNotExist(\core_component::get_component_directory('theme_ltq') . '/db/install.php');
        if (class_exists('\theme_boost\colour_mode')) {
            // Default of the core setting after installation (off).
            $this->assertEmpty(get_config('theme_boost', 'enablecolourmodes'));
        }
    }

    /**
     * The start script of the core is detected through the hook callbacks, including a disabled listener
     * (QA-T0.1.0-016).
     */
    public function test_core_start_script_active(): void {
        global $CFG;
        $this->resetAfterTest();
        compat::override_for_testing(['corecolourmode' => false]);
        $this->assertFalse(compat::core_start_script_active());
        if (!class_exists('\theme_boost\colour_mode')) {
            return;
        }
        compat::override_for_testing(['corecolourmodeenabled' => true]);
        $this->assertTrue(compat::core_start_script_active());
        $CFG->hooks_callback_overrides = [
            \core\hook\output\before_standard_head_html_generation::class => [
                'theme_boost\hook_listener::before_standard_head_html_generation_listener' => ['disabled' => true],
            ],
        ];
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance([
            'theme_boost' => $CFG->dirroot . '/theme/boost/db/hooks.php',
        ]));
        $this->assertFalse(compat::core_start_script_active());
    }

    /**
     * Site default of the own layer: setting, else follow the system.
     */
    public function test_site_default_own_layer(): void {
        $this->resetAfterTest();
        compat::override_for_testing(['corecolourmode' => false]);
        $this->assertSame(colour_mode::AUTO, compat::colour_site_default());
        set_config('defaultcolourmode', 'dark', 'theme_ltq');
        $this->assertSame('dark', compat::colour_site_default());
        set_config('defaultcolourmode', 'purple', 'theme_ltq');
        $this->assertSame(colour_mode::AUTO, compat::colour_site_default());
    }

    /**
     * Cookie: one year, SameSite=Lax, path of the site (AK7).
     */
    public function test_cookie_attributes(): void {
        foreach ([true, false] as $core) {
            if ($core && !class_exists('\theme_boost\colour_mode')) {
                continue;
            }
            compat::override_for_testing(['corecolourmode' => $core]);
            $attributes = compat::colour_cookie_attributes();
            $this->assertStringStartsWith('; ', $attributes);
            $this->assertStringContainsString('Max-Age=' . YEARSECS, $attributes);
            $this->assertStringContainsString('SameSite=Lax', $attributes);
            $this->assertStringContainsString('Path=', $attributes);
        }
    }

    /**
     * A test override of the core colour mode never calls into the class of the core where it does not exist (5.1 and
     * 5.2, CI round 1 of 0.3.0): the core mode is only in use when the class exists, on every branch.
     */
    public function test_core_colour_mode_needs_the_class(): void {
        $this->resetAfterTest();
        compat::override_for_testing(['corecolourmode' => true]);
        $exists = class_exists('\theme_boost\colour_mode');
        $expected = $exists && \theme_boost\colour_mode::is_enabled();
        $this->assertSame($expected, compat::uses_core_colour_mode());
        $preference = $expected ? \theme_boost\colour_mode::PREFERENCE : compat::OWN_COLOUR_PREFERENCE;
        $this->assertSame($preference, compat::colour_preference());
        $this->assertStringContainsString('SameSite=Lax', compat::colour_cookie_attributes());
        compat::override_for_testing(['corecolourmode' => true, 'corecolourmodeenabled' => true]);
        $this->assertSame($exists, compat::uses_core_colour_mode());
    }

    /**
     * User menu links work with both forms of the hook.
     */
    public function test_add_user_menu_link(): void {
        $this->resetAfterTest();
        $hook = new \core_user\hook\extend_user_menu();
        compat::add_user_menu_link($hook, new \moodle_url('/theme/ltq/colourmode.php'), 'Colour mode: Dark');
        $items = compat::user_menu_takes_items() ? $hook->get_menu_items() : $hook->get_navitems();
        $this->assertCount(1, $items);
    }

    /**
     * Resetting the overrides restores the detection.
     */
    public function test_override_reset(): void {
        compat::override_for_testing(['reactdesignsystem' => true]);
        $this->assertTrue(compat::has_react_design_system());
        compat::override_for_testing(null);
        $this->assertSame(interface_exists('\core\output\react_component_renderable'), compat::has_react_design_system());
    }
}
