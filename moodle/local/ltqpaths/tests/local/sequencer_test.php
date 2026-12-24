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

namespace local_ltqpaths\local;

use local_ltqpaths\tests\paths_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/paths_testcase.php');

/**
 * Tests of the learning path assistant (US-E07-004).
 *
 * @package    local_ltqpaths
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(sequencer::class)]
final class sequencer_test extends paths_testcase {
    /**
     * The plan depends on the rights of the person; the administrator may edit every activity.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->setAdminUser();
    }

    /**
     * An activity the person may not edit is not changed, and none without a restriction counts as kept.
     *
     * @return void
     */
    public function test_activity_without_edit_right_is_kept(): void {
        global $DB;
        $course = $this->course();
        $this->page($course, 'One');
        $two = $this->page($course, 'Two');
        $this->page($course, 'Three');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('moodle/course:manageactivities', CAP_PREVENT, $roleid, \context_module::instance($two->cmid)->id);
        $this->setUser($teacher);

        $this->assertContains(sequencer::ACTION_LOCKED, array_column(sequencer::plan($course, true), 'action'));
        $result = sequencer::apply($course, true);

        $this->assertSame(['set' => 1, 'replaced' => 0, 'kept' => 0, 'unchanged' => 0], $result);
        $this->assertNull($this->availability($two));

        $this->setAdminUser();
        $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $this->assertNotContains('qbank', array_column(sequencer::plan($course, false), 'modname'));
    }

    /**
     * Every activity after the first requires the one before it (AK1).
     */
    public function test_plan(): void {
        $course = $this->course();
        $one = $this->page($course, 'One');
        $two = $this->page($course, 'Two');
        $three = $this->page($course, 'Three');

        $plan = sequencer::plan($course, false);

        $this->assertSame([(int) $one->cmid, (int) $two->cmid, (int) $three->cmid], array_column($plan, 'cmid'));
        $this->assertSame(['One', 'Two', 'Three'], array_column($plan, 'name'));
        $this->assertSame(
            [sequencer::ACTION_FIRST, sequencer::ACTION_SET, sequencer::ACTION_SET],
            array_column($plan, 'action')
        );
        $this->assertSame([null, (int) $one->cmid, (int) $two->cmid], array_column($plan, 'prerequisite'));
        $this->assertSame([], sequencer::problems($course));
        // The plan changes nothing.
        $this->assertNull($this->availability($two));
    }

    /**
     * A hidden activity is not required by the next one, or participants could never pass it.
     */
    public function test_hidden_activity_is_not_required(): void {
        $course = $this->course();
        $one = $this->page($course, 'One');
        $this->page($course, 'Hidden', true, ['visible' => 0]);
        $this->page($course, 'Three');

        $plan = sequencer::plan($course, false);

        $this->assertSame([null, (int) $one->cmid, (int) $one->cmid], array_column($plan, 'prerequisite'));
    }

    /**
     * Applying writes the restriction of the core; a participant opens an activity only after completing the one
     * before it (AK1).
     */
    public function test_apply(): void {
        $course = $this->course();
        $one = $this->page($course, 'One');
        $two = $this->page($course, 'Two');
        $three = $this->page($course, 'Three');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setAdminUser();
        $sink = $this->redirectEvents();

        $result = sequencer::apply($course, false);

        $events = array_filter(
            $sink->get_events(),
            static fn($event): bool => $event instanceof \core\event\course_module_updated
        );
        $sink->close();
        $this->assertSame(['set' => 2, 'replaced' => 0, 'kept' => 0, 'unchanged' => 0], $result);
        $this->assertEqualsCanonicalizing(
            [(int) $two->cmid, (int) $three->cmid],
            array_map(static fn($event): int => (int) $event->objectid, array_values($events))
        );
        $this->assertNull($this->availability($one));
        $this->assertSame(sequencer::condition((int) $one->cmid), $this->availability($two));
        $this->assertSame(sequencer::condition((int) $two->cmid), $this->availability($three));
        $expected = ['op' => '&', 'c' => [['type' => 'completion', 'cm' => (int) $one->cmid, 'e' => 1]], 'showc' => [true]];
        $this->assertSame($expected, json_decode($this->availability($two), true));

        $this->assertTrue($this->open_for($course, $one, $student));
        $this->assertFalse($this->open_for($course, $two, $student));
        $this->assertFalse($this->open_for($course, $three, $student));

        $completion = new \completion_info($course);
        $completion->update_state(get_fast_modinfo($course->id)->get_cm($one->cmid), COMPLETION_COMPLETE, $student->id);
        $this->assertTrue($this->open_for($course, $two, $student));
        $this->assertFalse($this->open_for($course, $three, $student));
    }

    /**
     * Applying again changes nothing and triggers no event.
     */
    public function test_apply_twice(): void {
        $course = $this->course();
        $this->page($course, 'One');
        $this->page($course, 'Two');
        $this->page($course, 'Three');
        $this->setAdminUser();
        sequencer::apply($course, false);
        $sink = $this->redirectEvents();

        $result = sequencer::apply($course, true);

        $this->assertSame(['set' => 0, 'replaced' => 0, 'kept' => 0, 'unchanged' => 2], $result);
        $this->assertCount(0, $sink->get_events());
        $sink->close();
        $this->assertSame(
            [sequencer::ACTION_FIRST, sequencer::ACTION_UNCHANGED, sequencer::ACTION_UNCHANGED],
            array_column(sequencer::plan($course, false), 'action')
        );
    }

    /**
     * An activity without completion tracking gets a restriction, but the next step does not wait for it.
     */
    public function test_activity_without_completion_tracking(): void {
        $course = $this->course();
        $intro = $this->page($course, 'Intro', false);
        $one = $this->page($course, 'One');
        $note = $this->page($course, 'Note', false);
        $two = $this->page($course, 'Two');

        $plan = sequencer::plan($course, false);

        $this->assertSame([false, true, false, true], array_column($plan, 'tracked'));
        $this->assertSame(
            [sequencer::ACTION_FIRST, sequencer::ACTION_FIRST, sequencer::ACTION_SET, sequencer::ACTION_SET],
            array_column($plan, 'action')
        );
        $this->assertSame([null, null, (int) $one->cmid, (int) $one->cmid], array_column($plan, 'prerequisite'));

        $this->setAdminUser();
        $this->assertSame(2, sequencer::apply($course, false)['set']);
        $this->assertNull($this->availability($intro));
        $this->assertSame(sequencer::condition((int) $one->cmid), $this->availability($note));
        $this->assertSame(sequencer::condition((int) $one->cmid), $this->availability($two));
    }

    /**
     * An activity with a restriction of its own keeps it, unless replacing was confirmed (AK2).
     */
    public function test_existing_restriction(): void {
        $course = $this->course();
        $one = $this->page($course, 'One');
        $two = $this->page($course, 'Two', true, ['availability' => $this->date_restriction()]);
        $three = $this->page($course, 'Three');
        $this->setAdminUser();

        $this->assertSame(
            [sequencer::ACTION_FIRST, sequencer::ACTION_KEEP, sequencer::ACTION_SET],
            array_column(sequencer::plan($course, false), 'action')
        );
        $this->assertSame([false, true, false], array_column(sequencer::plan($course, false), 'restricted'));
        $this->assertSame(sequencer::ACTION_REPLACE, sequencer::plan($course, true)[1]['action']);

        $result = sequencer::apply($course, false);
        $this->assertSame(['set' => 1, 'replaced' => 0, 'kept' => 1, 'unchanged' => 0], $result);
        $this->assertSame($this->date_restriction(), $this->availability($two));
        $this->assertSame(sequencer::condition((int) $two->cmid), $this->availability($three));

        $result = sequencer::apply($course, true);
        $this->assertSame(['set' => 0, 'replaced' => 1, 'kept' => 0, 'unchanged' => 1], $result);
        $this->assertSame(sequencer::condition((int) $one->cmid), $this->availability($two));
    }

    /**
     * A first step that has a restriction is not silently kept: without confirmation it counts as kept and the page
     * offers to replace, with confirmation the restriction is removed.
     */
    public function test_first_step_with_restriction(): void {
        $course = $this->course();
        $one = $this->page($course, 'One', true, ['availability' => $this->date_restriction()]);
        $two = $this->page($course, 'Two');
        $this->setAdminUser();

        $plan = sequencer::plan($course, false);
        $this->assertSame([sequencer::ACTION_KEEP, sequencer::ACTION_SET], array_column($plan, 'action'));
        $this->assertNull($plan[0]['prerequisite']);
        $this->assertSame(['set' => 1, 'replaced' => 0, 'kept' => 1, 'unchanged' => 0], sequencer::apply($course, false));
        $this->assertSame($this->date_restriction(), $this->availability($one));

        $this->assertSame(sequencer::ACTION_REPLACE, sequencer::plan($course, true)[0]['action']);
        $this->assertSame(['set' => 0, 'replaced' => 1, 'kept' => 0, 'unchanged' => 1], sequencer::apply($course, true));
        $this->assertNull($this->availability($one));
        $this->assertSame(sequencer::condition((int) $one->cmid), $this->availability($two));
    }

    /**
     * A step of an older path that now stands first no longer locks the course: replacing removes its restriction,
     * so that the steps do not require each other in a circle.
     */
    public function test_first_step_of_an_older_path(): void {
        global $DB;
        $course = $this->course();
        $one = $this->page($course, 'One');
        $two = $this->page($course, 'Two');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        // As after moving the former last step to the top: the first step requires the second.
        $DB->set_field('course_modules', 'availability', sequencer::condition((int) $two->cmid), ['id' => $one->cmid]);
        rebuild_course_cache($course->id, true);
        $this->setAdminUser();

        sequencer::apply($course, false);
        $this->assertFalse($this->open_for($course, $one, $student));
        $this->assertFalse($this->open_for($course, $two, $student));

        sequencer::apply($course, true);
        $this->assertNull($this->availability($one));
        $this->assertTrue($this->open_for($course, $one, $student));
        $this->assertFalse($this->open_for($course, $two, $student));
    }

    /**
     * The path follows the order of the course page, not the order of creation.
     */
    public function test_order_of_the_course_page(): void {
        $course = $this->course(['numsections' => 3]);
        $late = $this->page($course, 'Late', true, ['section' => 2]);
        $early = $this->page($course, 'Early', true, ['section' => 1]);

        $plan = sequencer::plan($course, false);

        $this->assertSame([(int) $early->cmid, (int) $late->cmid], array_column($plan, 'cmid'));
        $this->assertSame((int) $early->cmid, $plan[1]['prerequisite']);
    }

    /**
     * A subsection is no step: the activities in it follow at its place.
     */
    public function test_subsection(): void {
        global $DB;
        if (!\core\plugininfo\mod::get_enabled_plugin('subsection')) {
            $this->markTestSkipped('mod_subsection is not enabled');
        }
        $course = $this->course(['numsections' => 2]);
        $before = $this->page($course, 'Before', true, ['section' => 1]);
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $course->id, 'section' => 1]);
        $after = $this->page($course, 'After', true, ['section' => 1]);
        $delegated = $DB->get_field(
            'course_sections',
            'section',
            ['course' => $course->id, 'component' => 'mod_subsection', 'itemid' => $subsection->id],
            MUST_EXIST
        );
        $inside = $this->page($course, 'Inside', true, ['section' => $delegated]);

        $plan = sequencer::plan($course, false);

        $this->assertSame(['Before', 'Inside', 'After'], array_column($plan, 'name'));
        $this->assertSame([null, (int) $before->cmid, (int) $inside->cmid], array_column($plan, 'prerequisite'));
        $this->setAdminUser();
        sequencer::apply($course, false);
        $this->assertNull($this->availability($subsection));
        $this->assertSame(sequencer::condition((int) $inside->cmid), $this->availability($after));
    }

    /**
     * An empty restriction counts as none.
     */
    public function test_restricted(): void {
        $this->assertFalse(sequencer::restricted(null));
        $this->assertFalse(sequencer::restricted(''));
        $this->assertFalse(sequencer::restricted('{"op":"&","c":[],"showc":[]}'));
        $this->assertTrue(sequencer::restricted($this->date_restriction()));
        $this->assertTrue(sequencer::restricted(sequencer::condition(5)));
        // A value that cannot be read is never overwritten without confirmation.
        $this->assertTrue(sequencer::restricted('{"op":'));
    }

    /**
     * The assistant names what keeps it from working and refuses to apply.
     *
     * @param string $problem Expected problem.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('problem_provider')]
    public function test_problems(string $problem): void {
        $course = $this->course(['enablecompletion' => $problem === 'completion' ? 0 : 1]);
        $this->page($course, 'One', $problem !== 'activities' && $problem !== 'completion');
        $this->page($course, 'Two', $problem !== 'completion');
        if ($problem === 'availability') {
            set_config('enableavailability', 0);
        }
        $this->setAdminUser();

        $this->assertSame([$problem], sequencer::problems($course));
        try {
            sequencer::apply($course, false);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('problem_' . $problem, $e->errorcode);
        }
    }

    /**
     * Problems.
     *
     * @return array
     */
    public static function problem_provider(): array {
        return [
            'restrictions off' => ['availability'],
            'completion off in the course' => ['completion'],
            'no activity that could be required' => ['activities'],
        ];
    }
}
