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
use theme_ltq\region_fixture;

/**
 * Tests of the region hook and of its output on the course page (US-E28-001 AK1 to AK3).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(region_extend::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(core_renderer::class)]
final class region_extend_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        require_once(__DIR__ . '/../fixtures/region_fixture.php');
        region_fixture::$seen = [];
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
     * Main region of a page of a course, rendered by the renderer of the theme.
     *
     * @param string $pagetype Page type.
     * @return array The output of the theme and the output of the core.
     */
    private function main(string $pagetype = 'course-view-topics'): array {
        $course = $this->getDataGenerator()->create_course();
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_url('/course/view.php', ['id' => $course->id]);
        $page->set_pagelayout('course');
        $page->set_pagetype($pagetype);
        $page->force_theme('ltq');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(core_renderer::class, $renderer);

        $boost = new \moodle_page();
        $boost->set_context(\context_system::instance());
        $boost->set_url('/index.php');
        $boost->force_theme('boost');
        return [$renderer->main_content(), $boost->get_renderer('core', null, RENDERER_TARGET_GENERAL)->main_content()];
    }

    /**
     * The output stands inside the main region after the content of the core, higher priority first (AK1).
     */
    public function test_output_after_the_sections(): void {
        $this->use_hooks('region_hooks.php');
        [$main, $core] = $this->main();
        $prefix = substr($core, 0, -strlen('</div>')) . '<div data-ltq-region="course_after_sections">';
        $this->assertStringStartsWith($prefix, $main);
        $this->assertStringEndsWith('</div></div>', $main);
        $this->assertLessThan(strpos($main, 'Fixture low'), strpos($main, 'Fixture high'));
        $this->assertSame([region_extend::COURSE_AFTER_SECTIONS], region_fixture::$seen);
    }

    /**
     * Without a callback the output of the core stays byte identical (AK2).
     */
    public function test_without_callback_nothing_changes(): void {
        $this->use_hooks(null);
        [$main, $core] = $this->main();
        $this->assertSame($core, $main);
    }

    /**
     * Failing and empty contributions leave no element, the failure is reported (AK2, AK3).
     */
    public function test_failing_factory_adds_nothing(): void {
        $this->use_hooks('region_hooks_broken.php');
        [$main, $core] = $this->main();
        $this->assertSame($core, $main);
        $this->assertdebuggingcalledcount(1);
    }

    /**
     * A failing factory does not affect the contributions of others (AK3).
     */
    public function test_failing_factory_keeps_others(): void {
        $this->use_hooks('region_hooks_mixed.php');
        [$main] = $this->main();
        $this->assertStringContainsString('Fixture high', $main);
        $this->assertStringContainsString('Fixture low', $main);
        $this->assertdebuggingcalledcount(1);
    }

    /**
     * A failing callback still delivers the page (AK3).
     */
    public function test_failing_callback(): void {
        $this->use_hooks('region_hooks_fail.php');
        [$main, $core] = $this->main();
        $this->assertSame($core, $main);
        $this->assertdebuggingcalledcount(1);
    }

    /**
     * The page of a single section has no list of sections and no region.
     */
    public function test_not_on_the_section_page(): void {
        $this->use_hooks('region_hooks.php');
        [$main, $core] = $this->main('course-view-section-topics');
        $this->assertSame($core, $main);
        $this->assertSame([], region_fixture::$seen);
    }

    /**
     * Unknown regions are rejected.
     */
    public function test_unknown_region(): void {
        $this->expectException(\coding_exception::class);
        new region_extend('nowhere', \context_system::instance(), 'site-index');
    }
}
