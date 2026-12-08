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

namespace local_ltqcompliance\local;

use local_ltqcompliance\tests\compliance_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/compliance_testcase.php');

/**
 * Tests of the views: own trainings, team matrix and compliance matrix on a key date.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(report::class)]
final class report_test extends compliance_testcase {
    /**
     * Own trainings with deadline, state, validity and evidence of earlier cycles; withdrawn ones are left out.
     */
    public function test_my_assignments(): void {
        $this->set_time(strtotime('2027-01-10 12:00 UTC'));
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id, ['recurmonths' => 12]);
        $other = $this->create_rule((int) $course->id, ['name' => 'Fire safety', 'priority' => 5]);
        sync::sync_rule($rule);
        sync::sync_rule($other);
        $items = report::my_assignments((int) $user->id, compat::now());
        $this->assertCount(2, $items);
        $this->assertSame(assignment::ASSIGNED, $items[0]['status']);
        $this->assertSame('9 February 2027', $items[0]['due']);
        $this->assertFalse($items[0]['hasevidence']);

        $this->complete_course((int) $user->id, (int) $course->id, strtotime('2027-01-15 12:00 UTC'));
        $this->set_time(strtotime('2028-01-16 12:00 UTC'));
        deadlines::process();
        $items = report::my_assignments((int) $user->id, compat::now());
        $byname = array_column($items, null, 'training');
        $item = $byname['Hazardous substances'];
        $this->assertSame(2, $item['cycle']);
        $this->assertSame('Due again', $item['statuslabel']);
        $this->assertTrue($item['hasevidence']);
        $this->assertStringContainsString('15 January 2027', $item['evidence'][0]['text']);
        $this->assertStringContainsString('15 January 2028', $item['evidence'][0]['text']);
        $this->assertTrue($byname['Fire safety']['iscompleted']);

        $this->set_profile_department((int) $user->id, 'Sales');
        sync::sync_rule(rule::get((int) $rule->id));
        $this->assertCount(1, report::my_assignments((int) $user->id, compat::now()));
    }

    /**
     * Change the department of a person.
     *
     * @param int $userid Person.
     * @param string $department Department.
     * @return void
     */
    private function set_profile_department(int $userid, string $department): void {
        global $DB;
        $DB->set_field('user', 'department', $department, ['id' => $userid]);
    }

    /**
     * The team matrix shows the persons with state and deadline; the quota only from the minimum group size.
     */
    public function test_team_matrix(): void {
        [$course] = $this->create_course_with_activity();
        $this->create_profile_field('manager', 'text');
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'manager', 'local_ltqcompliance');
        $manager = $this->getDataGenerator()->create_user(['username' => 'boss']);
        $members = [];
        for ($i = 1; $i <= 3; $i++) {
            $members[$i] = $this->getDataGenerator()->create_user(['department' => 'Laboratory',
                'firstname' => 'Member', 'lastname' => (string) $i]);
            $this->set_profile((int) $members[$i]->id, 'manager', 'boss');
        }
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $this->complete_course((int) $members[1]->id, (int) $course->id, self::START + DAYSECS);
        // The approval of the team view makes state and deadline visible (US-E19-015 AK4).
        compat::override_for_testing(['teamfields' => compat::FIELDS]);
        $matrix = report::team_matrix((int) $manager->id, self::START + 40 * DAYSECS);
        $this->assertSame(3, $matrix['size']);
        $this->assertFalse($matrix['showquota']);
        $this->assertSame([['name' => 'Hazardous substances']], $matrix['columns']);
        $this->assertSame(assignment::COMPLETED, $matrix['rows'][0]['cells'][0]['status']);
        $this->assertFalse($matrix['rows'][0]['canremind']);
        $this->assertSame(assignment::OVERDUE, $matrix['rows'][1]['cells'][0]['status']);
        $this->assertTrue($matrix['rows'][1]['canremind']);

        set_config('mingroupsize', 3, 'local_ltqcompliance');
        $matrix = report::team_matrix((int) $manager->id, self::START + 40 * DAYSECS);
        $this->assertTrue($matrix['showquota']);
        $this->assertSame(33, $matrix['quota']);
        $this->assertFalse(report::team_matrix((int) $members[2]->id, self::START)['hasmembers']);
    }

    /**
     * Compliance matrix per unit with suppression of small groups, and the state on a past key date from the
     * history (US-E11-008 AK1, AK2 and AK3).
     */
    public function test_matrix_and_key_date(): void {
        [$course] = $this->create_course_with_activity();
        $lab = [];
        for ($i = 0; $i < 5; $i++) {
            $lab[] = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        }
        $this->getDataGenerator()->create_user(['department' => 'Laboratory', 'institution' => 'Small']);
        $rule = $this->create_rule((int) $course->id, [], [
            (object) ['groupno' => 1, 'source' => 'profile', 'field' => 'department', 'operator' => 'eq',
                'value' => 'Laboratory'],
        ]);
        sync::sync_rule($rule);
        set_config('orgunitfield', 'institution', 'local_ltqcompliance');
        $this->set_time(self::START + DAYSECS);
        $this->complete_course((int) $lab[0]->id, (int) $course->id, self::START + DAYSECS);
        $this->set_time(self::START + 2 * DAYSECS);
        $this->complete_course((int) $lab[1]->id, (int) $course->id, self::START + 2 * DAYSECS);
        $this->set_time(self::START + 40 * DAYSECS);
        deadlines::process();

        $matrix = report::matrix(self::START + 40 * DAYSECS);
        $this->assertCount(2, $matrix['rows']);
        $this->assertSame('(no entry)', $matrix['rows'][0]['unit']);
        $this->assertSame(40, $matrix['rows'][0]['cells'][0]['percent']);
        $this->assertSame(3, $matrix['rows'][0]['cells'][0]['overdue']);
        $this->assertSame('Small', $matrix['rows'][1]['unit']);
        $this->assertTrue($matrix['rows'][1]['cells'][0]['suppressed']);
        $this->assertSame('< 5', $matrix['rows'][1]['cells'][0]['text']);

        $past = report::matrix(self::START + 10 * DAYSECS);
        $this->assertSame(40, $past['rows'][0]['cells'][0]['percent']);
        $this->assertSame(0, $past['rows'][0]['cells'][0]['overdue']);
        $before = report::matrix(self::START + HOURSECS);
        $this->assertSame(0, $before['rows'][0]['cells'][0]['percent']);
        $this->assertFalse(report::matrix(self::START - DAYSECS)['hasrows']);

        [$total, $records] = report::assignments(['status' => assignment::OVERDUE], null, 0, 2);
        $this->assertSame(4, $total);
        $this->assertCount(2, $records);
        [$total] = report::assignments(['status' => assignment::OVERDUE], self::START + 10 * DAYSECS);
        $this->assertSame(0, $total);
        [$total] = report::assignments(['ruleid' => $rule->id], self::START + 10 * DAYSECS);
        $this->assertSame(6, $total);
    }
}
