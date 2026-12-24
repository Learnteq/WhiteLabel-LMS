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

namespace local_ltqcalendar\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_ltqcalendar\local\token;

/**
 * Tests of the privacy provider (pattern P2: one record per person).
 *
 * @package    local_ltqcalendar
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /**
     * The metadata name the table with all of its personal fields.
     */
    public function test_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('local_ltqcalendar'));
        $items = $collection->get_collection();
        $this->assertCount(1, $items);
        $this->assertSame(token::TABLE, $items[0]->get_name());
        $this->assertEqualsCanonicalizing(
            ['userid', 'tokenhash', 'timecreated', 'timelastused'],
            array_keys($items[0]->get_privacy_fields())
        );
    }

    /**
     * The subscription is found in the user context, exported without the hash of the key, and deleted.
     */
    public function test_export_and_delete(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->assertSame([], provider::get_contexts_for_userid((int) $user->id)->get_contextids());

        $key = token::reset((int) $user->id);
        token::reset((int) $other->id);
        $context = \context_user::instance($user->id);
        $this->assertSame([(int) $context->id], array_map('intval', provider::get_contexts_for_userid((int) $user->id)
            ->get_contextids()));
        $userlist = new userlist($context, 'local_ltqcalendar');
        provider::get_users_in_context($userlist);
        $this->assertSame([(int) $user->id], array_map('intval', $userlist->get_userids()));
        $systemlist = new userlist(\context_system::instance(), 'local_ltqcalendar');
        provider::get_users_in_context($systemlist);
        $this->assertSame([], $systemlist->get_userids());

        provider::export_user_data(new approved_contextlist($user, 'local_ltqcalendar', [$context->id]));
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_ltqcalendar')]);
        $this->assertNotEmpty($data->timecreated);
        $this->assertSame('', $data->timelastused);
        $exported = json_encode($data);
        $this->assertStringNotContainsString($key, $exported);
        $this->assertStringNotContainsString(token::hash($key), $exported);

        provider::delete_data_for_user(new approved_contextlist($user, 'local_ltqcalendar', [$context->id]));
        $this->assertNull(token::get((int) $user->id));
        $this->assertNull(token::find($key));
        $this->assertNotNull(token::get((int) $other->id));

        $othercontext = \context_user::instance($other->id);
        provider::delete_data_for_users(new approved_userlist($othercontext, 'local_ltqcalendar', [(int) $user->id]));
        $this->assertNotNull(token::get((int) $other->id));
        provider::delete_data_for_users(new approved_userlist($othercontext, 'local_ltqcalendar', [(int) $other->id]));
        $this->assertNull(token::get((int) $other->id));

        token::reset((int) $user->id);
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertNotNull(token::get((int) $user->id));
        provider::delete_data_for_all_users_in_context($context);
        $this->assertNull(token::get((int) $user->id));
    }
}
