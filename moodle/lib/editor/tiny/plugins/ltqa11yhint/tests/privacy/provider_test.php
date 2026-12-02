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

namespace tiny_ltqa11yhint\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use tiny_ltqa11yhint\local\preferences;

/**
 * Tests of the privacy provider: the preference "Do not show again" is described, exported and deleted.
 *
 * @package    tiny_ltqa11yhint
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(preferences::class)]
final class provider_test extends provider_testcase {
    /**
     * The metadata names the preference and nothing else.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('tiny_ltqa11yhint'));
        $items = $collection->get_collection();
        $this->assertCount(1, $items);
        $this->assertSame(preferences::DISMISSED, $items[0]->get_name());
    }

    /**
     * The stored preference is exported as yes or no; a person without preference exports nothing.
     */
    public function test_export(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set_dismissed(true);

        provider::export_user_preferences((int) $user->id);
        $writer = writer::with_context(\context_system::instance());
        $exported = $writer->get_user_preferences('tiny_ltqa11yhint');
        $this->assertSame(get_string('yes'), $exported->{preferences::DISMISSED}->value);

        writer::reset();
        provider::export_user_preferences((int) $other->id);
        $this->assertFalse(writer::with_context(\context_system::instance())->has_any_data());
    }

    /**
     * The export also works with the feature key off (ADR-0013, point 6).
     */
    public function test_export_with_flag_off(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set_dismissed(false);
        \local_ltqconsole\api\features::set_state('tiny_ltqa11yhint', \context_system::instance(), false);
        provider::export_user_preferences((int) $user->id);
        $exported = writer::with_context(\context_system::instance())->get_user_preferences('tiny_ltqa11yhint');
        $this->assertSame(get_string('no'), $exported->{preferences::DISMISSED}->value);
    }

    /**
     * Contexts and users: only the user context of persons with a stored preference.
     */
    public function test_contexts_and_users(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set_dismissed(true);

        $contexts = provider::get_contexts_for_userid((int) $user->id)->get_contextids();
        $this->assertSame([(int) \context_user::instance($user->id)->id], array_map('intval', $contexts));
        $this->assertCount(0, provider::get_contexts_for_userid((int) $other->id));

        $userlist = new userlist(\context_user::instance($user->id), 'tiny_ltqa11yhint');
        provider::get_users_in_context($userlist);
        $this->assertSame([(int) $user->id], array_map('intval', $userlist->get_userids()));

        $userlist = new userlist(\context_user::instance($other->id), 'tiny_ltqa11yhint');
        provider::get_users_in_context($userlist);
        $this->assertSame([], $userlist->get_userids());

        $userlist = new userlist(\context_system::instance(), 'tiny_ltqa11yhint');
        provider::get_users_in_context($userlist);
        $this->assertSame([], $userlist->get_userids());
    }

    /**
     * All three ways of deletion remove the preference of the person concerned and only that.
     */
    public function test_delete(): void {
        $this->resetAfterTest();
        $users = [];
        for ($i = 0; $i < 3; $i++) {
            $users[$i] = $this->getDataGenerator()->create_user();
            $this->setUser($users[$i]);
            preferences::set_dismissed(true);
        }
        $this->setUser(null);

        provider::delete_data_for_all_users_in_context(\context_user::instance($users[0]->id));
        $this->assertNull(preferences::get_stored((int) $users[0]->id));
        $this->assertSame(1, preferences::get_stored((int) $users[1]->id));

        $contextlist = new approved_contextlist($users[1], 'tiny_ltqa11yhint', [
            \context_user::instance($users[1]->id)->id,
            \context_system::instance()->id,
        ]);
        provider::delete_data_for_user($contextlist);
        $this->assertNull(preferences::get_stored((int) $users[1]->id));
        $this->assertSame(1, preferences::get_stored((int) $users[2]->id));

        $userlist = new approved_userlist(\context_system::instance(), 'tiny_ltqa11yhint', [(int) $users[2]->id]);
        provider::delete_data_for_users($userlist);
        $this->assertSame(1, preferences::get_stored((int) $users[2]->id));
        $userlist = new approved_userlist(\context_user::instance($users[2]->id), 'tiny_ltqa11yhint', [(int) $users[2]->id]);
        provider::delete_data_for_users($userlist);
        $this->assertNull(preferences::get_stored((int) $users[2]->id));

        provider::delete_data_for_all_users_in_context(\context_system::instance());
        provider::export_user_data(new approved_contextlist($users[0], 'tiny_ltqa11yhint', []));
        $this->assertFalse(writer::with_context(\context_system::instance())->has_any_data());
    }
}
