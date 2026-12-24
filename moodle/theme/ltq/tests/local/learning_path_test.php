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
 * Tests of the learning path on the course page (US-E07-003).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(learning_path::class)]
final class learning_path_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->libdir . '/completionlib.php');
        $this->resetAfterTest();
        if (!class_exists('\local_ltqconsole\api\features')) {
            $this->markTestSkipped('local_ltqconsole is not installed.');
        }
        set_config('enablecompletion', 1);
        set_config('enableavailability', 1);
    }

    /**
     * Course with completion, a learner logged in and the layout switched on.
     *
     * @return array{0: \stdClass, 1: \stdClass} Course and learner.
     */
    private function course_with_learner(): array {
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1, 'numsections' => 2]);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        \local_ltqconsole\api\features::set_state(learning_path::FEATURE, \context_course::instance($course->id), true);
        $this->setUser($user);
        return [$course, $user];
    }

    /**
     * Page activity with manual completion.
     *
     * @param \stdClass $course Course.
     * @param string $name Name.
     * @param array $options Further module options.
     * @return \stdClass
     */
    private function activity(\stdClass $course, string $name, array $options = []): \stdClass {
        return $this->getDataGenerator()->create_module(
            'page',
            ['course' => $course->id, 'name' => $name] + $options + ['section' => 1],
            ['completion' => COMPLETION_TRACKING_MANUAL]
        );
    }

    /**
     * Restriction "activity must be completed", shown to the learner.
     *
     * @param int $cmid Course module id of the required activity.
     * @return string Stored JSON.
     */
    private function requires_completion(int $cmid): string {
        return json_encode(\core_availability\tree::get_root_json(
            [\availability_completion\condition::get_json($cmid, COMPLETION_COMPLETE)]
        ));
    }

    /**
     * Course page of a course.
     *
     * @param \stdClass $course Course.
     * @return \moodle_page
     */
    private function course_page(\stdClass $course): \moodle_page {
        $page = new \moodle_page();
        $page->set_course(get_course($course->id));
        $page->set_url('/course/view.php', ['id' => $course->id]);
        $page->set_pagelayout('course');
        $page->set_pagetype('course-view-' . $course->format);
        return $page;
    }

    /**
     * Name and status of the stations of a course page.
     *
     * @param \stdClass $course Course.
     * @return array<int, string[]>
     */
    private function stations(\stdClass $course): array {
        $context = learning_path::export($this->course_page($course));
        return array_map(fn($s) => [$s['name'], $s['status']], $context['stations'] ?? []);
    }

    /**
     * AK1, AK2: completed, current and locked in course order with "Step n of m"; open after current without a
     * restriction; activities without completion tracking are no stations.
     */
    public function test_status_order_and_steps(): void {
        [$course, $user] = $this->course_with_learner();
        $first = $this->activity($course, 'One');
        $second = $this->activity($course, 'Two');
        $this->activity($course, 'Three', ['availability' => $this->requires_completion($second->cmid)]);
        $this->activity($course, 'Four');
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'section' => 1]);

        $cm = get_fast_modinfo($course)->get_cm($first->cmid);
        (new \completion_info($course))->update_state($cm, COMPLETION_COMPLETE, $user->id);

        $context = learning_path::export($this->course_page($course));
        $this->assertSame(
            [['One', 'done'], ['Two', 'current'], ['Three', 'locked'], ['Four', 'open']],
            $this->stations($course)
        );
        $this->assertSame(
            get_string('learningpath:step', 'theme_ltq', (object) ['step' => 2, 'total' => 4]),
            $context['stations'][1]['steptext']
        );
        $this->assertNotNull($context['stations'][1]['url']);
        $this->assertNull($context['stations'][2]['url']);
    }

    /**
     * A restricted section is one locked station and its activity names are not revealed; hidden activities are
     * left out.
     */
    public function test_locked_section_and_hidden_activity(): void {
        global $DB;
        [$course] = $this->course_with_learner();
        $first = $this->activity($course, 'One');
        $this->activity($course, 'Secret', ['section' => 2]);
        $this->activity($course, 'Hidden', ['visible' => 0]);
        $DB->set_field(
            'course_sections',
            'availability',
            $this->requires_completion($first->cmid),
            ['course' => $course->id, 'section' => 2]
        );
        $DB->set_field('course_sections', 'name', 'Exam', ['course' => $course->id, 'section' => 2]);
        rebuild_course_cache($course->id, true);

        $this->assertSame([['One', 'current'], ['Exam', 'locked']], $this->stations($course));
    }

    /**
     * Activities of a subsection are stations at the position of the subsection.
     */
    public function test_subsection(): void {
        [$course] = $this->course_with_learner();
        $this->activity($course, 'One');
        $module = $this->getDataGenerator()->create_module('subsection', ['course' => $course->id, 'section' => 1]);
        $this->activity($course, 'Three');
        $delegated = get_fast_modinfo($course->id)->get_section_info_by_component('mod_subsection', $module->id);
        $this->activity($course, 'Two', ['section' => $delegated->section]);

        $this->assertSame([['One', 'current'], ['Two', 'open'], ['Three', 'open']], $this->stations($course));
    }

    /**
     * Nothing without the layout (default off), while editing, for teachers and without tracked activities.
     */
    public function test_not_shown(): void {
        global $USER;
        [$course] = $this->course_with_learner();
        $this->assertNull(learning_path::export($this->course_page($course)));
        $this->activity($course, 'One');
        $this->assertNotNull(learning_path::export($this->course_page($course)));

        $context = \context_course::instance($course->id);
        \local_ltqconsole\api\features::set_state(learning_path::FEATURE, $context, null);
        $this->assertNull(learning_path::export($this->course_page($course)));
        \local_ltqconsole\api\features::set_state(learning_path::FEATURE, $context, true);

        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertNull(learning_path::export($this->course_page($course)));

        // A learner who may also edit: only editing mode hides the path.
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'student');
        $this->assertNotNull(learning_path::export($this->course_page($course)));
        $USER->editing = 1;
        $this->assertNull(learning_path::export($this->course_page($course)));
    }

    /**
     * Text and link of the highlighted current station reach 4.5:1 in light and dark mode.
     */
    public function test_contrast_of_current_station(): void {
        \theme_ltq\api\palette::reset();
        foreach (['light', 'dark'] as $mode) {
            foreach (['ltq-color-text-default', 'ltq-color-text-link'] as $text) {
                $ratio = \theme_ltq\local\tokens\color::contrast(
                    \theme_ltq\api\palette::colour($text, $mode),
                    \theme_ltq\api\palette::colour('ltq-color-surface-selected', $mode)
                );
                $this->assertGreaterThanOrEqual(4.5, $ratio, "{$text} ({$mode})");
            }
        }
    }

    /**
     * AK1, AK2: the renderer outputs an ordered list with the status as text and marks the current step.
     */
    public function test_rendered_list(): void {
        [$course] = $this->course_with_learner();
        $this->activity($course, 'A & B');
        $page = $this->course_page($course);
        $page->force_theme('ltq');

        $html = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->ltq_learning_path();

        $this->assertStringContainsString('<ol class="ltq-learning-path__list">', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="step"'));
        $this->assertStringContainsString(get_string('learningpath:current', 'theme_ltq'), $html);
        $this->assertStringContainsString('A &amp; B', $html);
    }
}
