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
        \theme_ltq\local\course_header::override_available(null);
        if (class_exists('\block_ltqnext\local\compat')) {
            \block_ltqnext\local\compat::override_for_testing(null);
        }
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

    /**
     * Renderer of the theme for an activity page.
     *
     * @param \core_course\cm_info $cm Activity.
     * @return core_renderer
     */
    private function activity_renderer(\core_course\cm_info $cm): core_renderer {
        global $CFG;
        // The template finder resolves overrides of the theme of the site.
        $CFG->theme = 'ltq';
        $page = new \moodle_page();
        $page->set_cm($cm);
        $page->set_url($cm->url);
        $page->set_pagelayout('incourse');
        $page->force_theme('ltq');
        return $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
    }

    /**
     * Activity navigation with visible labels: previous and next activity, none at the end (US-E03-009 AK1).
     */
    public function test_activity_navigation(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'topics']);
        $first = $generator->create_module('page', ['course' => $course->id, 'name' => 'First & one']);
        $second = $generator->create_module('page', ['course' => $course->id, 'name' => 'Second']);
        $third = $generator->create_module('page', ['course' => $course->id, 'name' => 'Third']);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $modinfo = get_fast_modinfo($course);

        $cm = $modinfo->get_cm($second->cmid);
        $data = $this->activity_renderer($cm)->ltq_activity_navigation_data($cm);
        $this->assertSame('First & one', $data['ltq']['prev']['name']);
        $this->assertStringContainsString('id=' . $first->cmid, $data['ltq']['prev']['url']);
        $this->assertSame('Third', $data['ltq']['next']['name']);
        $this->assertNull($data['ltq']['locked']);

        $renderer = $this->activity_renderer($modinfo->get_cm($second->cmid));
        $html = $renderer->activity_navigation();
        $this->assertStringContainsString(get_string('activitynav:previous', 'theme_ltq'), $html);
        $this->assertStringContainsString(get_string('activitynav:next', 'theme_ltq'), $html);
        $this->assertStringContainsString('First &amp; one', $html);
        $this->assertStringContainsString('id="next-activity-link"', $html);
        $this->assertStringContainsString('ltq-activity-nav', $html);

        // Last activity: no next link and no empty placeholder.
        $html = $this->activity_renderer($modinfo->get_cm($third->cmid))->activity_navigation();
        $this->assertStringNotContainsString('next-activity-link', $html);
        $this->assertStringNotContainsString('ltq-activity-nav__item--next', $html);
        $this->assertStringContainsString('prev-activity-link', $html);
    }

    /**
     * A locked next activity is named with its reason, the link goes to the next available one (US-E03-009 AK2).
     */
    public function test_activity_navigation_locked(): void {
        global $CFG;
        $CFG->enableavailability = true;
        set_config('enablecompletion', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'topics', 'enablecompletion' => 1]);
        $first = $generator->create_module('page', ['course' => $course->id, 'name' => 'First',
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $availability = json_encode(['op' => '&', 'showc' => [true],
            'c' => [['type' => 'completion', 'cm' => (int) $first->cmid, 'e' => COMPLETION_COMPLETE]]]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Locked one', 'availability' => $availability]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Open one']);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $cm = get_fast_modinfo($course)->get_cm($first->cmid);

        $data = $this->activity_renderer($cm)->ltq_activity_navigation_data($cm);
        $this->assertNull($data['ltq']['prev']);
        $this->assertSame('Open one', $data['ltq']['next']['name']);
        $this->assertSame('Locked one', $data['ltq']['locked']['name']);
        $this->assertStringContainsString('First', $data['ltq']['locked']['reason']);
        $html = $this->activity_renderer($cm)->activity_navigation();
        $this->assertStringContainsString('data-region="ltq-locked-next"', $html);
        $this->assertStringContainsString(get_string('activitynav:locked', 'theme_ltq'), $html);
    }

    /**
     * Without other activities, outside activities and in stealth mode there is no navigation.
     */
    public function test_activity_navigation_empty(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'topics']);
        $only = $generator->create_module('page', ['course' => $course->id, 'name' => 'Only']);
        $this->setAdminUser();
        $cm = get_fast_modinfo($course)->get_cm($only->cmid);
        $this->assertNull($this->activity_renderer($cm)->ltq_activity_navigation_data($cm));
        $this->assertSame('', $this->activity_renderer($cm)->activity_navigation());
        $this->assertSame('', $this->renderer()->activity_navigation());
    }

    /**
     * Generated course images take the primary colour of the theme (US-E02-003 AK3); the title of the card keeps
     * 4.5:1 against the card in light and dark mode.
     */
    public function test_generated_colour(): void {
        $primary = \theme_ltq\api\palette::colour('ltq-color-action-primary-bg', 'light');
        $this->assertNotNull($primary);
        $this->assertSame($primary, $this->renderer()->get_generated_color_for_id(7));
        $this->assertSame($primary, $this->renderer()->get_generated_color_for_id(8));
        foreach (['light', 'dark'] as $mode) {
            $text = \theme_ltq\api\palette::colour('ltq-color-text-heading', $mode);
            $surface = \theme_ltq\api\palette::colour('ltq-color-surface-raised', $mode);
            $this->assertGreaterThanOrEqual(4.5, \theme_ltq\local\tokens\color::contrast($text, $surface), $mode);
        }
    }

    /**
     * Without block_ltqnext the course header of the core stays unchanged.
     */
    public function test_course_header_without_block(): void {
        \theme_ltq\local\course_header::override_available(false);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_url('/course/view.php', ['id' => $course->id]);
        $page->set_pagelayout('course');
        $page->set_pagetype('course-view-' . $course->format);
        $page->force_theme('ltq');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertSame('', $renderer->ltq_course_header());
    }

    /**
     * Course page of a course.
     *
     * @param \stdClass $course Course.
     * @param string $theme Theme of the page.
     * @return \moodle_page
     */
    private function course_page(\stdClass $course, string $theme): \moodle_page {
        global $CFG;
        $CFG->theme = $theme;
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_url('/course/view.php', ['id' => $course->id]);
        $page->set_pagelayout('course');
        $page->set_pagetype('course-view-' . $course->format);
        $page->force_theme($theme);
        return $page;
    }

    /**
     * Course header of Boost for the course page, for comparison.
     *
     * @param \stdClass $course Course.
     * @return string HTML.
     */
    private function boost_course_header(\stdClass $course): string {
        $html = $this->course_page($course, 'boost')->get_renderer('core', null, RENDERER_TARGET_GENERAL)->course_header();
        $this->course_page($course, 'ltq');
        return $html;
    }

    /**
     * With block_ltqnext the renderer adds progress and "Start course" to the course header of the core for learners
     * and loads the module of the course header; for teachers the course header of the core stays unchanged
     * (US-E03-001, QA-TH0.2.0-007).
     */
    public function test_course_header_with_block(): void {
        if (!class_exists('\block_ltqnext\local\store')) {
            $this->markTestSkipped('block_ltqnext is not installed.');
        }
        \theme_ltq\local\course_header::override_available(true);
        \block_ltqnext\local\compat::override_for_testing(['feature:block_ltqnext' => true]);
        set_config('enablecompletion', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1, 'format' => 'topics']);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'First page',
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');

        $this->setUser($student);
        $boost = $this->boost_course_header($course);
        $page = $this->course_page($course, 'ltq');
        $html = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->course_header();
        $this->assertStringContainsString('data-region="ltq-course-header"', $html);
        $this->assertStringContainsString(get_string('courseheader:start', 'theme_ltq'), $html);
        $this->assertStringContainsString('First page', $html);
        $this->assertStringContainsString('ltq-primary-action', $html);
        $this->assertTrue(str_starts_with($html, $boost), 'The course header of the core comes first.');
        $this->assertStringContainsString("require(['theme_ltq/course_header']", $page->requires->get_end_code());

        // Switched off: the course header of Boost.
        \block_ltqnext\local\compat::override_for_testing(['feature:block_ltqnext' => false]);
        $page = $this->course_page($course, 'ltq');
        $this->assertSame($boost, $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->course_header());
        \block_ltqnext\local\compat::override_for_testing(['feature:block_ltqnext' => true]);

        // Teachers: the course header of Boost, no module.
        $this->setUser($teacher);
        $boost = $this->boost_course_header($course);
        $page = $this->course_page($course, 'ltq');
        $this->assertSame($boost, $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->course_header());
        $this->assertStringNotContainsString('theme_ltq/course_header', $page->requires->get_end_code());
    }

    /**
     * Sticky footer of the linear navigation of the core (from 5.3): with the activity navigation of the theme on the
     * page, "Previous" and "Next" of the core are left out and "Back to course" stays; without it the footer of the
     * core is unchanged (QA-TH0.2.0-003).
     */
    public function test_linear_navigation_footer(): void {
        $class = '\core_courseformat\output\local\linearnavigation\footer_content';
        if (!class_exists($class)) {
            $this->markTestSkipped('The linear navigation of the core exists from 5.3.');
        }
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'topics']);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'First']);
        $second = $generator->create_module('page', ['course' => $course->id, 'name' => 'Second']);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Third']);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $cm = get_fast_modinfo($course)->get_cm($second->cmid);

        // Without the navigation of the theme: the footer of the core with "Previous" and "Next".
        $renderer = $this->activity_renderer($cm);
        $this->assertFalse($renderer->ltq_has_activity_navigation());
        $core = $renderer->render(new $class($cm));
        $this->assertStringContainsString('/previous', $core);
        $this->assertStringContainsString('/next', $core);
        $this->assertStringNotContainsString('ltq-linear-footer', $core);

        // With the navigation of the theme: one navigation, named links only in the theme navigation.
        $renderer = $this->activity_renderer($cm);
        $navigation = $renderer->activity_navigation();
        $this->assertTrue($renderer->ltq_has_activity_navigation());
        $footer = $renderer->render(new $class($cm));
        $this->assertStringContainsString('ltq-linear-footer', $footer);
        $this->assertStringNotContainsString('/previous', $footer);
        $this->assertStringNotContainsString('/next', $footer);
        $this->assertStringContainsString(get_string('backtocourse'), $footer);
        $this->assertStringContainsString('course/view.php?id=' . $course->id, $footer);
        $this->assertSame(1, substr_count($navigation . $footer, 'id="next-activity-link"'));
    }

    /**
     * The modules for skip links, navigation and tables are loaded once on every page.
     */
    public function test_a11y_modules(): void {
        $page = new \moodle_page();
        $page->set_url('/my/');
        $page->set_context(\context_system::instance());
        $page->set_course(get_site());
        $page->set_pagelayout('standard');
        $page->force_theme('ltq');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $page->blocks->load_blocks();
        $page->blocks->create_all_block_instances();
        $renderer->standard_head_html();
        $renderer->standard_head_html();
        $code = $page->requires->get_end_code();
        $this->assertSame(1, substr_count($code, "require(['theme_ltq/navigation']"));
        $this->assertSame(1, substr_count($code, "require(['theme_ltq/table_region']"));
    }

    /**
     * On the main page of an assignment the status of the learner comes first in the main region; on other pages the
     * main region of the core stays unchanged (packages 2a and 2b).
     */
    public function test_main_content_assign(): void {
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $instance = $this->getDataGenerator()->create_module('assign', [
            'course' => $course->id,
            'assignsubmission_onlinetext_enabled' => 1,
        ]);
        $cm = get_coursemodule_from_instance('assign', $instance->id);
        $this->setUser($student);
        $page = new \moodle_page();
        $page->set_cm($cm, $course);
        $page->set_pagetype('mod-assign-view');
        $page->set_url('/mod/assign/view.php', ['id' => $cm->id]);
        $page->force_theme('ltq');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $main = $renderer->main_content();
        $this->assertMatchesRegularExpression('~^<div role="main">\s*<section class="ltq-assign-status~', $main);
        $this->assertStringContainsString('data-state="none"', $main);

        $this->assertStringNotContainsString('ltq-assign', $this->renderer()->main_content());

        // An \Error of an area does not break the page: the output of the core stays (QA-TH0.3.0-008).
        $failing = new class ($page, RENDERER_TARGET_GENERAL) extends core_renderer {
            /**
             * Areas that fail with an error.
             *
             * @return array
             */
            public function ltq_assign_exporters(): array {
                return ['theme_ltq/assign_submission_status' => function (): array {
                    throw new \Error('Failure of the API');
                }];
            }
        };
        $core = $failing->main_content();
        $this->assertDebuggingCalled();
        $this->assertStringNotContainsString('ltq-assign', $core);
        $this->assertStringStartsWith('<div role="main">', $core);
    }

    /**
     * The course editor module runs only on the course page in edit mode (package 2c).
     */
    public function test_course_editor_module(): void {
        global $USER;
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_pagetype('course-view-topics');
        $page->set_url('/course/view.php', ['id' => $course->id]);
        $page->force_theme('ltq');
        $USER->editing = 1;
        $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->standard_head_html();
        $this->assertStringContainsString('theme_ltq/course_editor', $page->requires->get_end_code());
        $this->assertStringContainsString('theme_ltq/appearance', $page->requires->get_end_code());
    }
}
