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

namespace theme_ltq\hook;

use theme_ltq\output\core_renderer;
use theme_ltq\slot_fixture;

/**
 * Tests of the slot hook and of its output in the renderer, with and without a plugin that fills the slot.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(slot_content::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(core_renderer::class)]
final class slot_content_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        require_once(__DIR__ . '/../fixtures/slot_fixture.php');
        slot_fixture::$seen = [];
    }

    /**
     * Use only the callbacks of the given fixture file, or none.
     *
     * @param string|null $file Fixture file name in tests/fixtures, null for no callbacks.
     * @return void
     */
    private function use_hooks(?string $file): void {
        $files = $file === null ? [] : ['local_ltqfixture' => __DIR__ . '/../fixtures/' . $file];
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance($files));
    }

    /**
     * Renderer of theme_ltq for a page with the given layout.
     *
     * @param string $layout Page layout.
     * @param string|null $pagetype Page type, by default login-index for the layout login and site-index otherwise.
     * @return core_renderer
     */
    private function renderer(string $layout, ?string $pagetype = null): core_renderer {
        $pagetype = $pagetype ?? ($layout === 'login' ? 'login-index' : 'site-index');
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/' . str_replace('-', '/', $pagetype) . '.php');
        $page->set_pagetype($pagetype);
        $page->set_pagelayout($layout);
        $page->force_theme('ltq');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(core_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Main region of the Boost renderer for comparison.
     *
     * @return string
     */
    private function core_main(): string {
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/index.php');
        $page->set_pagelayout('frontpage');
        $page->force_theme('boost');
        return $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->main_content();
    }

    public function test_without_builder_core_output_stays(): void {
        $this->use_hooks(null);
        $main = $this->renderer('frontpage')->main_content();
        $this->assertStringStartsWith('<div role="main">', $main);
        $this->assertStringNotContainsString('ltq-slot', $main);
        $this->assertSame(strlen($this->core_main()), strlen($main));
        // Contract with the core renderer: the main region starts with this element, the slot is placed inside it.
        $this->assertStringStartsWith('<div role="main">', $this->core_main());
    }

    public function test_with_builder_slot_comes_first_in_main(): void {
        $this->use_hooks('slot_hooks.php');
        $main = $this->renderer('frontpage')->main_content();
        $this->assertStringStartsWith('<div role="main"><div class="ltq-slot ltq-slot-frontpage"', $main);
        $this->assertStringContainsString('data-ltq-slot="frontpage"', $main);
        $this->assertStringContainsString('Fixture content', $main);
        // The core content token follows the slot, so the core front page content is still rendered.
        $this->assertStringContainsString('[MAIN CONTENT GOES HERE', $main);
        $this->assertLessThan(strpos($main, '[MAIN CONTENT'), strpos($main, 'Fixture content'));
        $this->assertSame([slot_content::FRONTPAGE], slot_fixture::$seen);
    }

    public function test_login_slot_surrounds_the_core_output(): void {
        $this->use_hooks('slot_hooks_login.php');
        $main = $this->renderer('login')->main_content();
        $this->assertSame([slot_content::LOGIN], slot_fixture::$seen);
        $this->assertStringStartsWith('<div role="main"><div class="ltq-slot ltq-slot-login" data-ltq-slot="login">', $main);
        $this->assertStringEndsWith('</p></section></div></div>', $main);
        $this->assertStringNotContainsString(slot_content::CORE_MARKER, $main);
        // The login form of the core is rendered unchanged at the place of the marker.
        $token = strpos($main, '[MAIN CONTENT GOES HERE');
        $this->assertNotFalse($token);
        $this->assertLessThan($token, strpos($main, 'Before the form'));
        $this->assertGreaterThan($token, strpos($main, 'After the form'));
        $this->assertSame(1, substr_count($main, '[MAIN CONTENT GOES HERE'));
    }

    public function test_login_slot_without_marker_comes_first(): void {
        $this->use_hooks('slot_hooks_login_plain.php');
        $main = $this->renderer('login')->main_content();
        $this->assertStringStartsWith(
            '<div role="main"><div class="ltq-slot ltq-slot-login" data-ltq-slot="login"><p>Notice</p></div>',
            $main
        );
        $this->assertStringContainsString('[MAIN CONTENT GOES HERE', $main);
        $this->use_hooks(null);
        $main = $this->renderer('login')->main_content();
        $this->assertStringNotContainsString('ltq-slot', $main, 'Without content the core stays.');
    }

    /**
     * Other core pages with the layout login (sign-up, forgotten password, MFA, age check, OAuth 2) keep the core
     * output: the login page of the builder belongs to the login page only (QA-B0.2.0-005).
     */
    public function test_login_slot_only_on_the_login_page(): void {
        $this->use_hooks(null);
        $plain = [];
        foreach (['login-signup', 'login-forgot_password'] as $pagetype) {
            $plain[$pagetype] = $this->renderer('login', $pagetype)->main_content();
        }
        $this->use_hooks('slot_hooks_login.php');
        foreach (
            ['login-signup', 'login-forgot_password', 'admin-tool-mfa-auth', 'login-verify_age_location',
                'login-digital_minor', 'auth-oauth2-login'] as $pagetype
        ) {
            $main = $this->renderer('login', $pagetype)->main_content();
            $this->assertStringNotContainsString('ltq-slot', $main, $pagetype);
            $this->assertStringNotContainsString('Before the form', $main, $pagetype);
            if (isset($plain[$pagetype])) {
                $this->assertSame($plain[$pagetype], $main, $pagetype . ' keeps the core output.');
            }
        }
        $this->assertSame([], slot_fixture::$seen, 'The hook is not dispatched.');
        $this->assertStringContainsString('Before the form', $this->renderer('login')->main_content());
    }

    public function test_other_layouts_do_not_dispatch(): void {
        $this->use_hooks('slot_hooks.php');
        foreach (['standard', 'mydashboard', 'course'] as $layout) {
            $main = $this->renderer($layout)->main_content();
            $this->assertStringNotContainsString('Fixture content', $main, $layout);
        }
        $this->assertSame([], slot_fixture::$seen);
    }

    public function test_failing_callback_keeps_core_output(): void {
        $this->use_hooks('slot_hooks_broken.php');
        $main = $this->renderer('frontpage')->main_content();
        $this->assertDebuggingCalled();
        $this->assertStringNotContainsString('ltq-slot', $main);
    }

    public function test_priority_and_components(): void {
        $this->use_hooks('slot_hooks_priority.php');
        $hook = new slot_content(slot_content::FRONTPAGE, new \moodle_page());
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        $this->assertTrue($hook->has_content());
        $this->assertSame(['local_ltqfirst', 'local_ltqfixture'], $hook->get_components());
        $this->assertStringStartsWith('<p>First</p>', $hook->get_content());
    }

    public function test_empty_fragments_are_ignored(): void {
        $hook = new slot_content(slot_content::LOGIN, new \moodle_page());
        $hook->add_content('   ', 'local_ltqfixture');
        $this->assertFalse($hook->has_content());
        $this->assertSame('', $hook->get_content());
    }

    public function test_unknown_slot(): void {
        $this->expectException(\coding_exception::class);
        new slot_content('sidebar', new \moodle_page());
    }
}
