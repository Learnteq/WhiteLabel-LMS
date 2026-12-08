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

namespace local_ltqteamview\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use local_ltqteamview\api\relations;
use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/teamview_testcase.php');

/**
 * Tests of the Privacy API: no own data, links to core_role, core_user and core_message.
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends teamview_testcase {
    /**
     * Metadata names the used subsystems.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('local_ltqteamview'))->get_collection();
        $this->assertSame(
            ['core_role', 'core_user', 'profilefield', 'core_message'],
            array_map(fn($item) => $item->get_name(), $items)
        );
        foreach ($items as $item) {
            $this->assertNotEmpty(get_string($item->get_summary(), 'local_ltqteamview'));
        }
        $this->assertTrue((new \core_privacy\manager())->component_is_compliant('local_ltqteamview'));
    }

    /**
     * No own contexts or persons; the derived assignment is exported by core_role and the deletion functions leave it
     * to the core.
     */
    public function test_no_own_data(): void {
        [$manager, [$member]] = $this->create_team(1);
        $this->assertSame([], provider::get_contexts_for_userid((int) $member->id)->get_contextids());
        $this->assertSame([], provider::get_contexts_for_userid((int) $manager->id)->get_contextids());
        $context = \context_user::instance((int) $member->id);
        $userlist = new userlist($context, 'local_ltqteamview');
        provider::get_users_in_context($userlist);
        $this->assertSame([], $userlist->get_userids());
        provider::export_user_data(new approved_contextlist($member, 'local_ltqteamview', [$context->id]));
        provider::delete_data_for_all_users_in_context($context);
        provider::delete_data_for_user(new approved_contextlist($member, 'local_ltqteamview', [$context->id]));
        provider::delete_data_for_users(new approved_userlist($context, 'local_ltqteamview', [(int) $member->id]));
        $this->assertSame([(int) $manager->id], relations::managers_of((int) $member->id));

        $contexts = \core_role\privacy\provider::get_contexts_for_userid((int) $manager->id)->get_contextids();
        $this->assertContains((string) $context->id, array_map('strval', $contexts));
    }

    /**
     * Deleting an account removes the assignments in its user context and those it holds (core behaviour).
     */
    public function test_account_deletion(): void {
        global $DB;
        [$manager, [$member]] = $this->create_team(1);
        $contextid = \context_user::instance((int) $member->id)->id;
        delete_user($member);
        $this->assertFalse($DB->record_exists('role_assignments', ['contextid' => $contextid]));
        $this->assertSame([], relations::members_of((int) $manager->id));
        [, [$other]] = $this->create_team(1, ['username' => 'second']);
        $secondmanager = $DB->get_record('user', ['username' => 'second']);
        delete_user($secondmanager);
        $this->assertSame([], relations::managers_of((int) $other->id));
        $this->assertFalse($DB->record_exists('role_assignments', ['userid' => $secondmanager->id]));
    }
}
