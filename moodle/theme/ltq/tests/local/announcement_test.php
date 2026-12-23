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
 * Tests of the announcements in the course header (US-E09-005).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(announcement::class)]
final class announcement_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Announcements forum of the course. */
    private \stdClass $forum;

    /** @var \stdClass Teacher of the course. */
    private \stdClass $teacher;

    /** @var \stdClass Student of the course. */
    private \stdClass $student;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['format' => 'topics']);
        $this->forum = forum_get_course_forum($this->course->id, 'news');
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->student = $generator->create_and_enrol($this->course, 'student');
    }

    /**
     * Context of the course page for a user.
     *
     * @param \stdClass $user User.
     * @return array|null
     */
    private function export(\stdClass $user): ?array {
        $this->setUser($user);
        $page = new \moodle_page();
        $page->set_course($this->course);
        $page->set_url('/course/view.php', ['id' => $this->course->id]);
        $page->set_pagelayout('course');
        $page->set_pagetype('course-view-topics');
        return announcement::export($page);
    }

    /**
     * Post an announcement.
     *
     * @return int Discussion id.
     */
    private function post(): int {
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $this->course->id,
            'forum' => $this->forum->id,
            'userid' => $this->teacher->id,
        ]);
        return (int) $discussion->id;
    }

    /**
     * The button opens the form of the core, only with mod/forum:addnews (AK1, AK5).
     */
    public function test_button_needs_capability(): void {
        $url = (new \moodle_url('/mod/forum/post.php', ['forum' => $this->forum->id]))->out(false);
        $this->assertSame($url, $this->export($this->teacher)['addurl']);
        $this->assertNull($this->export($this->student));
    }

    /**
     * The latest announcement is shown until it is closed, a newer one appears again (AK3, AK4).
     */
    public function test_notice_until_closed(): void {
        $first = $this->post();
        $this->assertSame($first, $this->export($this->student)['notice']['id']);

        set_user_preference(announcement::PREFERENCE_PREFIX . $this->course->id, $first, $this->student);
        $this->assertNull($this->export($this->student));

        $second = $this->post();
        $this->assertSame($second, $this->export($this->student)['notice']['id']);
    }

    /**
     * The preference can be stored by the web service of the core, only for the current user.
     */
    public function test_preference_definition(): void {
        $this->setUser($this->student);
        $name = announcement::PREFERENCE_PREFIX . $this->course->id;
        $this->assertTrue(\core_user::can_edit_preference($name, $this->student));
        $this->assertFalse(\core_user::can_edit_preference($name, $this->teacher));
    }
}
