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

namespace block_ltqnext\output;

use block_ltqnext\local\preferences;
use block_ltqnext\tests\next_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/next_testcase.php');

/**
 * Tests of the block content on the dashboard and on the course page.
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(main::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_ltqnext::class)]
final class block_test extends next_testcase {
    /**
     * Content of the block for the current person.
     *
     * @param \stdClass|null $course Course for the course page, null for the dashboard.
     * @return string
     */
    private function render_block(?\stdClass $course = null): string {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/ltqnext/block_ltqnext.php');
        $page = new \moodle_page();
        if ($course) {
            $page->set_course($DB->get_record('course', ['id' => $course->id]));
            $page->set_pagetype('course-view-topics');
            $page->set_url('/course/view.php', ['id' => $course->id]);
            $parent = \context_course::instance($course->id);
        } else {
            $page->set_context(\context_user::instance($USER->id));
            $page->set_pagetype('my-index');
            $page->set_url('/my/');
            $parent = \context_system::instance();
        }
        $record = $this->getDataGenerator()->create_block('ltqnext', [
            'parentcontextid' => $parent->id,
            'pagetypepattern' => $course ? 'course-view-*' : 'my-index',
        ]);
        $block = block_instance('ltqnext', $DB->get_record('block_instances', ['id' => $record->id]), $page);
        return $block->get_content()->text;
    }

    /**
     * Dashboard: card with activity heading and a main action naming activity, course and deadline (AK1, AK3).
     */
    public function test_dashboard_card(): void {
        $course = $this->create_course(['fullname' => 'Business & <b>Admin</b>']);
        $this->create_page($course, 'Reading');
        $assign = $this->create_assign($course, 'Case study', self::NOW + DAYSECS);
        $user = $this->create_learner([$course]);
        $this->setUser($user);

        $html = $this->render_block();
        $date = userdate(self::NOW + DAYSECS, get_string('strftimedaydatetime', 'langconfig'));
        $this->assertStringContainsString('<h4 class="block-ltqnext-title">Case study</h4>', $html);
        $url = (new \moodle_url('/mod/assign/view.php', ['id' => $assign->cmid]))->out();
        $this->assertStringContainsString('href="' . $url . '"', $html);
        $label = get_string('detailsdue', 'block_ltqnext', (object) [
            'name' => 'Case study',
            'course' => 'Business & Admin',
            'due' => get_string('dueon', 'block_ltqnext', $date),
        ]);
        $this->assertStringContainsString(
            get_string('continuelearning', 'block_ltqnext') . '<span class="visually-hidden">: ' . s($label) . '</span>',
            $html
        );
        $this->assertStringNotContainsString('<b>Admin</b>', $html);
        $this->assertStringContainsString(get_string('furtheractivities', 'block_ltqnext'), $html);
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertStringContainsString('Reading', $html);
    }

    /**
     * Overdue deadlines are named as text.
     */
    public function test_overdue_as_text(): void {
        $course = $this->create_course();
        $this->create_assign($course, 'Late', self::NOW - DAYSECS);
        $this->setUser($this->create_learner([$course]));
        $date = userdate(self::NOW - DAYSECS, get_string('strftimedaydatetime', 'langconfig'));
        $this->assertStringContainsString(s(get_string('overduesince', 'block_ltqnext', $date)), $this->render_block());
    }

    /**
     * All done and no courses show their text and the course catalogue instead of an empty area (AK2).
     */
    public function test_empty_states(): void {
        $course = $this->create_course();
        $page = $this->create_page($course, 'Only');
        $user = $this->create_learner([$course]);
        $this->complete($page, $user);
        $this->setUser($user);
        $html = $this->render_block();
        $this->assertStringContainsString(get_string('alldone', 'block_ltqnext'), $html);
        $this->assertStringContainsString((new \moodle_url('/course/index.php'))->out(), $html);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertStringContainsString(get_string('nocourses', 'block_ltqnext'), $this->render_block());
    }

    /**
     * With the feature switched off the block has no content and is therefore not shown (AK4).
     */
    public function test_feature_off(): void {
        $course = $this->create_course();
        $other = $this->create_course();
        $this->create_page($course, 'Page in switched off course');
        $this->create_page($other, 'Page in other course');
        $user = $this->create_learner([$course]);
        $this->setUser($user);
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_system::instance(), false);
        $this->assertSame('', $this->render_block());
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_system::instance(), true);
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_course::instance($course->id), false);
        $this->assertSame('', $this->render_block($course));
        // The only course of the person is switched off: no block on the dashboard either, and no "No courses yet".
        $this->assertSame('', $this->render_block());

        // A second course with the feature on: its entries are shown, those of the switched off course are not.
        $this->getDataGenerator()->enrol_user($user->id, $other->id, 'student');
        $html = $this->render_block();
        $this->assertStringContainsString('Page in other course', $html);
        $this->assertStringNotContainsString('Page in switched off course', $html);
    }

    /**
     * A person who only teaches does not see the block on the dashboard (no wrong "All done").
     */
    public function test_teacher_only(): void {
        $course = $this->create_course();
        $this->create_page($course, 'Page');
        $this->setUser($this->create_learner([$course], 'editingteacher'));
        $this->assertSame('', $this->render_block());
    }

    /**
     * Guests see nothing.
     */
    public function test_guest(): void {
        $this->setGuestUser();
        $this->assertSame('', $this->render_block());
    }

    /**
     * Course page: progress in percent and "Start course" for a new learner (US-E03-001 AK1, AK2).
     */
    public function test_course_page_start_and_progress(): void {
        $course = $this->create_course();
        $first = $this->create_page($course, 'First');
        $second = $this->create_page($course, 'Second');
        $user = $this->create_learner([$course]);
        $this->setUser($user);
        $html = $this->render_block($course);
        $this->assertStringContainsString(get_string('startcourse', 'block_ltqnext'), $html);
        $this->assertStringContainsString(get_string('percent', 'block_ltqnext', 0), $html);

        $this->complete($first, $user);
        $this->visit($first, $user);
        $html = $this->render_block($course);
        $this->assertStringContainsString(get_string('continuelearning', 'block_ltqnext'), $html);
        $this->assertStringContainsString(get_string('percent', 'block_ltqnext', 50), $html);
        $url = (new \moodle_url('/mod/page/view.php', ['id' => $second->cmid]))->out();
        $this->assertStringContainsString('href="' . $url . '"', $html);
    }

    /**
     * Course page without activity completion: no progress and no empty element (US-E03-001 AK3).
     */
    public function test_course_page_without_completion(): void {
        $course = $this->create_course(['enablecompletion' => 0]);
        $this->create_page($course, 'First', ['completion' => COMPLETION_TRACKING_NONE]);
        $this->setUser($this->create_learner([$course]));
        $html = $this->render_block($course);
        $this->assertStringNotContainsString('block-ltqnext-progress', $html);
        $this->assertStringContainsString(get_string('startcourse', 'block_ltqnext'), $html);

        $empty = $this->create_course(['enablecompletion' => 0]);
        $this->setUser($this->create_learner([$empty]));
        $this->assertSame('', $this->render_block($empty));
    }

    /**
     * The preferences collapse the list and limit the number of further entries.
     */
    public function test_preferences(): void {
        $course = $this->create_course();
        for ($i = 1; $i <= 6; $i++) {
            $this->create_page($course, 'Page ' . $i);
        }
        $this->setUser($this->create_learner([$course]));
        preferences::set_count(1);
        preferences::set_collapsed(true);
        $html = $this->render_block($course);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertMatchesRegularExpression('/<ol class="block-ltqnext-list" id="[^"]+" hidden>/', $html);
        $this->assertSame(1, substr_count($html, 'class="block-ltqnext-entry"'));
        $this->assertStringContainsString('<option value="1" selected>', $html);
    }
}
