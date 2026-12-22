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

namespace local_ltqconsole\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_ltqconsole\api\features;
use local_ltqconsole\fixture_setup;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/fixture_setup.php');

/**
 * Tests of the privacy provider.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    use fixture_setup;

    /** @var \stdClass First user who switches flags. */
    private \stdClass $user1;

    /** @var \stdClass Second user who switches flags. */
    private \stdClass $user2;

    /** @var \context_course Course context. */
    private \context_course $coursecontext;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->use_fixture_hooks();
        $generator = $this->getDataGenerator();
        $this->user1 = $generator->create_user();
        $this->user2 = $generator->create_user();
        $this->coursecontext = \context_course::instance($generator->create_course()->id);

        $system = \context_system::instance();
        $this->setUser($this->user1);
        features::set_state('local_ltqfixture:reports', $system, false, 'Pilot phase');
        features::record_approval('local_ltqfixture:teamview', $system, 'Works agreement', 'Works council', 'BV-3');
        $this->setUser($this->user2);
        features::set_state('local_ltqfixture:reports', $this->coursecontext, true);
        features::set_state('local_ltqfixture:dashboard', $system, false);
        $this->setUser();
    }

    #[\Override]
    public function tearDown(): void {
        features::reset_caches();
        parent::tearDown();
    }

    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('local_ltqconsole'))->get_collection();
        $this->assertCount(3, $items);
        $this->assertSame(\local_ltqconsole\local\settings_areas::PREFERENCE, $items[2]->get_name());
        $this->assertSame('local_ltqconsole_flag', $items[0]->get_name());
        $this->assertArrayHasKey('usermodified', $items[0]->get_privacy_fields());
        $this->assertSame('local_ltqconsole_approval', $items[1]->get_name());
        $this->assertArrayHasKey('responsible', $items[1]->get_privacy_fields());
        $this->assertArrayHasKey('scope', $items[1]->get_privacy_fields());
        $this->assertArrayHasKey('usermodified', $items[1]->get_privacy_fields());
    }

    public function test_get_contexts_for_userid(): void {
        $contextids = array_map('intval', provider::get_contexts_for_userid($this->user1->id)->get_contextids());
        $this->assertSame([(int) SYSCONTEXTID], $contextids);
        $contextids = array_map('intval', provider::get_contexts_for_userid($this->user2->id)->get_contextids());
        sort($contextids);
        $this->assertSame([(int) SYSCONTEXTID, (int) $this->coursecontext->id], $contextids);
        $other = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($other->id)->get_contextids());
    }

    public function test_export_user_data(): void {
        $system = \context_system::instance();
        $this->export_context_data_for_user($this->user1->id, $system, 'local_ltqconsole');
        $writer = writer::with_context($system);
        $this->assertTrue($writer->has_any_data());
        $data = $writer->get_data([get_string('privacy:path', 'local_ltqconsole')]);
        $this->assertCount(1, $data->flags);
        $this->assertSame('local_ltqfixture:reports', $data->flags[0]->feature);
        $this->assertSame(get_string('stateoff', 'local_ltqconsole'), $data->flags[0]->state);
        $this->assertSame('Pilot phase', $data->flags[0]->reason);
        $this->assertCount(1, $data->approvals);
        $this->assertSame('Works council', $data->approvals[0]->responsible);
        $this->assertSame('', $data->approvals[0]->revokedat);
    }

    public function test_export_while_feature_is_off(): void {
        // Export works independently of the state of the feature (US-E14-005 AK2).
        $this->assertFalse(features::enabled('local_ltqfixture:reports'));
        $this->export_context_data_for_user($this->user2->id, $this->coursecontext, 'local_ltqconsole');
        $data = writer::with_context($this->coursecontext)->get_data([get_string('privacy:path', 'local_ltqconsole')]);
        $this->assertSame(get_string('stateon', 'local_ltqconsole'), $data->flags[0]->state);
        $this->assertSame([], $data->approvals);
    }

    public function test_delete_data_for_user(): void {
        global $DB;
        $system = \context_system::instance();
        $contextlist = new approved_contextlist($this->user1, 'local_ltqconsole', [$system->id]);
        provider::delete_data_for_user($contextlist);

        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['usermodified' => $this->user1->id]));
        $this->assertSame(0, $DB->count_records('local_ltqconsole_approval', ['usermodified' => $this->user1->id]));
        // Flags and approvals stay, the responsible body stays as evidence.
        $this->assertSame(3, $DB->count_records('local_ltqconsole_flag'));
        $approval = $DB->get_record('local_ltqconsole_approval', []);
        $this->assertSame('Works council', $approval->responsible);
        $this->assertSame(0, (int) $approval->usermodified);
        $this->assertSame(2, $DB->count_records('local_ltqconsole_flag', ['usermodified' => $this->user2->id]));
        $this->assertFalse(features::enabled('local_ltqfixture:reports'));
    }

    /**
     * Approvals of an uninstalled component stay as evidence (OP-7.Z18): the person who ran the uninstallation is
     * recorded (QA-C0.1.1-001), the approval is exported with the date of the uninstallation to that person and a
     * deletion request pseudonymises the reference (P5).
     */
    public function test_approvals_after_purge(): void {
        global $DB;
        $system = \context_system::instance();
        $this->setUser($this->user2);
        \local_ltqconsole\api\lifecycle::purge('local_ltqfixture');
        $this->setUser();
        $this->assertSame(0, $DB->count_records('local_ltqconsole_approval', ['usermodified' => $this->user1->id]));
        $this->assertSame(1, $DB->count_records('local_ltqconsole_approval', ['usermodified' => $this->user2->id]));
        $contextids = array_map('intval', provider::get_contexts_for_userid($this->user2->id)->get_contextids());
        $this->assertContains((int) SYSCONTEXTID, $contextids);

        $this->export_context_data_for_user($this->user2->id, $system, 'local_ltqconsole');
        $data = writer::with_context($system)->get_data([get_string('privacy:path', 'local_ltqconsole')]);
        $this->assertCount(1, $data->approvals);
        $this->assertSame('BV-3', $data->approvals[0]->documentref);
        $this->assertNotSame('', $data->approvals[0]->revokedat);

        provider::delete_data_for_user(new approved_contextlist($this->user2, 'local_ltqconsole', [$system->id]));
        $approval = $DB->get_record('local_ltqconsole_approval', []);
        $this->assertSame(0, (int) $approval->usermodified);
        $this->assertSame('Works agreement', $approval->legalbasis);
        $this->assertNotEmpty($approval->revokedat);
    }

    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame(0, $DB->count_records_select(
            'local_ltqconsole_flag',
            'contextid = ? AND usermodified > 0',
            [SYSCONTEXTID],
        ));
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['usermodified' => $this->user2->id]));
        $this->assertSame(0, $DB->count_records_select('local_ltqconsole_approval', 'usermodified > 0'));
        $this->assertSame(3, $DB->count_records('local_ltqconsole_flag'));
    }

    public function test_get_users_in_context(): void {
        $userlist = new userlist(\context_system::instance(), 'local_ltqconsole');
        provider::get_users_in_context($userlist);
        $userids = array_map('intval', $userlist->get_userids());
        sort($userids);
        $this->assertSame([(int) $this->user1->id, (int) $this->user2->id], $userids);

        $userlist = new userlist($this->coursecontext, 'local_ltqconsole');
        provider::get_users_in_context($userlist);
        $this->assertSame([(int) $this->user2->id], array_map('intval', $userlist->get_userids()));
    }

    public function test_delete_data_for_users(): void {
        global $DB;
        $userlist = new approved_userlist(\context_system::instance(), 'local_ltqconsole', [$this->user2->id]);
        provider::delete_data_for_users($userlist);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['usermodified' => $this->user1->id]));
        $this->assertSame(0, $DB->count_records_select(
            'local_ltqconsole_flag',
            'contextid = ? AND usermodified = ?',
            [SYSCONTEXTID, $this->user2->id],
        ));
        // The course context is not part of the list.
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['usermodified' => $this->user2->id]));

        provider::delete_data_for_users(new approved_userlist(\context_system::instance(), 'local_ltqconsole', []));
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['usermodified' => $this->user1->id]));
    }
}
