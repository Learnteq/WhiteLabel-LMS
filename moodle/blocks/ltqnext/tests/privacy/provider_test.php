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

namespace block_ltqnext\privacy;

use block_ltqnext\local\preferences;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests of the privacy provider (pattern P1: preferences exported and deleted).
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(preferences::class)]
final class provider_test extends provider_testcase {
    /**
     * Reset after each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Person with both preferences set.
     *
     * @return \stdClass
     */
    private function user_with_preferences(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set_collapsed(true);
        preferences::set_count(5);
        return $user;
    }

    /**
     * The metadata name both preferences and the read subsystems.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('block_ltqnext'));
        $names = array_map(fn($item) => $item->get_name(), $collection->get_collection());
        $this->assertContains(preferences::COLLAPSED, $names);
        $this->assertContains(preferences::COUNT, $names);
        $this->assertContains('core_completion', $names);
        $this->assertContains('core_cache', $names);
    }

    /**
     * The preferences are exported with their values.
     */
    public function test_export_preferences(): void {
        $user = $this->user_with_preferences();
        provider::export_user_preferences((int) $user->id);
        $writer = writer::with_context(\context_system::instance());
        $this->assertTrue($writer->has_any_data());
        $exported = $writer->get_user_preferences('block_ltqnext');
        $this->assertSame(get_string('yes'), $exported->{preferences::COLLAPSED}->value);
        $this->assertEquals(5, $exported->{preferences::COUNT}->value);

        $other = $this->getDataGenerator()->create_user();
        writer::reset();
        provider::export_user_preferences((int) $other->id);
        $this->assertFalse(writer::with_context(\context_system::instance())->has_any_data());
    }

    /**
     * Contexts and persons: the user context of persons with preferences.
     */
    public function test_contexts_and_users(): void {
        $user = $this->user_with_preferences();
        $other = $this->getDataGenerator()->create_user();
        $usercontext = \context_user::instance($user->id);
        $contextids = provider::get_contexts_for_userid((int) $user->id)->get_contextids();
        $this->assertSame([(int) $usercontext->id], array_map('intval', $contextids));
        $this->assertSame([], provider::get_contexts_for_userid((int) $other->id)->get_contextids());

        $userlist = new userlist($usercontext, 'block_ltqnext');
        provider::get_users_in_context($userlist);
        $this->assertSame([(int) $user->id], array_map('intval', $userlist->get_userids()));
        $userlist = new userlist(\context_system::instance(), 'block_ltqnext');
        provider::get_users_in_context($userlist);
        $this->assertSame([], $userlist->get_userids());
    }

    /**
     * Deleting for a person removes the preferences of that person only.
     */
    public function test_delete_for_user(): void {
        $user = $this->user_with_preferences();
        $other = $this->user_with_preferences();
        $contextlist = new approved_contextlist($user, 'block_ltqnext', [\context_user::instance($user->id)->id]);
        provider::delete_data_for_user($contextlist);
        $this->assertSame([], preferences::get_stored((int) $user->id));
        $this->assertCount(2, preferences::get_stored((int) $other->id));
    }

    /**
     * Deleting in a user context and for a list of persons.
     */
    public function test_delete_in_context_and_for_users(): void {
        $user = $this->user_with_preferences();
        $other = $this->user_with_preferences();
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertCount(2, preferences::get_stored((int) $user->id));
        provider::delete_data_for_all_users_in_context(\context_user::instance($user->id));
        $this->assertSame([], preferences::get_stored((int) $user->id));

        $userlist = new approved_userlist(\context_user::instance($other->id), 'block_ltqnext', [(int) $user->id]);
        provider::delete_data_for_users($userlist);
        $this->assertCount(2, preferences::get_stored((int) $other->id));
        $userlist = new approved_userlist(\context_user::instance($other->id), 'block_ltqnext', [(int) $other->id]);
        provider::delete_data_for_users($userlist);
        $this->assertSame([], preferences::get_stored((int) $other->id));
    }

    /**
     * Invalid preference values are rejected or ignored.
     */
    public function test_preference_values(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame(preferences::DEFAULT_COUNT, preferences::get_count());
        $this->assertFalse(preferences::is_collapsed());
        set_user_preference(preferences::COUNT, 7);
        $this->assertSame(preferences::DEFAULT_COUNT, preferences::get_count());
        $this->expectException(\invalid_parameter_exception::class);
        preferences::set_count(7);
    }
}
