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
 * Tests of the initial state of the sections on the course page (US-E03-002).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(course_sections::class)]
final class course_sections_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enablecompletion', 1);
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
     * Ids of the sections of a course by number.
     *
     * @param \stdClass $course Course.
     * @return int[]
     */
    private function section_ids(\stdClass $course): array {
        $ids = [];
        foreach (get_fast_modinfo($course)->get_section_info_all() as $section) {
            $ids[(int) $section->section] = (int) $section->id;
        }
        return $ids;
    }

    /**
     * Collapsed sections stored for the current person.
     *
     * @param \stdClass $course Course.
     * @return int[]|null
     */
    private function collapsed(\stdClass $course): ?array {
        $value = get_user_preferences('coursesectionspreferences_' . $course->id, null);
        if ($value === null) {
            return null;
        }
        $collapsed = json_decode($value, true)[course_sections::PREFERENCE] ?? [];
        sort($collapsed);
        return $collapsed;
    }

    /**
     * First visit of a learner: only the first section with an open activity stays expanded (AK1); the stored state
     * is the preference of the core and is never overwritten (AK2).
     */
    public function test_first_visit(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'topics', 'numsections' => 10, 'enablecompletion' => 1]);
        $done = $generator->create_module('page', ['course' => $course->id, 'section' => 1,
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $generator->create_module('page', ['course' => $course->id, 'section' => 2,
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $completion = new \completion_info($course);
        $completion->update_state(get_fast_modinfo($course)->get_cm($done->cmid), COMPLETION_COMPLETE, $student->id);

        $this->assertTrue(course_sections::init_preference($this->course_page($course)));
        $ids = $this->section_ids($course);
        $expected = [];
        foreach ($ids as $number => $id) {
            if ($number !== 0 && $number !== 2) {
                $expected[] = $id;
            }
        }
        sort($expected);
        $this->assertSame($expected, $this->collapsed($course));
        $this->assertTrue(course_get_format($course)->get_sections_preferences()[$ids[1]]->contentcollapsed);

        // The person changes the state; a second visit keeps it.
        course_get_format($course)->set_sections_preference(course_sections::PREFERENCE, [$ids[5]]);
        $this->assertFalse(course_sections::init_preference($this->course_page($course)));
        $this->assertSame([$ids[5]], $this->collapsed($course));
    }

    /**
     * The section marked as current stays expanded.
     */
    public function test_current_section(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'topics', 'numsections' => 4, 'enablecompletion' => 1]);
        // The marker is set directly: the API to set it differs between the branches.
        $DB->set_field('course', 'marker', 3, ['id' => $course->id]);
        rebuild_course_cache($course->id, true);
        $course = get_course($course->id);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $this->assertTrue(course_sections::init_preference($this->course_page($course)));
        $ids = $this->section_ids($course);
        $this->assertSame([$ids[1], $ids[2], $ids[4]], $this->collapsed($course));
    }

    /**
     * Teachers, editing mode, admins and other pages keep the behaviour of the core.
     */
    public function test_not_applied(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'topics', 'numsections' => 3]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertFalse(course_sections::init_preference($this->course_page($course)));
        $this->assertNull($this->collapsed($course));

        $this->setAdminUser();
        $this->assertFalse(course_sections::init_preference($this->course_page($course)));

        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        $page = $this->course_page($course);
        $page->set_pagelayout('incourse');
        $this->assertFalse(course_sections::init_preference($page));
        $this->assertNull($this->collapsed($course));

        // A course with the general section only.
        $single = $generator->create_course(['format' => 'topics', 'numsections' => 0]);
        $generator->enrol_user($student->id, $single->id, 'student');
        $this->assertFalse(course_sections::init_preference($this->course_page($single)));
    }
}
