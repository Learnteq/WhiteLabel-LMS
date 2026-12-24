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

namespace report_ltqprogress\local;

use report_ltqprogress\tests\progress_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/progress_testcase.php');

/**
 * Tests of the rows of the course report (US-E10-002 AK1, AK2).
 *
 * @package    report_ltqprogress
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(collector::class)]
final class collector_test extends progress_testcase {
    /**
     * Completion rate, open submissions, last access and inactivity per participant (AK1), and the filter lists
     * exactly the participants without access for more than 14 days (AK2).
     */
    public function test_rows(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $page1 = $generator->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $page2 = $generator->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $generator->create_module('page', ['course' => $course->id]);
        $assign = $this->assignment($course);

        $active = $this->student($course, self::NOW - 40 * DAYSECS, ['lastname' => 'Alpha']);
        $this->completed($page1, $active);
        $this->submission($assign, (int) $active->id);
        $this->accessed($course, $active, self::NOW - DAYSECS);

        $limit = $this->student($course, self::NOW - 40 * DAYSECS, ['lastname' => 'Bravo']);
        $this->completed($page1, $limit, COMPLETION_COMPLETE_PASS);
        $this->completed($page2, $limit, COMPLETION_COMPLETE_FAIL);
        $this->accessed($course, $limit, self::NOW - 14 * DAYSECS);

        $sleeper = $this->student($course, self::NOW - 40 * DAYSECS, ['lastname' => 'Charlie']);
        $this->accessed($course, $sleeper, self::NOW - 14 * DAYSECS - 1);

        $never = $this->student($course, self::NOW - 30 * DAYSECS, ['lastname' => 'Delta']);
        $new = $this->student($course, self::NOW - 2 * DAYSECS, ['lastname' => 'Echo']);

        $this->setUser($teacher);
        $rows = collector::rows($course);
        $this->assertSame(
            [(int) $active->id, (int) $limit->id, (int) $sleeper->id, (int) $never->id, (int) $new->id],
            array_keys($rows)
        );

        $row = $rows[$active->id];
        $this->assertSame(fullname($active), $row->fullname);
        $this->assertSame([1, 2, 50, 0], [$row->completed, $row->total, $row->percent, $row->opensubmissions]);
        $this->assertSame(self::NOW - DAYSECS, $row->lastaccess);
        $this->assertFalse($row->inactive);

        // Complete with pass counts, complete with fail does not. Exactly 14 days are not more than 14 days.
        $row = $rows[$limit->id];
        $this->assertSame([1, 2, 50, 1], [$row->completed, $row->total, $row->percent, $row->opensubmissions]);
        $this->assertFalse($row->inactive);

        $row = $rows[$sleeper->id];
        $this->assertSame([0, 2, 0, 1], [$row->completed, $row->total, $row->percent, $row->opensubmissions]);
        $this->assertTrue($row->inactive);

        // Never in the course: inactive once the enrolment is older than the limit.
        $this->assertSame(0, $rows[$never->id]->lastaccess);
        $this->assertTrue($rows[$never->id]->inactive);
        $this->assertFalse($rows[$new->id]->inactive);

        $this->assertSame([(int) $sleeper->id, (int) $never->id], array_keys(collector::rows($course, 0, true)));
    }

    /**
     * Without completion tracking the rate is missing, the other columns stay.
     */
    public function test_without_completion(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 0]);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $this->assignment($course);
        $student = $this->student($course, self::NOW - DAYSECS);

        $this->setUser($teacher);
        $row = collector::rows($course)[$student->id];
        $this->assertNull($row->percent);
        $this->assertSame([0, 0, 1], [$row->completed, $row->total, $row->opensubmissions]);

        $empty = $generator->create_course();
        $this->assertSame([], collector::rows($empty));
    }

    /**
     * Only visible assignments that expect a submission and whose submission period has started count. A draft is
     * not a submission.
     */
    public function test_open_submissions(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $this->student($course, self::NOW - DAYSECS);
        $this->setUser($teacher);

        $this->assignment($course, ['visible' => 0]);
        $this->assignment($course, ['nosubmissions' => 1]);
        $this->assignment($course, ['allowsubmissionsfromdate' => self::NOW + DAYSECS]);
        $this->assertSame(0, collector::rows($course)[$student->id]->opensubmissions);

        $draft = $this->assignment($course, ['allowsubmissionsfromdate' => self::NOW]);
        $this->submission($draft, (int) $student->id, 0, 'draft');
        $done = $this->assignment($course);
        $this->submission($done, (int) $student->id);
        $this->assertSame(1, collector::rows($course)[$student->id]->opensubmissions);
    }

    /**
     * With team submission the submission of the team counts for every member; participants without a group belong
     * to the default team.
     */
    public function test_team_submission(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $first = $this->student($course, self::NOW - DAYSECS);
        $second = $this->student($course, self::NOW - DAYSECS);
        $alone = $this->student($course, self::NOW - DAYSECS);
        $group = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $first->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $second->id]);
        $assign = $this->assignment($course, ['teamsubmission' => 1]);
        $this->setUser($teacher);

        $open = array_column(collector::rows($course), 'opensubmissions', 'userid');
        $this->assertEquals([$first->id => 1, $second->id => 1, $alone->id => 1], $open);

        $this->submission($assign, 0, (int) $group->id);
        $open = array_column(collector::rows($course), 'opensubmissions', 'userid');
        $this->assertEquals([$first->id => 0, $second->id => 0, $alone->id => 1], $open);

        $this->submission($assign, 0, 0);
        $this->assertSame(0, collector::rows($course)[$alone->id]->opensubmissions);
    }

    /**
     * An assignment restricted to a group is not open for participants outside of the group.
     */
    public function test_restricted_assignment(): void {
        set_config('enableavailability', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $member = $this->student($course, self::NOW - DAYSECS);
        $other = $this->student($course, self::NOW - DAYSECS);
        $group = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $member->id]);
        $this->assignment($course, ['availability' => json_encode(
            \core_availability\tree::get_root_json([\availability_group\condition::get_json((int) $group->id)])
        )]);

        $this->setUser($teacher);
        $rows = collector::rows($course);
        $this->assertSame(1, $rows[$member->id]->opensubmissions);
        $this->assertSame(0, $rows[$other->id]->opensubmissions);
    }

    /**
     * With separate groups a teacher without access to all groups sees only the members of the own groups.
     */
    public function test_separate_groups(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $editor = $generator->create_and_enrol($course, 'editingteacher');
        $mine = $this->student($course, self::NOW - DAYSECS);
        $foreign = $this->student($course, self::NOW - DAYSECS);
        $own = $generator->create_group(['courseid' => $course->id]);
        $second = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $own->id, 'userid' => $mine->id]);
        $generator->create_group_member(['groupid' => $second->id, 'userid' => $foreign->id]);

        $this->setUser($teacher);
        $this->assertSame([], collector::rows($course));

        $generator->create_group_member(['groupid' => $own->id, 'userid' => $teacher->id]);
        $this->assertSame([(int) $mine->id], array_keys(collector::rows($course)));
        $this->assertSame([(int) $mine->id], array_keys(collector::rows($course, (int) $own->id)));
        $this->assertSame([], collector::rows($course, (int) $second->id));

        $this->setUser($editor);
        $this->assertCount(2, collector::rows($course));
        $this->assertSame([(int) $foreign->id], array_keys(collector::rows($course, (int) $second->id)));
    }
}
