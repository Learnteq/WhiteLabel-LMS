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

namespace local_ltqcontent\local;

use local_ltqcontent\api\metadata;
use local_ltqcontent\tests\content_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/content_testcase.php');

/**
 * Tests of the display of metadata and origin on course and activity pages.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(display::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class display_test extends content_testcase {
    /**
     * Page of an activity.
     *
     * @param \stdClass $course Course.
     * @param int $cmid Course module id.
     * @return \moodle_page
     */
    private function module_page(\stdClass $course, int $cmid): \moodle_page {
        $page = new \moodle_page();
        $cm = get_coursemodule_from_id('page', $cmid);
        $page->set_cm($cm, $course);
        $page->set_context(\context_module::instance($cmid));
        $page->set_pagetype('mod-page-view');
        $page->set_url('/mod/page/view.php', ['id' => $cmid]);
        return $page;
    }

    /**
     * Core renderer of a new page.
     *
     * @return \renderer_base
     */
    private function renderer(): \renderer_base {
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/');
        return $page->get_renderer('core');
    }

    /**
     * The origin of machine-created content is shown as text with a label for screen readers.
     */
    public function test_module_page_shows_origin(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        metadata::set(\context_module::instance($page->cmid), ['objective' => "First\nSecond", 'durationmin' => 15,
            'provenance' => 'machine', 'provenancemethod' => 'Method <b>X</b>', 'reviewerrole' => 'editingteacher',
            'timereviewed' => make_timestamp(2026, 11, 30, 12)]);
        $html = display::render($this->renderer(), $this->module_page($course, (int) $page->cmid));
        $this->assertStringContainsString('About this activity', $html);
        $this->assertStringContainsString('<span class="visually-hidden">Origin of the content: </span>', $html);
        $this->assertStringContainsString('Machine-created (Method X), reviewed by', $html);
        $this->assertStringContainsString('30 November 2026', $html);
        $this->assertStringContainsString('15 minutes', $html);
        $this->assertStringContainsString(
            '<ul class="local-ltqcontent-metadata-lines"><li>First</li><li>Second</li></ul>',
            $html
        );
        $this->assertStringContainsString('<dt>Learning time</dt>', $html);
        $this->assertStringNotContainsString('Learning time in minutes', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    /**
     * A single value is shown without a list, one minute in the singular.
     */
    public function test_single_line_and_one_minute(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        metadata::set(\context_module::instance($page->cmid), ['objective' => 'Only one', 'durationmin' => 1]);
        $html = display::render($this->renderer(), $this->module_page($course, (int) $page->cmid));
        $this->assertStringContainsString('<dd>Only one</dd>', $html);
        $this->assertStringContainsString('<dd>1 minute</dd>', $html);
        $this->assertStringNotContainsString('<ul', $html);
    }

    /**
     * Nothing is shown without values, for the origin "manual" alone, with the setting off or the feature off.
     */
    public function test_nothing_to_show(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        $this->assertSame('', display::render($this->renderer(), $this->module_page($course, (int) $page->cmid)));
        metadata::set_provenance($context, 'manual');
        $this->assertSame('', display::render($this->renderer(), $this->module_page($course, (int) $page->cmid)));
        metadata::set($context, ['level' => 'advanced']);
        $this->assertNotSame('', display::render($this->renderer(), $this->module_page($course, (int) $page->cmid)));
        $this->assertStringNotContainsString(
            'Created by people',
            display::render($this->renderer(), $this->module_page($course, (int) $page->cmid))
        );

        set_config('display', 0, 'local_ltqcontent');
        $this->assertSame('', display::render($this->renderer(), $this->module_page($course, (int) $page->cmid)));
        set_config('display', 1, 'local_ltqcontent');
        compat::override_for_testing(['feature:' . form_section::FEATURE => false]);
        $this->assertSame('', display::render($this->renderer(), $this->module_page($course, (int) $page->cmid)));
    }

    /**
     * Only the view pages of courses and activities show the box.
     */
    public function test_page_item_context(): void {
        $course = $this->getDataGenerator()->create_course();
        $page = new \moodle_page();
        $page->set_context(\context_course::instance($course->id));
        $page->set_pagetype('course-view-topics');
        $this->assertEquals(\context_course::instance($course->id), display::page_item_context($page));
        $page = new \moodle_page();
        $page->set_context(\context_course::instance($course->id));
        $page->set_pagetype('course-edit');
        $this->assertNull(display::page_item_context($page));
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_pagetype('site-index');
        $this->assertNull(display::page_item_context($page));
    }

    /**
     * The course page shows the course metadata with licence and language names.
     */
    public function test_course_export(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $record = metadata::set($context, ['lang' => 'de', 'license' => 'cc-4.0', 'level' => 'introductory',
            'provenance' => 'template']);
        $export = display::export($record, $context);
        $this->assertSame('About this course', $export['heading']);
        $this->assertFalse($export['hasprovenance']);
        $labels = array_column($export['items'], 'label');
        $this->assertSame([get_string('level', 'local_ltqcontent'), get_string('lang', 'local_ltqcontent'),
            get_string('license', 'local_ltqcontent')], $labels);
        $this->assertNull(display::export(null, $context));
    }
}
