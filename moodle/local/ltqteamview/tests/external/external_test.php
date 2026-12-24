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

namespace local_ltqteamview\external;

use core_external\external_api;
use local_ltqteamview\local\compat;
use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/teamview_testcase.php');

/**
 * Tests of the web services local_ltqteamview_get_team_status and local_ltqteamview_get_visibility.
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_team_status::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_visibility::class)]
final class external_test extends teamview_testcase {
    /**
     * Call get_team_status and clean the result as the web service layer does.
     *
     * @param int $userid Member or 0.
     * @return array
     */
    private function team_status(int $userid = 0): array {
        return external_api::clean_returnvalue(
            get_team_status::execute_returns(),
            get_team_status::execute($userid)
        );
    }

    /**
     * Without the declared capability both services refuse and return nothing (US-E19-003 AK2).
     *
     * @return void
     */
    public function test_refused_without_capability(): void {
        global $DB;
        $this->enable(compat::FEATURE);
        [$manager] = $this->create_team(1);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'user'], MUST_EXIST);
        $system = \context_system::instance();
        assign_capability('local/ltqteamview:view', CAP_PROHIBIT, $roleid, $system->id, true);
        assign_capability('local/ltqteamview:viewvisibility', CAP_PROHIBIT, $roleid, $system->id, true);
        $this->setUser($manager);
        foreach ([fn() => get_team_status::execute(), fn() => get_visibility::execute()] as $call) {
            try {
                $call();
                $this->fail('Exception expected.');
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
    }

    /**
     * With the key off (also without approval) the service refuses with featuredisabled (ADR-0013, point 6;
     * US-E19-015 AK1).
     */
    public function test_feature_disabled(): void {
        [$manager] = $this->create_team(1);
        $this->setUser($manager);
        try {
            $this->team_status();
            $this->fail('Exception expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        $this->setAdminUser();
        try {
            \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), true);
            $this->fail('Exception expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('approvalrequired', $e->errorcode);
        }
        $this->assertFalse(compat::feature_enabled());
    }

    /**
     * The team with states and deadlines; only the fields of the structure (no grades, attempts or access times).
     */
    public function test_team_status(): void {
        $this->enable(compat::FEATURE);
        [$manager, [$member]] = $this->create_team(1);
        [$course] = $this->create_course_with_activity(['fullname' => 'Fire safety']);
        $this->getDataGenerator()->enrol_user((int) $member->id, (int) $course->id, 'student', 'manual');
        compat::override_for_testing(['complianceassignments' => [
            ['userid' => (int) $member->id, 'courseid' => (int) $course->id, 'status' => 'inprogress',
                'timedue' => self::START + DAYSECS],
        ]]);
        $this->setUser($manager);
        $sink = $this->redirectEvents();
        $result = $this->team_status();
        $this->assertSame(['completionstate', 'duedate'], $result['visiblefields']);
        $this->assertSame(['userid', 'fullname', 'courses'], array_keys($result['members'][0]));
        $this->assertSame([
            'courseid' => (int) $course->id,
            'coursename' => 'Fire safety',
            'origin' => 'compliance',
            'status' => 'inprogress',
            'timedue' => self::START + DAYSECS,
        ], $result['members'][0]['courses'][0]);
        $this->assertSame((int) $member->id, $this->team_status((int) $member->id)['members'][0]['userid']);
        // Every call is logged; the view of one person names it as relateduserid (QA-TV0.1.0-004).
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqteamview\event\team_status_viewed
        ));
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqteamview\event\team_status_viewed::class);
        $sink->close();
        $this->assertCount(2, $events);
        $this->assertSame(['teamsize' => 1, 'via' => 'ws'], $events[0]->other);
        $this->assertEmpty($events[0]->relateduserid);
        $this->assertSame((int) $member->id, (int) $events[1]->relateduserid);
        $this->assertSame((int) $manager->id, (int) $events[1]->userid);
        $this->assertStringContainsString("member with id '{$member->id}'", $events[1]->get_description());
    }

    /**
     * Both functions are for AJAX only and not part of the mobile service (QA-TV0.1.0-007, 07 section 6.2).
     */
    public function test_not_in_mobile_service(): void {
        global $CFG;
        $functions = [];
        include($CFG->dirroot . '/local/ltqteamview/db/services.php');
        $this->assertCount(2, $functions);
        foreach ($functions as $name => $function) {
            $this->assertArrayNotHasKey('services', $function, $name);
            $this->assertTrue($function['ajax'], $name);
        }
    }

    /**
     * An approval without duedate gives no deadline (US-E19-015 AK4).
     */
    public function test_scope_without_duedate(): void {
        $this->enable(compat::FEATURE, ['completionstate']);
        [$manager, [$member]] = $this->create_team(1);
        [$course] = $this->create_course_with_activity();
        compat::override_for_testing(['complianceassignments' => [
            ['userid' => (int) $member->id, 'courseid' => (int) $course->id, 'status' => 'assigned',
                'timedue' => self::START + DAYSECS],
        ]]);
        $this->setUser($manager);
        $result = $this->team_status();
        $this->assertSame(['completionstate'], $result['visiblefields']);
        $this->assertSame(0, $result['members'][0]['courses'][0]['timedue']);
    }

    /**
     * A person outside the team gets notinteam and the attempt is logged (US-E10-003 AK2).
     */
    public function test_not_in_team(): void {
        $this->enable(compat::FEATURE);
        [$manager] = $this->create_team(1);
        $outsider = $this->getDataGenerator()->create_user();
        $this->setUser($manager);
        $sink = $this->redirectEvents();
        try {
            $this->team_status((int) $outsider->id);
            $this->fail('Exception expected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('notinteam', $e->errorcode);
        }
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqteamview\event\member_access_denied
        ));
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqteamview\event\member_access_denied::class);
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertSame('ws', $events[0]->other['action']);
        $this->assertSame((int) $outsider->id, (int) $events[0]->relateduserid);
    }

    /**
     * Visibility of the own learning data, and the text without line manager (US-E10-013 AK1 and AK3).
     */
    public function test_visibility(): void {
        [$manager, [$member]] = $this->create_team(1, ['firstname' => 'Mia', 'lastname' => 'Manager']);
        $this->setUser($member);
        $call = fn() => external_api::clean_returnvalue(get_visibility::execute_returns(), get_visibility::execute());
        $result = $call();
        $this->assertFalse($result['hasmanager']);
        $this->assertSame('No line manager sees your learning data', $result['message']);

        $this->setAdminUser();
        $this->enable(compat::FEATURE);
        $this->setUser($member);
        $result = $call();
        $this->assertTrue($result['hasmanager']);
        $this->assertSame([['fullname' => 'Mia Manager']], $result['managers']);
        $this->assertSame('teamview', $result['views'][0]['key']);
        $this->assertCount(3, $result['views'][0]['datatypes']);
        $this->assertSame('Works agreement 2026/4', $result['legalbasis']);
        $this->assertSame(self::START, $result['approvedat']);
        $this->assertSame(1, $result['admins']);

        $this->setAdminUser();
        $this->disable(compat::FEATURE_TRANSPARENCY);
        $this->setUser($member);
        $this->expectException(\moodle_exception::class);
        $call();
    }
}
