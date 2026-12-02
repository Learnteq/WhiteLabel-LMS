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

namespace local_ltqfeedback\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_ltqfeedback\local\seen;

/**
 * Tests of the privacy provider (pattern P1: one user preference).
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /**
     * The metadata name the preference and the read subsystems.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ltqfeedback'));
        $names = array_map(fn($item) => $item->get_name(), $collection->get_collection());
        $this->assertContains(seen::PREFERENCE, $names);
        $this->assertContains('core_grades', $names);
        $this->assertContains('assignfeedback', $names);
    }

    /**
     * The preference is exported, found in the user context and deleted.
     */
    public function test_export_and_delete(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->assertSame([], provider::get_contexts_for_userid((int) $user->id)->get_contextids());

        seen::set((int) $user->id, 1796630400);
        seen::set((int) $other->id, 1796630400);
        $context = \context_user::instance($user->id);
        $this->assertSame([(int) $context->id], array_map('intval', provider::get_contexts_for_userid((int) $user->id)
            ->get_contextids()));
        $userlist = new userlist($context, 'local_ltqfeedback');
        provider::get_users_in_context($userlist);
        $this->assertSame([(int) $user->id], array_map('intval', $userlist->get_userids()));

        provider::export_user_preferences((int) $user->id);
        $writer = writer::with_context(\context_system::instance());
        $preferences = $writer->get_user_preferences('local_ltqfeedback');
        $this->assertObjectHasProperty(seen::PREFERENCE, $preferences);

        provider::delete_data_for_user(new approved_contextlist($user, 'local_ltqfeedback', [$context->id]));
        $this->assertNull(seen::get((int) $user->id));
        $this->assertNotNull(seen::get((int) $other->id));

        $othercontext = \context_user::instance($other->id);
        provider::delete_data_for_users(new approved_userlist($othercontext, 'local_ltqfeedback', [(int) $other->id]));
        $this->assertNull(seen::get((int) $other->id));

        seen::set((int) $user->id, 1796630400);
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertNotNull(seen::get((int) $user->id));
        provider::delete_data_for_all_users_in_context($context);
        $this->assertNull(seen::get((int) $user->id));
    }
}
