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
        require_once($CFG->dirroot . '/group/lib.php');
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
     * @param array $record Further fields of the discussion.
     * @param int|null $created Creation time of the first post, now if null.
     * @return int Discussion id.
     */
    private function post(array $record = [], ?int $created = null): int {
        global $DB;
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion($record + [
            'course' => $this->course->id,
            'forum' => $this->forum->id,
            'userid' => $this->teacher->id,
        ]);
        if ($created !== null) {
            $DB->set_field('forum_posts', 'created', $created, ['discussion' => $discussion->id, 'parent' => 0]);
        }
        return (int) $discussion->id;
    }

    /**
     * Separate groups in the announcements forum.
     */
    private function separate_groups(): void {
        global $DB;
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['id' => $cm->id]);
        rebuild_course_cache($this->course->id, true);
    }

    /**
     * Close the notice of an announcement as a user.
     *
     * @param \stdClass $user User.
     * @param int $discussionid Discussion.
     */
    private function close(\stdClass $user, int $discussionid): void {
        set_user_preference(announcement::PREFERENCE_PREFIX . $this->course->id, $discussionid, $user);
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
     * In separate groups a person without a group and without access to all groups cannot post.
     */
    public function test_button_needs_group(): void {
        $this->separate_groups();
        $tutor = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        $this->assertNull($this->export($tutor));

        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $tutor->id]);
        $this->assertNotNull($this->export($tutor)['addurl']);
    }

    /**
     * A timed announcement appears when its period starts, also after a newer one was closed.
     */
    public function test_timed_announcement_after_closed_one(): void {
        global $CFG, $DB;
        $CFG->forum_enabletimedposts = 1;
        $now = time();
        $timed = $this->post(['timestart' => $now + DAYSECS], $now - 3 * DAYSECS);
        $other = $this->post([], $now - 2 * DAYSECS);
        $this->assertSame($other, $this->export($this->student)['notice']['id']);
        $this->close($this->student, $other);
        $this->assertNull($this->export($this->student));

        $DB->set_field('forum_discussions', 'timestart', $now - HOURSECS, ['id' => $timed]);
        $this->assertSame($timed, $this->export($this->student)['notice']['id']);
    }

    /**
     * Future and expired announcements are not new, even for people who may see them in the forum.
     */
    public function test_hidden_timed_announcements(): void {
        global $CFG;
        $CFG->forum_enabletimedposts = 1;
        $now = time();
        $current = $this->post([], $now - 2 * DAYSECS);
        $this->post(['timestart' => $now + DAYSECS], $now - DAYSECS);
        $this->post(['timeend' => $now - HOURSECS], $now - DAYSECS);
        $this->assertSame($current, $this->export($this->teacher)['notice']['id']);

        $this->close($this->teacher, $current);
        $this->assertNull($this->export($this->teacher)['notice']);
    }

    /**
     * After a change of the group the announcement of the new group is shown, also if it is older.
     */
    public function test_older_announcement_of_new_group(): void {
        global $SESSION;
        $this->separate_groups();
        $generator = $this->getDataGenerator();
        $first = $generator->create_group(['courseid' => $this->course->id]);
        $second = $generator->create_group(['courseid' => $this->course->id]);
        $now = time();
        $older = $this->post(['groupid' => $second->id], $now - 2 * DAYSECS);
        $newer = $this->post(['groupid' => $first->id], $now - DAYSECS);
        $generator->create_group_member(['groupid' => $first->id, 'userid' => $this->student->id]);
        $this->assertSame($newer, $this->export($this->student)['notice']['id']);
        $this->close($this->student, $newer);

        groups_remove_member($first->id, $this->student->id);
        $generator->create_group_member(['groupid' => $second->id, 'userid' => $this->student->id]);
        unset($SESSION->activegroup);
        $this->assertSame($older, $this->export($this->student)['notice']['id']);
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
