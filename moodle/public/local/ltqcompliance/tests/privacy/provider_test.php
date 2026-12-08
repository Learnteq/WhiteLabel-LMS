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

namespace local_ltqcompliance\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\notifier;
use local_ltqcompliance\local\sync;
use local_ltqcompliance\tests\compliance_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/compliance_testcase.php');

/**
 * Tests of the Privacy API.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcompliance\local\privacy_helper::class)]
final class provider_test extends compliance_testcase {
    /**
     * Two learners with assignments, a reminder and a manual extension by the administrator.
     *
     * @return array Learner, other learner and assignment of the learner.
     */
    private function setup_data(): array {
        global $USER;
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $other = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $sink = $this->redirectMessages();
        notifier::send_reminders(self::START + 17 * DAYSECS);
        $sink->close();
        $asg = assignment::latest((int) $rule->id, (int) $user->id);
        assignment::extend($asg, self::START + 50 * DAYSECS, 'Parental leave', (int) $USER->id);
        return [$user, $other, $asg];
    }

    /**
     * Metadata names all tables and the used subsystems.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('local_ltqcompliance'))->get_collection();
        $names = array_map(fn($item) => $item->get_name(), $items);
        foreach (
            ['local_ltqcompliance_asg', 'local_ltqcompliance_hist', 'local_ltqcompliance_notice',
                'local_ltqcompliance_rule', 'core_message', 'core_enrol'] as $name
        ) {
            $this->assertContains($name, $names);
        }
    }

    /**
     * Contexts, persons and export with history, notifications and the reason of the extension.
     */
    public function test_contexts_and_export(): void {
        global $USER;
        [$user, $other] = $this->setup_data();
        $system = \context_system::instance();
        $contexts = fn(int $userid): array => array_map(
            'intval',
            provider::get_contexts_for_userid($userid)->get_contextids()
        );
        $this->assertSame([(int) $system->id], $contexts((int) $user->id));
        $this->assertSame([(int) $system->id], $contexts((int) $USER->id));
        $nobody = $this->getDataGenerator()->create_user();
        $this->assertSame([], $contexts((int) $nobody->id));

        $userlist = new userlist($system, 'local_ltqcompliance');
        provider::get_users_in_context($userlist);
        $ids = $userlist->get_userids();
        sort($ids);
        $expected = [(int) $USER->id, (int) $user->id, (int) $other->id];
        sort($expected);
        $this->assertSame($expected, array_map('intval', $ids));

        writer::reset();
        provider::export_user_data(new approved_contextlist($user, 'local_ltqcompliance', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqcompliance')]);
        $this->assertCount(1, $data->assignments);
        $this->assertSame('Hazardous substances', $data->assignments[0]['training']);
        $this->assertCount(2, $data->assignments[0]['history']);
        $this->assertSame('Parental leave', $data->assignments[0]['history'][1]['note']);
        $this->assertCount(1, $data->assignments[0]['notifications']);
    }

    /**
     * The export names escalations about the person with level, day and kind of recipient, but never the recipient
     * (QA-K0.1.0-005).
     */
    public function test_export_names_escalations_without_recipient(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $this->create_profile_field('manager');
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'manager', 'local_ltqcompliance');
        $manager = $this->getDataGenerator()->create_user(['username' => 'boss']);
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $orphan = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->set_profile((int) $user->id, 'manager', 'boss');
        $rule = $this->create_rule((int) $course->id, ['escalation1days' => 3]);
        sync::sync_rule($rule);
        $this->enable_with_approval(\local_ltqcompliance\local\compat::FEATURE_ESCALATION);
        $sink = $this->redirectMessages();
        notifier::send_escalations(self::START + 34 * DAYSECS);
        $sink->close();
        $this->assertTrue($DB->record_exists(assignment::NOTICE_TABLE, ['recipientid' => $manager->id]));

        $system = \context_system::instance();
        writer::reset();
        provider::export_user_data(new approved_contextlist($user, 'local_ltqcompliance', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqcompliance')]);
        $escalations = $data->assignments[0]['escalations'];
        $this->assertCount(1, $escalations);
        $this->assertSame(notifier::KIND_ESCALATION1, $escalations[0]['kind']);
        $this->assertSame(1, $escalations[0]['level']);
        $this->assertSame(3, $escalations[0]['offsetdays']);
        $this->assertSame(get_string('privacy:recipient:manager', 'local_ltqcompliance'), $escalations[0]['recipient']);
        $this->assertStringNotContainsString('boss', json_encode($data));
        $this->assertStringNotContainsString(fullname($manager), json_encode($data, JSON_UNESCAPED_UNICODE));
        $this->assertSame([], $data->assignments[0]['notifications']);

        writer::reset();
        provider::export_user_data(new approved_contextlist($orphan, 'local_ltqcompliance', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_ltqcompliance')]);
        $this->assertSame(
            get_string('privacy:recipient:none', 'local_ltqcompliance'),
            $data->assignments[0]['escalations'][0]['recipient']
        );
    }

    /**
     * Deletion of one person, several persons and the whole context.
     */
    public function test_delete(): void {
        global $DB, $USER;
        [$user, $other, $asg] = $this->setup_data();
        $system = \context_system::instance();
        provider::delete_data_for_user(new approved_contextlist($user, 'local_ltqcompliance', [$system->id]));
        $this->assertFalse($DB->record_exists(assignment::TABLE, ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists(assignment::HIST_TABLE, ['asgid' => $asg->id]));
        $this->assertFalse($DB->record_exists(assignment::NOTICE_TABLE, ['asgid' => $asg->id]));
        $this->assertTrue($DB->record_exists(assignment::TABLE, ['userid' => $other->id]));

        provider::delete_data_for_users(new approved_userlist($system, 'local_ltqcompliance', [(int) $USER->id]));
        $this->assertFalse($DB->record_exists(assignment::HIST_TABLE, ['usermodified' => $USER->id]));
        $this->assertFalse($DB->record_exists('local_ltqcompliance_rule', ['usermodified' => $USER->id]));
        $this->assertTrue($DB->record_exists(assignment::TABLE, ['userid' => $other->id]));

        provider::delete_data_for_all_users_in_context(\context_course::instance(SITEID));
        $this->assertTrue($DB->record_exists(assignment::TABLE, ['userid' => $other->id]));
        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame(0, $DB->count_records(assignment::TABLE));
        $this->assertSame(0, $DB->count_records(assignment::HIST_TABLE));
        $this->assertSame(1, $DB->count_records('local_ltqcompliance_rule'));
    }

    /**
     * The deletion of an account removes the data through the hook before_user_deleted.
     */
    public function test_user_deletion_hook(): void {
        global $DB;
        [$user, $other] = $this->setup_data();
        delete_user($user);
        $this->assertFalse($DB->record_exists(assignment::TABLE, ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists(assignment::TABLE, ['userid' => $other->id]));
    }
}
