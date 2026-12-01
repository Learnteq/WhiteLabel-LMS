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

namespace theme_ltq\output;

use theme_ltq\local\compat;

/**
 * Tests of the renderer of theme_ltq.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(core_renderer::class)]
final class core_renderer_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        if (class_exists('\theme_boost\colour_mode')) {
            set_config('enablecolourmodes', 1, 'theme_boost');
        }
    }

    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Renderer of the theme for a fresh page.
     *
     * @return core_renderer
     */
    private function renderer(): core_renderer {
        $page = new \moodle_page();
        $page->set_url('/my/');
        $page->set_context(\context_system::instance());
        $page->force_theme('ltq');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(core_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * The toggle is a button with a fixed name and aria-pressed for the state (AK4), also without login (AK7).
     */
    public function test_toggle(): void {
        $this->setUser(null);
        $html = $this->renderer()->ltq_colourmode_toggle();
        $this->assertStringContainsString('<button type="button"', $html);
        $this->assertStringContainsString('data-ltq-colourmode-toggle', $html);
        $this->assertStringContainsString('aria-pressed="false"', $html);
        $this->assertStringContainsString(get_string('darkmode', 'theme_ltq'), $html);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        set_user_preference(compat::colour_preference(), 'dark');
        $this->assertStringContainsString('aria-pressed="true"', $this->renderer()->ltq_colourmode_toggle());
    }

    /**
     * The admin can hide the header toggle (AK8).
     */
    public function test_toggle_hidden(): void {
        set_config('headertoggle', 0, 'theme_ltq');
        $this->assertSame('', $this->renderer()->ltq_colourmode_toggle());
    }

    /**
     * Logo and alternative text.
     */
    public function test_logo(): void {
        global $SITE;
        $renderer = $this->renderer();
        $this->assertSame(format_string($SITE->shortname), $renderer->ltq_logo_alt());
        set_config('logoalt', 'Example academy', 'theme_ltq');
        set_config('logo', '/logo.svg', 'theme_ltq');
        $this->assertSame('Example academy', $renderer->ltq_logo_alt());
        $url = $renderer->get_compact_logo_url();
        $this->assertInstanceOf(\moodle_url::class, $url);
        $this->assertStringContainsString('/theme_ltq/logo/', $url->out(false));
        $this->assertTrue($renderer->should_display_navbar_logo());
    }

    /**
     * The navigation partial follows the feature detection.
     */
    public function test_react_navigation_flag(): void {
        compat::override_for_testing(['reactdesignsystem' => false]);
        $this->assertFalse($this->renderer()->ltq_uses_react_navigation());
        compat::override_for_testing(['reactdesignsystem' => true]);
        $this->assertTrue($this->renderer()->ltq_uses_react_navigation());
    }

    /**
     * The colour mode module is initialised on every page, also with the header toggle hidden, so the preference
     * keeps being mirrored to the browser (QA-T0.1.0-009).
     */
    public function test_colourmode_module_without_header_toggle(): void {
        set_config('headertoggle', 0, 'theme_ltq');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $page = new \moodle_page();
        $page->set_url('/my/');
        $page->set_context(\context_system::instance());
        $page->set_course(get_site());
        $page->set_pagelayout('standard');
        $page->force_theme('ltq');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertSame('', $renderer->ltq_colourmode_toggle());
        $this->assertStringNotContainsString('theme_ltq/colourmode', $page->requires->get_end_code());
        $page->blocks->load_blocks();
        $page->blocks->create_all_block_instances();
        $renderer->standard_head_html();
        $code = $page->requires->get_end_code();
        $this->assertStringContainsString('theme_ltq/colourmode', $code);
        $this->assertStringContainsString(compat::colour_preference(), $code);
    }

    /**
     * The alternative text of the logo goes through format_string, so multilang content works (QA-T0.1.0-013).
     */
    public function test_logo_alt_multilang(): void {
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);
        \filter_manager::reset_caches();
        set_config(
            'logoalt',
            '<span lang="en" class="multilang">Academy</span><span lang="de" class="multilang">Akademie</span>',
            'theme_ltq'
        );
        $this->assertSame('Academy', $this->renderer()->ltq_logo_alt());
        set_config('logoalt', 'Fish & Chips', 'theme_ltq');
        $this->assertSame('Fish & Chips', $this->renderer()->ltq_logo_alt());
    }
}
