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

namespace local_ltqa11y\local;

use local_ltqa11y\tests\a11y_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/a11y_testcase.php');

/**
 * Tests of the footer links (US-E18-005 AK3, US-E18-006 AK1) and the feature declaration.
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class hook_callbacks_test extends a11y_testcase {
    /**
     * Footer HTML of the current page through the hook of the core.
     *
     * @return string
     */
    private function footer(): string {
        global $PAGE;
        $hook = new \core\hook\output\before_footer_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::add_footer_links($hook);
        return $hook->get_output();
    }

    /**
     * Prepare a page of a course.
     *
     * @param string $layout Page layout.
     * @return void
     */
    private function set_page(string $layout = 'standard'): void {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url(new \moodle_url('/course/view.php', ['id' => 5, 'sesskey' => 'secret']));
        $PAGE->set_pagetype('course-view-topics');
        $PAGE->set_pagelayout($layout);
    }

    /**
     * The link to the statement needs a published statement and the feature; the report link carries the cleaned
     * address and the page type of the page.
     */
    public function test_footer_links(): void {
        $this->set_page();
        $html = $this->footer();
        $this->assertStringContainsString('/local/ltqa11y/report.php?page=', $html);
        $this->assertStringContainsString(rawurlencode('/course/view.php?id=5'), $html);
        $this->assertStringNotContainsString('secret', $html);
        $this->assertStringContainsString('pagetype=course-view-topics', $html);
        $this->assertStringNotContainsString('/local/ltqa11y/statement.php', $html);

        $this->publish_statement();
        $html = $this->footer();
        $this->assertStringContainsString('/local/ltqa11y/statement.php', $html);
        $this->assertStringContainsString('aria-label="' . get_string('footerlabel', 'local_ltqa11y') . '"', $html);

        compat::override_for_testing(['feature' => false]);
        $this->assertSame('', $this->footer());
    }

    /**
     * Pages without footer (pop-ups, embedded and print pages) get no links.
     */
    public function test_skipped_layouts(): void {
        foreach (['popup', 'embedded', 'print', 'redirect'] as $layout) {
            $this->set_page($layout);
            $this->assertSame('', $this->footer(), $layout);
        }
        $this->set_page('incourse');
        $this->assertNotSame('', $this->footer());
    }

    /**
     * The hook of the core calls the callback of the plugin.
     */
    public function test_registered_callback(): void {
        $manager = \core\di::get(\core\hook\manager::class);
        $callbacks = $manager->get_callbacks_for_hook(\core\hook\output\before_footer_html_generation::class);
        $this->assertContains('local_ltqa11y', array_column($callbacks, 'component'));
        // The links appear once: not in the footer area of the theme, which Boost and theme_ltq show only after a
        // further activation (QA-Y0.1.0-006).
        $callbacks = $manager->get_callbacks_for_hook(\core\hook\output\before_standard_footer_html_generation::class);
        $this->assertNotContains('local_ltqa11y', array_column($callbacks, 'component'));
    }

    /**
     * The feature is declared at the instance level, on by default, and counts open reports.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(compat::FEATURE));
        $this->assertTrue($features::enabled(compat::FEATURE));
        $this->assertSame([CONTEXT_SYSTEM], $features::get_declaration(compat::FEATURE)->levels);
        $this->assertTrue(compat::feature_enabled());
        report::create($this->report_data(), 0);
        $resolved = report::create($this->report_data(), 0);
        report::update((int) $resolved->id, report::STATUS_RESOLVED, '', false, 2);
        $this->assertSame(1, $features::count_data(compat::FEATURE, \context_system::instance()));
        $this->assertSame(0, hook_callbacks::count_reports(\context_coursecat::instance(1)));

        $features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertFalse(compat::feature_enabled());
    }
}
