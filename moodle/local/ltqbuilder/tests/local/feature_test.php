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

namespace local_ltqbuilder\local;

use local_ltqbuilder\builder_setup;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the feature flag (ADR-0013), with and without the control console, and of the theme slot.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(feature::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class feature_test extends \advanced_testcase {
    use builder_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks(null);
    }

    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        registry::reset();
        parent::tearDown();
    }

    public function test_without_console_the_own_setting_decides(): void {
        compat::override_for_testing(['console' => false]);
        $this->assertFalse(feature::uses_console());
        $this->assertFalse(feature::enabled(), 'Off by default.');
        feature::set_enabled(true);
        $this->assertSame('1', get_config('local_ltqbuilder', 'enabled'));
        $this->assertTrue(feature::enabled());
        feature::set_enabled(false);
        $this->assertFalse(feature::enabled());
        $this->expectException(\moodle_exception::class);
        feature::require_enabled(\context_system::instance());
    }

    public function test_with_console_the_flag_decides(): void {
        if (!class_exists('\local_ltqconsole\api\features')) {
            $this->markTestSkipped('local_ltqconsole is not installed.');
        }
        $this->assertTrue(feature::uses_console());
        $declaration = \local_ltqconsole\api\features::get_declaration('local_ltqbuilder');
        $this->assertFalse($declaration->default, 'Off by default.');
        $this->assertSame([CONTEXT_SYSTEM], $declaration->levels);
        $this->assertFalse(feature::enabled());
        set_config('enabled', 1, 'local_ltqbuilder');
        $this->assertFalse(feature::enabled(), 'The own setting is ignored when the console is installed.');
        feature::set_enabled(true);
        $this->reset_registers();
        $this->assertTrue(\local_ltqconsole\api\features::enabled('local_ltqbuilder'));
        $this->assertTrue(feature::enabled());
        $this->create_frontpage();
        $this->assertSame(1, $declaration->count_data(\context_system::instance()));
    }

    public function test_theme_slot_with_builder(): void {
        if (!class_exists('\theme_ltq\hook\slot_content')) {
            $this->markTestSkipped('theme_ltq is not installed.');
        }
        $this->enable_builder();
        $hook = new \theme_ltq\hook\slot_content('frontpage', new \moodle_page());
        hook_callbacks::slot_content($hook);
        $this->assertFalse($hook->has_content(), 'Without a published page the core front page stays.');

        $page = $this->create_frontpage();
        page_manager::publish($page, (int) get_admin()->id);
        $hook = new \theme_ltq\hook\slot_content('frontpage', new \moodle_page());
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        $this->assertTrue($hook->has_content());
        $this->assertSame(['local_ltqbuilder'], $hook->get_components());
        $this->assertStringContainsString('Learn with us', $hook->get_content());

        $login = new \theme_ltq\hook\slot_content('login', new \moodle_page());
        hook_callbacks::slot_content($login);
        $this->assertFalse($login->has_content(), 'The login slot is prepared but not served yet.');

        feature::set_enabled(false);
        $this->reset_registers();
        $hook = new \theme_ltq\hook\slot_content('frontpage', new \moodle_page());
        hook_callbacks::slot_content($hook);
        $this->assertFalse($hook->has_content(), 'Switched off: the core front page stays.');
    }

    public function test_theme_renderer_shows_the_published_front_page(): void {
        if (!class_exists('\theme_ltq\output\core_renderer')) {
            $this->markTestSkipped('theme_ltq is not installed.');
        }
        $this->enable_builder();
        page_manager::publish($this->create_frontpage(), (int) get_admin()->id);
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/index.php');
        $page->set_pagelayout('frontpage');
        $page->force_theme('ltq');
        $main = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->main_content();
        $this->assertStringStartsWith('<div role="main"><div class="ltq-slot ltq-slot-frontpage"', $main);
        $this->assertStringContainsString('data-ltq-page=', $main);
    }

    public function test_theme_palette_detection(): void {
        global $CFG;
        compat::override_for_testing(['themepalette' => false]);
        $this->assertFalse(compat::theme_palette_applies());
        $this->assertNull(compat::theme_colour('ltq-color-text-default', 'light'));
        $this->assertSame('#1a1e26', tokens::colour('text', 'light'), 'Fallback values without theme_ltq.');
        compat::override_for_testing(['themepalette' => true, 'themeinuse' => false]);
        $this->assertFalse(compat::theme_palette_applies(), 'Installed but not used by the site.');
        if (class_exists('\theme_ltq\api\palette')) {
            compat::override_for_testing(null);
            $CFG->theme = 'ltq';
            $this->assertTrue(compat::theme_palette_applies());
            $this->assertSame(\theme_ltq\api\palette::colour('ltq-color-text-default', 'dark'), tokens::colour('text', 'dark'));
        }
    }

    public function test_compat_override_only_in_tests(): void {
        compat::override_for_testing(['console' => true]);
        $this->assertTrue(compat::has_console());
        compat::override_for_testing(null);
        $this->assertSame(class_exists('\local_ltqconsole\api\features'), compat::has_console());
    }
}
