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
 * Tests of the evaluation of conditions and of the rules.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(evaluator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rule::class)]
final class rule_test extends compliance_testcase {
    /**
     * Persons of the evaluation: department, city, profile field location, cohort and role.
     *
     * @return array Persons by key and the cohort and role.
     */
    private function persons(): array {
        $generator = $this->getDataGenerator();
        $this->create_profile_field('location');
        $users = [
            'lab' => $generator->create_user(['department' => 'Laboratory', 'city' => 'Stuttgart']),
            'labber' => $generator->create_user(['department' => 'laboratory', 'city' => 'Berlin']),
            'sales' => $generator->create_user(['department' => 'Sales', 'city' => 'Stuttgart']),
            'none' => $generator->create_user(['department' => '']),
            'suspended' => $generator->create_user(['department' => 'Laboratory', 'suspended' => 1]),
        ];
        $this->set_profile((int) $users['lab']->id, 'location', 'Stuttgart');
        $this->set_profile((int) $users['sales']->id, 'location', 'Munich');
        $cohort = $generator->create_cohort();
        cohort_add_member($cohort->id, $users['sales']->id);
        $roleid = $generator->create_role();
        role_assign($roleid, $users['labber']->id, \context_system::instance());
        return [$users, $cohort, $roleid];
    }

    /**
     * Ids of the matching persons as keys of the list of persons.
     *
     * @param array $users Persons.
     * @param array $conditions Conditions.
     * @param string $matchmode Match mode.
     * @return string[]
     */
    private function matching(array $users, array $conditions, string $matchmode = 'all'): array {
        $ids = evaluator::matching_userids((object) ['matchmode' => $matchmode, 'conditions' => $conditions]);
        $keys = [];
        foreach ($users as $key => $user) {
            if (in_array((int) $user->id, $ids, true)) {
                $keys[] = $key;
            }
        }
        sort($keys);
        return $keys;
    }

    /**
     * Every source and operator, case insensitive, only active accounts (US-E11-001 AK1).
     */
    public function test_conditions_per_criterion(): void {
        [$users, $cohort, $roleid] = $this->persons();
        $cond = fn(array $values) => (object) ($values + ['groupno' => 1, 'operator' => 'eq', 'field' => '', 'value' => '',
            'cohortid' => 0, 'roleid' => 0]);

        $this->assertSame(['lab', 'labber'], $this->matching($users, [$cond(['source' => 'profile', 'field' => 'department',
            'value' => 'LABORATORY'])]));
        $this->assertSame(['none', 'sales'], $this->matching($users, [$cond(['source' => 'profile', 'field' => 'department',
            'operator' => 'neq', 'value' => 'Laboratory'])]));
        $this->assertSame(['labber'], $this->matching($users, [$cond(['source' => 'profile', 'field' => 'department',
            'operator' => 'in', 'value' => 'Sales, laboratory']), $cond(['source' => 'profile', 'field' => 'city',
            'operator' => 'neq', 'value' => 'Stuttgart'])]));
        $this->assertSame(['lab', 'labber', 'sales'], $this->matching($users, [$cond(['source' => 'profile',
            'field' => 'department', 'operator' => 'in', 'value' => 'Sales, laboratory'])]));
        $this->assertSame(['lab', 'labber'], $this->matching($users, [$cond(['source' => 'profile', 'field' => 'department',
            'operator' => 'contains', 'value' => 'bora'])]));
        $this->assertSame(['lab'], $this->matching($users, [$cond(['source' => 'profile',
            'field' => 'profile_field_location', 'value' => 'stuttgart'])]));
        $this->assertSame(['sales'], $this->matching($users, [$cond(['source' => 'cohort', 'cohortid' => $cohort->id])]));
        $this->assertNotContains('sales', $this->matching($users, [$cond(['source' => 'cohort', 'operator' => 'neq',
            'cohortid' => $cohort->id])]));
        $this->assertSame(['labber'], $this->matching($users, [$cond(['source' => 'role', 'roleid' => $roleid])]));
        $this->assertSame([], $this->matching($users, []));
    }

    /**
     * Conditions of a group are combined with AND, groups with AND or OR (US-E11-001 AK1: department and location).
     */
    public function test_groups_and_match_modes(): void {
        [$users, $cohort] = $this->persons();
        $lab = (object) ['groupno' => 1, 'source' => 'profile', 'field' => 'department', 'operator' => 'eq',
            'value' => 'Laboratory'];
        $stuttgart = (object) ['groupno' => 1, 'source' => 'profile', 'field' => 'profile_field_location',
            'operator' => 'eq', 'value' => 'Stuttgart'];
        $this->assertSame(['lab'], $this->matching($users, [$lab, $stuttgart]));
        $incohort = (object) ['groupno' => 2, 'source' => 'cohort', 'operator' => 'eq', 'cohortid' => $cohort->id];
        $this->assertSame(['lab', 'sales'], $this->matching($users, [$lab, $stuttgart, $incohort], 'any'));
        $this->assertSame([], $this->matching($users, [$lab, $stuttgart, $incohort], 'all'));
        $rule = (object) ['matchmode' => 'any', 'conditions' => [$lab, $stuttgart, $incohort]];
        $this->assertSame(2, evaluator::count($rule));
        $this->assertTrue(evaluator::matches($rule, (int) $users['sales']->id));
        $this->assertFalse(evaluator::matches($rule, (int) $users['labber']->id));
        $this->assertFalse(evaluator::matches($rule, (int) $users['suspended']->id));
    }

    /**
     * Validation of rules and conditions.
     */
    public function test_validation(): void {
        [$course] = $this->create_course_with_activity();
        $this->assertSame([], rule::validate($this->rule_data((int) $course->id)));
        $errors = rule::validate($this->rule_data(SITEID, ['name' => ' ', 'duemode' => 'fixed', 'reminderdays' => '7,x',
            'recurmonths' => 200, 'escalation1days' => -1], []));
        foreach (['name', 'courseid', 'duedate', 'reminderdays', 'recurmonths', 'escalation1days', 'conditions'] as $field) {
            $this->assertArrayHasKey($field, $errors, $field);
        }
        $this->assertNotNull(rule::validate_condition((object) ['groupno' => 1, 'source' => 'cohort', 'operator' => 'in',
            'cohortid' => 0]));
        $this->assertNotNull(rule::validate_condition((object) ['groupno' => 1, 'source' => 'profile', 'operator' => 'eq',
            'field' => 'password', 'value' => 'x']));
        $this->assertSame('14,7,1', rule::normalise_reminderdays(' 1, 14,7 ,7'));
        $this->assertNull(rule::normalise_reminderdays(''));
        $this->assertSame([1, 7, 14], rule::reminder_offsets((object) ['reminderdays' => '14,7,1']));
    }

    /**
     * Create, change and delete rules with events; escalation levels as JSON ltq-compliance-escalation 1.0.0.
     */
    public function test_save_and_delete(): void {
        [$course] = $this->create_course_with_activity();
        $sink = $this->redirectEvents();
        $rule = $this->create_rule((int) $course->id, ['idnumber' => 'GEF-01', 'escalation1days' => 3,
            'escalation2days' => 14]);
        $this->assertSame([1 => 3, 2 => 14], rule::escalation_levels($rule));
        $this->assertSame('1.0.0', json_decode($rule->escalation)->version);
        $this->assertCount(1, $rule->conditions);
        $data = $this->rule_data((int) $course->id, ['id' => $rule->id, 'name' => 'Hazardous substances 2027',
            'dueoffsetdays' => 60]);
        rule::save($data, 2);
        $events = $sink->get_events();
        $sink->close();
        $this->assertInstanceOf(\local_ltqcompliance\event\rule_created::class, $events[0]);
        $this->assertSame('GEF-01', $events[0]->other['ruleidnumber']);
        $this->assertInstanceOf(\local_ltqcompliance\event\rule_updated::class, $events[1]);
        $this->assert_other_matches_schema($events, \local_ltqcompliance\event\rule_created::class);
        $this->assert_other_matches_schema($events, \local_ltqcompliance\event\rule_updated::class);
        $this->assertEqualsCanonicalizing(['name', 'dueoffsetdays', 'escalation'], $events[1]->other['changedfields']);
        $this->assertSame('GEF-01', rule::get((int) $rule->id)->idnumber);

        $other = $this->create_rule((int) $course->id);
        $this->assertSame($other->uuid, $other->idnumber);
        $this->expectException(\invalid_parameter_exception::class);
        rule::save($this->rule_data((int) $course->id, ['idnumber' => 'GEF-01']), 2);
    }

    /**
     * A rule with assignments is evidence and cannot be deleted; without assignments it can.
     */
    public function test_delete_only_without_assignments(): void {
        [$course] = $this->create_course_with_activity();
        $rule = $this->create_rule((int) $course->id, ['enabled' => 0]);
        $sink = $this->redirectEvents();
        rule::delete((int) $rule->id);
        $this->assertInstanceOf(\local_ltqcompliance\event\rule_deleted::class, $sink->get_events()[0]);
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqcompliance\event\rule_deleted::class);
        $sink->close();
        $this->assertNull(rule::get((int) $rule->id));

        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $this->assertSame(1, rule::count_assignments((int) $rule->id));
        $this->expectException(\moodle_exception::class);
        rule::delete((int) $rule->id);
    }
}
