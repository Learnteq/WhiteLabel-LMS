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

namespace local_ltqcompliance\external;

use core_external\external_api;
use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\sync;
use local_ltqcompliance\tests\compliance_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/compliance_testcase.php');

/**
 * Tests of the web services: capabilities, context, feature key and return values.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_rules::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(save_rule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(preview_rule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_my_assignments::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_assignments::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(set_completion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(remind_team::class)]
final class external_test extends compliance_testcase {
    /**
     * Rules: save, read and preview as administrator, refused without the capability.
     */
    public function test_rules(): void {
        [$course] = $this->create_course_with_activity();
        $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->getDataGenerator()->create_user(['department' => 'laboratory']);
        $conditions = [['source' => 'profile', 'field' => 'department', 'operator' => 'eq', 'value' => 'Laboratory']];
        $preview = external_api::clean_returnvalue(
            preview_rule::execute_returns(),
            preview_rule::execute('all', $conditions)
        );
        $this->assertSame(2, $preview['count']);

        $saved = external_api::clean_returnvalue(save_rule::execute_returns(), save_rule::execute([
            'name' => 'Hazardous substances', 'idnumber' => 'GEFSTOFF', 'courseid' => $course->id, 'enabled' => true,
            'reminderdays' => '7,14', 'escalation1days' => 3, 'conditions' => $conditions,
        ]));
        $this->assertSame('GEFSTOFF', $saved['idnumber']);
        $this->assertSame('14,7', $saved['reminderdays']);
        $rules = external_api::clean_returnvalue(get_rules::execute_returns(), get_rules::execute(true));
        $this->assertCount(1, $rules);
        $this->assertSame(3, $rules[0]['escalation1days']);
        $this->assertSame('Laboratory', $rules[0]['conditions'][0]['value']);

        try {
            save_rule::execute(['name' => '', 'courseid' => $course->id, 'conditions' => $conditions]);
            $this->fail('Validation expected');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('name', $e->debuginfo);
        }

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        get_rules::execute(false);
    }

    /**
     * Own trainings for every person; all assignments on a key date only with viewall; manual completion only with
     * manageassignments.
     */
    public function test_assignments(): void {
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $asg = assignment::latest((int) $rule->id, (int) $user->id);

        $this->setUser($user);
        $mine = external_api::clean_returnvalue(get_my_assignments::execute_returns(), get_my_assignments::execute());
        $this->assertCount(1, $mine);
        $this->assertSame(assignment::ASSIGNED, $mine[0]['status']);
        try {
            get_assignments::execute();
            $this->fail('Capability expected');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        try {
            set_completion::execute((int) $asg->id);
            $this->fail('Capability expected');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }

        $this->setAdminUser();
        $this->set_time(self::START + 5 * DAYSECS);
        $result = external_api::clean_returnvalue(
            set_completion::execute_returns(),
            set_completion::execute((int) $asg->id, self::START + 2 * DAYSECS, 'import')
        );
        $this->assertSame(assignment::COMPLETED, $result['status']);
        $this->assertSame('import', assignment::get((int) $asg->id)->completionsource);
        $all = external_api::clean_returnvalue(get_assignments::execute_returns(), get_assignments::execute());
        $this->assertSame(1, $all['total']);
        $past = external_api::clean_returnvalue(
            get_assignments::execute_returns(),
            get_assignments::execute(self::START + DAYSECS)
        );
        $this->assertSame(assignment::ASSIGNED, $past['assignments'][0]['status']);
        $this->assertSame(0, $past['assignments'][0]['timecompleted']);

        try {
            set_completion::execute((int) $asg->id);
            $this->fail('Closed assignment');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:notopen', $e->errorcode);
        }
        compat::override_for_testing([compat::FEATURE => false]);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqcompliance'));
        get_assignments::execute();
    }

    /**
     * The team reminder needs the approved team feature and refuses persons outside the team.
     */
    public function test_remind_team(): void {
        [$course] = $this->create_course_with_activity();
        $this->create_profile_field('manager', 'text');
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'manager', 'local_ltqcompliance');
        $manager = $this->getDataGenerator()->create_user(['username' => 'boss']);
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $stranger = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->set_profile((int) $user->id, 'manager', 'boss');
        sync::sync_rule($this->create_rule((int) $course->id));
        $this->setUser($manager);
        try {
            remind_team::execute();
            $this->fail('Team feature expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('teamdisabled', $e->errorcode);
        }
        $this->setAdminUser();
        $this->enable_with_approval(compat::FEATURE_TEAM);
        $this->setUser($manager);
        $this->set_time(self::START + 20 * DAYSECS);
        $sink = $this->redirectMessages();
        $result = external_api::clean_returnvalue(remind_team::execute_returns(), remind_team::execute());
        $sink->close();
        $this->assertSame(1, $result['sent']);
        $this->expectException(\moodle_exception::class);
        remind_team::execute((int) $stranger->id);
    }
}
