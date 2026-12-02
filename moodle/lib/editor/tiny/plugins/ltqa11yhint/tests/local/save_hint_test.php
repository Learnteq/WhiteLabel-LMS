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

namespace tiny_ltqa11yhint\local;

/**
 * Tests of the hint after saving: transferred numbers, conditions and the notification of the core.
 *
 * @package    tiny_ltqa11yhint
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(save_hint::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class save_hint_test extends \advanced_testcase {
    /**
     * Reset the database, the notifications and the overrides of the feature detection.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(null);
        \core\notification::fetch();
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Submitted data of a form with one or two editors.
     *
     * @param array $counts Number of issues per editor id.
     * @param int $contextid Context id of the editor.
     * @return \stdClass
     */
    private function submission(array $counts, int $contextid = 0): \stdClass {
        return (object) [
            'sesskey' => sesskey(),
            'submitbutton' => 'Save changes',
            save_hint::FIELD => $counts,
            save_hint::FIELD_CONTEXT => (string) $contextid,
        ];
    }

    /**
     * Messages of the queued notifications, emptying the queue.
     *
     * @return array
     */
    private function fetch_messages(): array {
        return array_map(fn($notification) => $notification->get_message(), \core\notification::fetch());
    }

    /**
     * The numbers of all editors of a form are added; negative, non numeric and huge values are limited.
     */
    public function test_total(): void {
        $this->assertSame(0, save_hint::total([]));
        $this->assertSame(5, save_hint::total(['id_a' => 2, 'id_b' => '3']));
        $this->assertSame(1, save_hint::total([-4, 'x', 1]));
        $this->assertSame(save_hint::MAX, save_hint::total([save_hint::MAX, save_hint::MAX]));
    }

    /**
     * Unknown or missing context ids fall back to the system context.
     */
    public function test_context(): void {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $this->assertSame((int) $context->id, (int) save_hint::context((int) $context->id)->id);
        $this->assertSame((int) \context_system::instance()->id, (int) save_hint::context(0)->id);
        $this->assertSame((int) \context_system::instance()->id, (int) save_hint::context(999999)->id);
    }

    /**
     * A submission with issues queues one warning with the number; the content is never part of it.
     */
    public function test_queue_notification(): void {
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $context = \context_course::instance($course->id);
        $data = $this->submission(['id_summary_editor' => 2, 'id_intro_editor' => 1], (int) $context->id);

        $this->assertTrue(save_hint::queue_from_data($data, true));
        $notifications = \core\notification::fetch();
        $this->assertCount(1, $notifications);
        $this->assertSame(\core\notification::WARNING, $notifications[0]->get_message_type());
        $this->assertSame(get_string('savehint', 'tiny_ltqa11yhint', 3), $notifications[0]->get_message());
    }

    /**
     * No notification without issues, without valid session key, for the cancel button, without the field, for
     * guests and for manipulated values.
     */
    public function test_no_notification(): void {
        $this->setAdminUser();
        $this->assertFalse(save_hint::queue_from_data($this->submission(['id_a' => 0]), true));
        $this->assertFalse(save_hint::queue_from_data($this->submission(['id_a' => 2]), false));
        $cancel = $this->submission(['id_a' => 2]);
        $cancel->cancel = 'Cancel';
        $this->assertFalse(save_hint::queue_from_data($cancel, true));
        $this->assertFalse(save_hint::queue_from_data((object) ['sesskey' => sesskey()], true));
        $this->assertFalse(save_hint::queue_from_data((object) [save_hint::FIELD => '7'], true));
        $nested = $this->submission(['id_a' => ['x' => 5]]);
        $this->assertFalse(save_hint::queue_from_data($nested, true));
        $context = $this->submission(['id_a' => 1]);
        $context->{save_hint::FIELD_CONTEXT} = ['1'];
        $this->assertTrue(save_hint::queue_from_data($context, true));
        $this->assertCount(1, $this->fetch_messages());

        $this->setGuestUser();
        $this->assertFalse(save_hint::queue_from_data($this->submission(['id_a' => 2]), true));
        $this->setUser(null);
        $this->assertFalse(save_hint::queue_from_data($this->submission(['id_a' => 2]), true));
        $this->assertSame([], $this->fetch_messages());
    }

    /**
     * The hint follows the feature key in the context of the editor and the preference "Do not show again".
     */
    public function test_flag_and_preference(): void {
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);
        $other = $this->getDataGenerator()->create_course();

        \local_ltqconsole\api\features::set_state(
            hook_callbacks::FEATURE_SAVEHINT,
            \context_coursecat::instance($category->id),
            false
        );
        $this->assertFalse(save_hint::applies($context, 2));
        $this->assertFalse(save_hint::queue_from_data($this->submission(['id_a' => 1], (int) $context->id), true));
        $othercontext = \context_course::instance($other->id);
        $this->assertTrue(save_hint::queue_from_data($this->submission(['id_a' => 1], (int) $othercontext->id), true));
        $this->fetch_messages();

        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, $othercontext, false);
        $this->assertFalse(save_hint::applies($othercontext, 2));

        preferences::set_dismissed(true);
        $this->assertFalse(save_hint::queue_from_data($this->submission(['id_a' => 1]), true));
        preferences::set_dismissed(false);
        $this->assertTrue(save_hint::queue_from_data($this->submission(['id_a' => 1]), true));
        $this->assertCount(1, $this->fetch_messages());
    }

    /**
     * The hook callback never fails a request: on the command line nothing is queued and no exception escapes.
     */
    public function test_hook_callback(): void {
        $this->setAdminUser();
        $callbacks = \core\di::get(\core\hook\manager::class)->get_callbacks_for_hook(\core\hook\after_config::class);
        $this->assertContains('tiny_ltqa11yhint', array_column($callbacks, 'component'));
        $this->assertFalse(save_hint::queue_from_request());
        hook_callbacks::after_config(new \core\hook\after_config());
        $this->assertSame([], $this->fetch_messages());
    }
}
