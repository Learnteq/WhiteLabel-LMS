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
 * Tests of the course header with progress and "Continue learning" (US-E03-001).
 *
 * The parts with block_ltqnext are skipped when the block is not installed; the theme does not depend on it.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(course_header::class)]
final class course_header_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    #[\Override]
    protected function tearDown(): void {
        course_header::override_available(null);
        if (class_exists('\block_ltqnext\local\compat')) {
            \block_ltqnext\local\compat::override_for_testing(null);
        }
        parent::tearDown();
    }

    /**
     * Skip the test when block_ltqnext is not installed.
     */
    private function require_block(): void {
        if (!class_exists('\block_ltqnext\local\store')) {
            $this->markTestSkipped('block_ltqnext is not installed.');
        }
        course_header::override_available(true);
        \block_ltqnext\local\compat::override_for_testing(['feature:block_ltqnext' => true]);
    }

    /**
     * Course page of a course.
     *
     * @param \stdClass $course Course.
     * @return \moodle_page
     */
    private function course_page(\stdClass $course): \moodle_page {
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_url('/course/view.php', ['id' => $course->id]);
        $page->set_pagelayout('course');
        $page->set_pagetype('course-view-' . $course->format);
        return $page;
    }

    /**
     * Progress and the action from the data of the block: start, continue, all done, no tracking.
     */
    public function test_context_from_data(): void {
        $finder = '\block_ltqnext\local\finder';
        $start = class_exists($finder) ? $finder::SOURCE_START : 'start';
        $course = ['tracking' => true, 'completed' => 3, 'total' => 4, 'percent' => 75];
        $item = ['url' => 'https://example.com/mod/page/view.php?id=1', 'name' => 'A & B', 'source' => 'continue'];

        $context = course_header::context_from_data(5, ['items' => [$item], 'courses' => [5 => $course]]);
        $this->assertSame(75, $context['progress']['percent']);
        $this->assertSame(get_string('courseheader:percent', 'theme_ltq', 75), $context['progress']['percenttext']);
        $this->assertSame(
            get_string('courseheader:count', 'theme_ltq', (object) ['completed' => 3, 'total' => 4]),
            $context['progress']['counttext']
        );
        $this->assertSame(get_string('courseheader:continue', 'theme_ltq'), $context['main']['buttontext']);
        $this->assertSame('A & B', $context['main']['name']);

        $item['source'] = $start;
        $context = course_header::context_from_data(5, ['items' => [$item], 'courses' => [5 => $course]]);
        if (class_exists($finder)) {
            $this->assertSame(get_string('courseheader:start', 'theme_ltq'), $context['main']['buttontext']);
        }

        // All done: progress without action.
        $context = course_header::context_from_data(5, ['items' => [], 'courses' => [5 => ['percent' => 100] + $course]]);
        $this->assertNull($context['main']);
        $this->assertSame(100, $context['progress']['percent']);

        // Without activity completion: no progress at all (AK3).
        $context = course_header::context_from_data(5, ['items' => [$item],
            'courses' => [5 => ['tracking' => false, 'completed' => 0, 'total' => 0, 'percent' => 0]]]);
        $this->assertNull($context['progress']);
        $this->assertNotNull($context['main']);

        // Nothing to show.
        $this->assertNull(course_header::context_from_data(5, ['items' => [], 'courses' => []]));
    }

    /**
     * The template leaves out the progress without data and escapes names (AK3, no empty element).
     */
    public function test_template(): void {
        global $PAGE;
        $output = $PAGE->get_renderer('core');
        $html = $output->render_from_template('theme_ltq/course_header', ['progress' => null,
            'main' => ['url' => 'https://example.com/', 'name' => '<b>X</b>', 'buttontext' => 'Start course']]);
        $this->assertStringNotContainsString('ltq-course-header__progress', $html);
        $this->assertStringNotContainsString('data-total', $html);
        $this->assertStringContainsString('&lt;b&gt;X&lt;/b&gt;', $html);
        $this->assertStringContainsString('ltq-primary-action', $html);
    }

    /**
     * Without block_ltqnext the header stays the one of Boost.
     */
    public function test_without_block(): void {
        course_header::override_available(false);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($user);
        $this->assertNull(course_header::export($this->course_page($course)));
    }

    /**
     * Learners see progress and "Start course" on their first visit (AK1, AK2); teachers, admins, guests, other
     * pages and a switched off feature show nothing.
     */
    public function test_export(): void {
        $this->require_block();
        set_config('enablecompletion', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1, 'format' => 'topics']);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'First page',
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Second page',
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Hidden page', 'visible' => 0,
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');

        $this->setUser($student);
        $context = course_header::export($this->course_page($course));
        $this->assertNotNull($context);
        $this->assertSame(0, $context['progress']['percent']);
        $this->assertSame(2, $context['progress']['total']);
        $this->assertSame(get_string('courseheader:start', 'theme_ltq'), $context['main']['buttontext']);
        $this->assertSame('First page', $context['main']['name']);
        $modinfo = get_fast_modinfo($course);
        $counted = [];
        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->name !== 'Hidden page') {
                $counted[] = (int) $cm->id;
            }
        }
        sort($counted);
        $this->assertSame(implode(',', $counted), $context['progress']['cmids'], 'Only counted activities (QA-TH0.2.0-008).');

        // Other pages of the course.
        $page = $this->course_page($course);
        $page->set_pagetype('course-view-section-topics');
        $this->assertNull(course_header::export($page));

        // Switched off.
        \block_ltqnext\local\compat::override_for_testing(['feature:block_ltqnext' => false]);
        $this->assertNull(course_header::export($this->course_page($course)));
        \block_ltqnext\local\compat::override_for_testing(['feature:block_ltqnext' => true]);

        $this->setUser($teacher);
        $this->assertNull(course_header::export($this->course_page($course)));
        $this->setAdminUser();
        $this->assertNull(course_header::export($this->course_page($course)));
        $this->setGuestUser();
        $this->assertNull(course_header::export($this->course_page($course)));
    }

    /**
     * A course without activity completion shows no progress (AK3).
     */
    public function test_export_without_completion(): void {
        $this->require_block();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 0]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Only page']);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $context = course_header::export($this->course_page($course));
        $this->assertTrue($context === null || $context['progress'] === null);
    }
}
