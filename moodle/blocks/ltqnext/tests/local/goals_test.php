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

namespace block_ltqnext\local;

use block_ltqnext\output\main;
use block_ltqnext\privacy\provider;
use block_ltqnext\tests\next_testcase;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/next_testcase.php');

/**
 * Tests of milestones and the own target date (US-E08-005).
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(goals::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(main::class)]
final class goals_test extends next_testcase {
    /**
     * Each milestone is reported once; skipped ones are not reported later and a drop in progress repeats nothing.
     */
    public function test_milestones_once(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertNull(goals::claim_milestone(5, 24));
        $this->assertSame(50, goals::claim_milestone(5, 60));
        $this->assertNull(goals::claim_milestone(5, 60));
        $this->assertNull(goals::claim_milestone(5, 30));
        $this->assertSame(100, goals::claim_milestone(5, 100));
        $this->assertSame(25, goals::claim_milestone(6, 25));
    }

    /**
     * The plan spreads the activities open at the start evenly until the target date.
     */
    public function test_behind(): void {
        $target = ['date' => 1000, 'set' => 0, 'open' => 10];
        $this->assertSame(0, goals::behind($target, 10, 0));
        $this->assertSame(0, goals::behind($target, 10, 1));
        $this->assertSame(5, goals::behind($target, 10, 500));
        $this->assertSame(0, goals::behind($target, 2, 500));
        $this->assertSame(3, goals::behind($target, 3, 2000));
        $this->assertSame(0, goals::behind($target, 0, 2000));
    }

    /**
     * Only existing days from today on are stored; the date can be removed.
     */
    public function test_set_target(): void {
        $this->setUser($this->getDataGenerator()->create_user(['timezone' => 'UTC']));
        foreach (['', 'tomorrow', '2026-02-30', '2026-12-06'] as $day) {
            $this->assertFalse(goals::set_target(5, $day, 3), $day);
        }
        $this->assertNull(goals::get_target(5));
        $this->assertTrue(goals::set_target(5, '2026-12-07', 3));
        $this->assertSame(['date' => self::NOW + 57599, 'set' => self::NOW, 'open' => 3], goals::get_target(5));
        goals::remove_target(5);
        $this->assertNull(goals::get_target(5));
    }

    /**
     * Context of the block on the course page for the current person.
     *
     * @param \stdClass $course Course.
     * @return array
     */
    private function export(\stdClass $course): array {
        global $DB;
        store::purge();
        $data = store::course($DB->get_record('course', ['id' => $course->id]));
        $renderable = new main(main::MODE_COURSE, $data, '/course/view.php', 'id');
        return $renderable->export_for_template((new \moodle_page())->get_renderer('core'));
    }

    /**
     * Without a target date only the progress and the offer to set one; with one the state as text (AK4, AK5).
     */
    public function test_course_page_goal(): void {
        $course = $this->create_course();
        $this->create_page($course, 'First');
        $this->create_page($course, 'Second');
        $this->setUser($this->create_learner([$course]));

        $this->assertNull($this->export($course)['goal']['status']);

        $this->assertTrue(goals::set_target((int) $course->id, '2026-12-17', 2));
        $this->assertSame(get_string('planontrack', 'block_ltqnext'), $this->export($course)['goal']['status']['text']);

        $this->mock_clock_with_frozen(self::NOW + 30 * DAYSECS);
        $this->assertSame(get_string('planbehind', 'block_ltqnext', 2), $this->export($course)['goal']['status']['text']);
    }

    /**
     * Somebody logged in as the person sees no target date (AK6).
     */
    public function test_hidden_when_logged_in_as(): void {
        $course = $this->create_course();
        $this->create_page($course, 'First');
        $user = $this->create_learner([$course]);
        $this->setUser($user);
        goals::set_target((int) $course->id, '2026-12-17', 1);

        $this->setAdminUser();
        \core\session\manager::loginas($user->id, \context_system::instance(), false);
        $this->assertFalse(goals::is_private_view());
        $this->assertNull($this->export($course)['goal']);
    }

    /**
     * The course page reports a milestone once; other pages report nothing (AK1).
     */
    public function test_milestone_notification(): void {
        global $PAGE, $DB;
        $course = $this->create_course();
        $first = $this->create_page($course, 'First');
        $this->create_page($course, 'Second');
        $user = $this->create_learner([$course]);
        $this->complete($first, $user);
        $this->setUser($user);

        $PAGE = new \moodle_page();
        $PAGE->set_course($DB->get_record('course', ['id' => $course->id]));
        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $PAGE->set_pagelayout('incourse');
        $PAGE->set_pagetype('mod-page-view');
        $hook = new \core\hook\output\before_http_headers($PAGE->get_renderer('core'));
        hook_callbacks::report_milestone($hook);
        $this->assertSame([], \core\notification::fetch());

        $PAGE->set_pagelayout('course');
        $PAGE->set_pagetype('course-view-topics');
        hook_callbacks::report_milestone($hook);
        $notifications = \core\notification::fetch();
        $this->assertCount(1, $notifications);
        $this->assertSame(get_string('milestone', 'block_ltqnext', 50), $notifications[0]->get_message());
        hook_callbacks::report_milestone($hook);
        $this->assertSame([], \core\notification::fetch());
    }

    /**
     * Hook of a fresh course page of a course for the current person.
     *
     * @param \stdClass $course Course.
     * @return \core\hook\output\before_http_headers
     */
    private function course_page_hook(\stdClass $course): \core\hook\output\before_http_headers {
        global $PAGE, $DB;
        $PAGE = new \moodle_page();
        $PAGE->set_course($DB->get_record('course', ['id' => $course->id]));
        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $PAGE->set_pagelayout('course');
        $PAGE->set_pagetype('course-view-topics');
        return new \core\hook\output\before_http_headers($PAGE->get_renderer('core'));
    }

    /**
     * The course page computes nothing without completion tracking and after the last milestone (QA-N0.1.0-013).
     */
    public function test_milestone_skips_calculation(): void {
        $without = $this->create_course(['enablecompletion' => 0]);
        $done = $this->create_course();
        $open = $this->create_course();
        $user = $this->create_learner([$without, $done, $open]);
        $this->setUser($user);
        set_user_preference(goals::MILESTONE . $done->id, 100);
        $cache = \cache::make('block_ltqnext', 'items');

        foreach ([$without, $done] as $course) {
            store::purge();
            hook_callbacks::report_milestone($this->course_page_hook($course));
            $this->assertFalse($cache->get($user->id), $course->shortname);
        }

        // Control: otherwise the same call computes and caches the course.
        hook_callbacks::report_milestone($this->course_page_hook($open));
        $this->assertNotFalse($cache->get($user->id));
    }

    /**
     * An error other than a moodle_exception during the calculation does not break the course page (QA-N0.1.0-014).
     */
    public function test_milestone_survives_error(): void {
        $course = $this->create_course();
        $this->setUser($this->create_learner([$course]));
        $hook = $this->course_page_hook($course);
        $clock = $this->createStub(\core\clock::class);
        $clock->method('time')->willThrowException(new \Error('Broken callback'));
        \core\di::set(\core\clock::class, $clock);

        hook_callbacks::report_milestone($hook);
        // The test reset must not meet the broken clock.
        $this->mock_clock_with_frozen(self::NOW);

        $this->assertDebuggingCalled(null, DEBUG_DEVELOPER);
        $this->assertSame([], \core\notification::fetch());
    }

    /**
     * Run preferences.php with the form data of a target date. The script ends with an exception in every case here:
     * its own refusal, or the redirect of the core, which is not supported on the command line.
     *
     * @param \stdClass $course Course.
     * @return string Error code of the exception.
     */
    private function post_target(\stdClass $course): string {
        global $CFG, $DB, $PAGE;
        $PAGE = new \moodle_page();
        $_POST = [
            'action' => 'target',
            'courseid' => $course->id,
            'targetdate' => '2026-12-17',
            'sesskey' => sesskey(),
        ];
        try {
            require(__DIR__ . '/../../preferences.php');
        } catch (\moodle_exception $e) {
            return $e->errorcode;
        }
        $this->fail('preferences.php did not end with an exception.');
    }

    /**
     * No target date can be set while the feature is switched off in the course (QA-N0.1.0-015).
     */
    public function test_set_target_refused_when_feature_off(): void {
        $course = $this->create_course();
        $this->create_page($course, 'First');
        $this->setUser($this->create_learner([$course]));

        compat::override_for_testing(['feature:' . hook_callbacks::FEATURE => false]);
        $this->assertSame('targetinvalid', $this->post_target($course));
        $this->assertNull(goals::get_target((int) $course->id));

        // Control: with the feature on the same request stores the date and reaches the redirect.
        compat::override_for_testing(['feature:' . hook_callbacks::FEATURE => true]);
        $this->assertSame('redirecterrordetected', $this->post_target($course));
        $this->assertNotNull(goals::get_target((int) $course->id));
    }

    /**
     * Privacy export, deletion and uninstallation include the preferences per course, and only those of the block.
     */
    public function test_privacy_and_delete(): void {
        global $DB;
        writer::reset();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        foreach ([$user, $other] as $person) {
            $this->setUser($person);
            goals::set_target(5, '2026-12-17', 3);
            goals::claim_milestone(5, 50);
            set_user_preference('blockxltqnext_target_5', 1);
        }

        provider::export_user_preferences((int) $user->id);
        $exported = writer::with_context(\context_system::instance())->get_user_preferences('block_ltqnext');
        $this->assertEquals(50, $exported->{goals::MILESTONE . '5'}->value);
        $this->assertObjectHasProperty(goals::TARGET . '5', $exported);
        writer::reset();

        preferences::delete_for_user((int) $user->id);
        $this->assertSame([], preferences::get_stored((int) $user->id));
        $this->assertCount(2, preferences::get_stored((int) $other->id));

        preferences::delete_all();
        $this->assertSame([], preferences::get_stored((int) $other->id));
        // The underscores of the prefixes are escaped: the look-alike preferences of both persons stay in the database.
        $this->assertSame(2, $DB->count_records('user_preferences', ['name' => 'blockxltqnext_target_5']));
    }
}
