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

namespace local_ltqteamview\api;

use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/teamview_testcase.php');

/**
 * Tests of the derivation of line managers (US-E16-014 AK1).
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(relations::class)]
final class relations_test extends teamview_testcase {
    /**
     * Columns of the account the profile field can refer to.
     *
     * @return array
     */
    public static function column_provider(): array {
        return [
            'user name' => ['username', 'boss'],
            'ID number' => ['idnumber', 'M-100'],
            'e-mail address' => ['email', 'Boss@Example.com'],
        ];
    }

    /**
     * The value of the profile field names the line manager through each column, without case.
     *
     * @param string $column Matching column.
     * @param string $value Value of the profile field.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('column_provider')]
    public function test_derive_by_column(string $column, string $value): void {
        $this->lock_user_fields(['idnumber']);
        set_config('managermatch', $column, 'local_ltqteamview');
        $manager = $this->getDataGenerator()->create_user(['username' => 'boss', 'idnumber' => 'M-100',
            'email' => 'boss@example.com']);
        $user = $this->getDataGenerator()->create_user();
        $this->set_manager_value((int) $user->id, $value);

        $this->assertSame(['added' => [(int) $manager->id], 'removed' => []], relations::derive((int) $user->id));
        $this->assertSame([(int) $manager->id], $this->assignments((int) $user->id));
        $this->assertSame([(int) $manager->id], relations::managers_of((int) $user->id));
        $this->assertSame([(int) $user->id], relations::members_of((int) $manager->id));
        $this->assertTrue(relations::is_member((int) $manager->id, (int) $user->id));
    }

    /**
     * An ambiguous value, the own account, a suspended or unknown line manager give no assignment.
     */
    public function test_no_assignment_without_unique_active_manager(): void {
        global $CFG;
        $CFG->allowaccountssameemail = 1;
        $generator = $this->getDataGenerator();
        $user = $generator->create_user(['username' => 'self']);
        $suspended = $generator->create_user(['username' => 'gone', 'suspended' => 1]);
        $this->assertSame(1, (int) $suspended->suspended);
        foreach (['self', 'gone', 'nobody', ''] as $value) {
            $this->set_manager_value((int) $user->id, $value);
            $this->assertSame(['added' => [], 'removed' => []], relations::derive((int) $user->id), $value);
            $this->assertSame([], $this->assignments((int) $user->id), $value);
        }
        $CFG->allowaccountssameemail = 0;
        $generator->create_user(['email' => 'twice@example.com', 'username' => 'a1']);
        $generator->create_user(['email' => 'twice@example.com', 'username' => 'a2']);
        set_config('managermatch', 'email', 'local_ltqteamview');
        $this->set_manager_value((int) $user->id, 'twice@example.com');
        relations::derive((int) $user->id);
        $this->assertSame([], $this->assignments((int) $user->id));
    }

    /**
     * A changed value replaces the old assignment in the same run; manual assignments stay.
     */
    public function test_change_replaces_in_same_run(): void {
        $generator = $this->getDataGenerator();
        $old = $generator->create_user(['username' => 'old']);
        $new = $generator->create_user(['username' => 'new']);
        $manual = $generator->create_user(['username' => 'manual']);
        $user = $generator->create_user();
        $this->assign_manually((int) $manual->id, (int) $user->id);
        $this->set_manager_value((int) $user->id, 'old');
        relations::derive((int) $user->id);
        $this->assertSame([(int) $old->id], $this->assignments((int) $user->id));

        $this->set_manager_value((int) $user->id, 'new');
        $sink = $this->redirectEvents();
        $result = relations::derive((int) $user->id);
        $events = array_map(fn($event) => get_class($event), $sink->get_events());
        $sink->close();
        $this->assertSame(['added' => [(int) $new->id], 'removed' => [(int) $old->id]], $result);
        $this->assertSame([(int) $new->id], $this->assignments((int) $user->id));
        $this->assertSame([(int) $manual->id], $this->assignments((int) $user->id, false));
        $this->assertContains(\core\event\role_assigned::class, $events);
        $this->assertContains(\core\event\role_unassigned::class, $events);
        $managers = relations::managers_of((int) $user->id);
        sort($managers);
        $this->assertSame([(int) $new->id, (int) $manual->id], $managers);

        $this->set_manager_value((int) $user->id, '');
        relations::derive((int) $user->id);
        $this->assertSame([], $this->assignments((int) $user->id));
        $this->assertSame([(int) $manual->id], $this->assignments((int) $user->id, false));
    }

    /**
     * An unlocked profile field or an unsafe column removes the derived assignments (regression of QA-K0.1.0-001);
     * manual assignments stay.
     */
    public function test_unsafe_source_removes_derived(): void {
        global $CFG, $DB;
        [$manager, [$member]] = $this->create_team(1, ['username' => 'boss', 'idnumber' => 'M-1', 'email' => 'b@example.com']);
        $this->assign_manually((int) $manager->id, (int) $member->id);
        $this->assertSame('', relations::source_problem());

        $DB->set_field('user_info_field', 'locked', 0, ['shortname' => self::FIELD]);
        $this->assertSame('fieldunlocked', relations::source_problem());
        relations::derive((int) $member->id);
        $this->assertSame([], $this->assignments((int) $member->id));
        $this->assertSame([(int) $manager->id], $this->assignments((int) $member->id, false));

        $DB->set_field('user_info_field', 'locked', 1, ['shortname' => self::FIELD]);
        relations::derive((int) $member->id);
        $this->assertSame([(int) $manager->id], $this->assignments((int) $member->id));

        $this->lock_user_fields(['idnumber'], 'unlocked');
        set_config('managermatch', 'idnumber', 'local_ltqteamview');
        $this->set_manager_value((int) $member->id, 'M-1');
        $this->assertSame('matchunsafe', relations::source_problem());
        relations::derive((int) $member->id);
        $this->assertSame([], $this->assignments((int) $member->id));

        set_config('managermatch', 'email', 'local_ltqteamview');
        $this->set_manager_value((int) $member->id, 'b@example.com');
        $CFG->allowaccountssameemail = 1;
        $this->assertSame('matchunsafe', relations::source_problem());
        $CFG->allowaccountssameemail = 0;
        relations::derive((int) $member->id);
        $this->assertSame([(int) $manager->id], $this->assignments((int) $member->id));

        set_config('managerfield', '', 'local_ltqteamview');
        $this->assertSame('nofield', relations::source_problem());
        set_config('managerroleid', 0, 'local_ltqteamview');
        $this->assertSame('norole', relations::source_problem());
        $this->assertSame([], relations::managers_of((int) $member->id));
        $this->assertSame([], relations::members_of((int) $manager->id));
    }

    /**
     * A second run changes nothing: no write, no event.
     */
    public function test_idempotent(): void {
        [, [$member]] = $this->create_team(1);
        $sink = $this->redirectEvents();
        $this->assertSame(['added' => [], 'removed' => []], relations::derive((int) $member->id));
        $stats = relations::derive_all();
        $this->assertSame(0, $sink->count());
        $sink->close();
        $this->assertSame(0, $stats['added'] + $stats['removed']);
        $this->assertTrue($stats['complete']);
    }

    /**
     * The derivation of all persons gives the same result as the derivation per person and lists unresolved values.
     */
    public function test_derive_all(): void {
        $generator = $this->getDataGenerator();
        $boss = $generator->create_user(['username' => 'boss']);
        $other = $generator->create_user(['username' => 'other']);
        $a = $generator->create_user();
        $b = $generator->create_user();
        $c = $generator->create_user();
        $this->set_manager_value((int) $a->id, 'BOSS');
        $this->set_manager_value((int) $b->id, 'boss');
        $this->set_manager_value((int) $c->id, 'unknown');
        relations::derive((int) $c->id);
        role_assign(relations::role_id(), (int) $other->id, \context_user::instance((int) $c->id)->id, relations::COMPONENT);

        $targets = relations::targets();
        $this->assertSame([(int) $c->id], $targets['unresolved']);
        $stats = relations::derive_all();
        $this->assertSame(2, $stats['added']);
        $this->assertSame(1, $stats['removed']);
        $this->assertSame([(int) $boss->id], $this->assignments((int) $a->id));
        $this->assertSame([(int) $boss->id], $this->assignments((int) $b->id));
        $this->assertSame([], $this->assignments((int) $c->id));
        $members = relations::members_of((int) $boss->id);
        sort($members);
        $this->assertSame([(int) $a->id, (int) $b->id], $members);
        $this->assertSame(2, relations::count_assignments(true));
        $this->assertSame(0, relations::count_assignments(false));
    }

    /**
     * A new account with the user name of a deleted line manager does not inherit the team (regression of
     * QA-TV0.1.0-001, Review A S-01); an import that names the new account releases the value. Values that no profile
     * field names are not remembered and are pruned by the synchronisation.
     */
    public function test_reuse_after_deletion(): void {
        global $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        $this->lock_user_fields(['idnumber']);
        [$old, $members] = $this->create_team(3, ['username' => 'mmueller', 'idnumber' => 'M-1']);
        $this->assertCount(3, relations::members_of((int) $old->id));
        $unreferenced = $this->getDataGenerator()->create_user(['username' => 'nobodysboss']);
        delete_user($unreferenced);
        $this->assertSame([], relations::retired_values());

        delete_user($old);
        $this->assertSame(['username:mmueller'], array_keys(relations::retired_values()));
        $new = $this->getDataGenerator()->create_user(['username' => 'mmueller', 'idnumber' => 'M-2']);
        $stats = relations::derive_all();
        $this->assertSame(0, $stats['added']);
        $this->assertSame([], relations::members_of((int) $new->id));
        $this->assertSame(0, relations::resolve('mmueller', (int) $members[0]->id));
        $this->assertSame((int) $new->id, relations::resolve('mmueller', (int) $members[0]->id, true));
        $this->assertCount(3, relations::targets()['unresolved']);
        relations::derive((int) $members[0]->id);
        $this->assertSame([], $this->assignments((int) $members[0]->id));

        // The administration names the new account explicitly.
        $this->enable(\local_ltqteamview\local\compat::FEATURE_RELATIONS);
        $csv = "personalnummer;personalnummer_fuehrungskraft\n";
        foreach ($members as $index => $member) {
            $this->update_user((object) ['id' => $member->id, 'idnumber' => 'E-' . $index]);
            $csv .= 'E-' . $index . ";M-2\n";
        }
        $parsed = \local_ltqteamview\local\importer::parse($csv, 'UTF-8', 'semicolon');
        $report = \local_ltqteamview\local\importer::process($parsed['rows'], true);
        $this->assertSame([], $report['errors']);
        $this->assertSame(3, $report['created']);
        $this->assertSame([], relations::retired_values());
        $this->assertCount(3, relations::members_of((int) $new->id));

        // A value that no profile field names any longer is forgotten.
        delete_user($new);
        $this->assertCount(1, relations::retired_values());
        foreach ($members as $member) {
            $this->set_manager_value((int) $member->id, '');
        }
        relations::derive_all();
        $this->assertSame([], relations::retired_values());
    }

    /**
     * With self registration a value that names no account could be claimed by a new account: the user name is then
     * not a safe column (QA-TV0.1.0-001, Review A S-01).
     */
    public function test_user_name_unsafe_with_self_registration(): void {
        global $CFG;
        [, [$member]] = $this->create_team(1);
        $CFG->registerauth = 'email';
        $this->assertSame('matchunsafe', relations::source_problem());
        relations::derive((int) $member->id);
        $this->assertSame([], $this->assignments((int) $member->id));
        $CFG->registerauth = '';
        $this->assertSame('', relations::source_problem());
    }

    /**
     * visible_members_of() and visible_managers_of() leave out persons in whose user context the line manager holds
     * no viewmember, as the team view does; local_ltqcompliance delegates to them (QA-K0.1.1-001).
     */
    public function test_visible_members_and_managers(): void {
        [$manager, [$a, $b]] = $this->create_team(2);
        $this->assertSame([(int) $a->id, (int) $b->id], relations::visible_members_of((int) $manager->id));
        assign_capability(
            'local/ltqteamview:viewmember',
            CAP_PROHIBIT,
            relations::role_id(),
            \context_user::instance($b->id),
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertCount(2, relations::members_of((int) $manager->id));
        $this->assertSame([(int) $a->id], relations::visible_members_of((int) $manager->id));
        $this->assertSame([(int) $manager->id], relations::visible_managers_of((int) $a->id));
        $this->assertSame([(int) $manager->id], relations::managers_of((int) $b->id));
        $this->assertSame([], relations::visible_managers_of((int) $b->id));
        $this->assertFalse(\local_ltqteamview\local\access::is_visible_member((int) $manager->id, (int) $b->id));
        $this->assertSame([(int) $a->id], array_column(
            \local_ltqteamview\local\status::team((int) $manager->id, self::START)['members'],
            'userid'
        ));
    }

    /**
     * Switching the key relations off removes the derived assignments at once and in the scheduled task; manual
     * assignments stay (regression of QA-TV0.1.0-002, Review A S-02).
     */
    public function test_relations_off_removes_derived(): void {
        $compat = \local_ltqteamview\local\compat::class;
        $this->enable($compat::FEATURE_RELATIONS);
        [$manager, [$a, $b]] = $this->create_team(2);
        $this->assign_manually((int) $manager->id, (int) $a->id);
        $this->disable($compat::FEATURE_RELATIONS);
        $this->assertSame([], $this->assignments((int) $a->id));
        $this->assertSame([], $this->assignments((int) $b->id));
        $this->assertSame([(int) $manager->id], $this->assignments((int) $a->id, false));
        $this->assertSame([(int) $a->id], relations::members_of((int) $manager->id));

        // Backstop: derived assignments made while the key is off are removed by the scheduled task.
        relations::derive((int) $b->id);
        $this->assertSame([(int) $manager->id], $this->assignments((int) $b->id));
        $this->expectOutputRegex('/relations off, revoked: 0, derived removed: 1/');
        (new \local_ltqteamview\task\sync_relations())->execute();
        $this->assertSame([], $this->assignments((int) $b->id));
    }

    /**
     * A run stopped at the time limit continues after the last person in the next run (regression of
     * QA-TV0.1.0-014, Review B F-06).
     */
    public function test_time_limit_continues(): void {
        $this->mock_clock_with_incrementing(self::START);
        $boss = $this->getDataGenerator()->create_user(['username' => 'boss']);
        $persons = [];
        for ($i = 0; $i < 4; $i++) {
            $person = $this->getDataGenerator()->create_user();
            $this->set_manager_value((int) $person->id, 'boss');
            $persons[] = (int) $person->id;
        }
        // The clock advances by one second per call: a limit of 3 seconds stops after two persons.
        $first = relations::derive_all(3);
        $this->assertFalse($first['complete']);
        $this->assertSame(2, $first['persons']);
        $this->assertSame(4, $first['total']);
        $this->assertSame([(int) $boss->id], $this->assignments($persons[1]));
        $this->assertSame([], $this->assignments($persons[2]));
        $second = relations::derive_all(3);
        $this->assertSame(2, $second['added']);
        $this->assertSame([(int) $boss->id], $this->assignments($persons[3]));
        $progress = [];
        $third = relations::derive_all(0, function (int $done, int $total) use (&$progress): void {
            $progress[] = [$done, $total];
        });
        $this->assertTrue($third['complete']);
        $this->assertSame(0, $third['added']);
        $this->assertFalse(get_config('local_ltqteamview', 'synccursor'));
        $this->assertSame([], $progress);
    }
}
