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

namespace local_ltqteamview\local;

use local_ltqteamview\api\relations;
use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/teamview_testcase.php');

/**
 * Tests of the states of duty trainings and of the team view (US-E10-003 AK1 to AK3, US-E19-015 AK4).
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(status::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
final class status_test extends teamview_testcase {
    /**
     * States of trainings assigned by enrolment: open, in progress, completed; self enrolment, courses without
     * completion tracking and ended enrolments are missing; a mandatory training wins over an enrolment in the same
     * course and becomes overdue after its deadline.
     */
    public function test_states_of_both_sources(): void {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        require_once($CFG->dirroot . '/enrol/cohort/locallib.php');
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        [$open] = $this->create_course_with_activity(['fullname' => 'Open course']);
        [$started, $cm] = $this->create_course_with_activity(['fullname' => 'Started course']);
        [$done] = $this->create_course_with_activity(['fullname' => 'Done course']);
        [$selfcourse] = $this->create_course_with_activity(['fullname' => 'Chosen course']);
        $nocompletion = $generator->create_course(['fullname' => 'No tracking', 'enablecompletion' => 0]);
        [$ended] = $this->create_course_with_activity(['fullname' => 'Ended course']);
        [$mandatory] = $this->create_course_with_activity(['fullname' => 'Mandatory course']);
        [$cohortcourse] = $this->create_course_with_activity(['fullname' => 'Cohort course']);
        foreach ([$open, $started, $done, $nocompletion, $mandatory] as $course) {
            $generator->enrol_user((int) $user->id, (int) $course->id, 'student', 'manual');
        }
        $generator->enrol_user((int) $user->id, (int) $ended->id, 'student', 'manual', 0, self::START - DAYSECS);
        $selfplugin = enrol_get_plugin('self');
        $selfplugin->add_instance($selfcourse, ['status' => ENROL_INSTANCE_ENABLED]);
        $generator->enrol_user((int) $user->id, (int) $selfcourse->id, 'student', 'self');
        $cohort = $generator->create_cohort();
        cohort_add_member((int) $cohort->id, (int) $user->id);
        enrol_get_plugin('cohort')->add_instance($cohortcourse, ['customint1' => $cohort->id, 'roleid' => 5]);
        $trace = new \null_progress_trace();
        enrol_cohort_sync($trace, (int) $cohortcourse->id);
        $this->complete_activity((int) $user->id, $started, $cm);
        $this->complete_course((int) $user->id, (int) $done->id);
        compat::override_for_testing(['complianceassignments' => [
            ['userid' => (int) $user->id, 'courseid' => (int) $mandatory->id, 'status' => 'assigned',
                'timedue' => self::START - 1],
            ['userid' => (int) $user->id, 'courseid' => (int) $open->id, 'status' => 'withdrawn', 'timedue' => 0],
        ]]);

        $courses = status::courses([(int) $user->id], self::START)[(int) $user->id];
        $states = [];
        foreach ($courses as $course) {
            $states[$course['coursename']] = [$course['origin'], $course['status'], $course['timedue']];
        }
        ksort($states);
        $this->assertSame([
            'Cohort course' => ['enrolment', 'assigned', 0],
            'Done course' => ['enrolment', 'completed', 0],
            'Mandatory course' => ['compliance', 'overdue', self::START - 1],
            'Open course' => ['enrolment', 'assigned', 0],
            'Started course' => ['enrolment', 'inprogress', 0],
        ], $states);

        set_config('dutyenrolmethods', 'manual,self', 'local_ltqteamview');
        $this->assertSame(['manual'], status::duty_methods());
    }

    /**
     * A course the person teaches and an enrolment that starts in the future are no duty trainings (regression of
     * QA-TV0.1.0-005, Review A S-05 and Review B F-01).
     */
    public function test_teacher_and_future_enrolments(): void {
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        [$taught] = $this->create_course_with_activity(['fullname' => 'Course the person teaches']);
        [$future] = $this->create_course_with_activity(['fullname' => 'Course of next year']);
        [$learnt] = $this->create_course_with_activity(['fullname' => 'Course the person learns']);
        $generator->enrol_user((int) $user->id, (int) $taught->id, 'editingteacher', 'manual');
        $generator->enrol_user((int) $user->id, (int) $future->id, 'student', 'manual', self::START + 365 * DAYSECS);
        $generator->enrol_user((int) $user->id, (int) $learnt->id, 'student', 'manual');
        $courses = status::courses([(int) $user->id], self::START)[(int) $user->id];
        $this->assertSame(['Course the person learns'], array_column($courses, 'coursename'));
        $this->assertNotEmpty(status::tracked_roles());
    }

    /**
     * Names are sorted by the rules of the language, not by bytes (regression of QA-TV0.1.0-018, Review B F-10).
     */
    public function test_names_sorted_by_language(): void {
        $this->enable(compat::FEATURE);
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user(['username' => 'boss']);
        foreach (['Zander', 'Özdemir', 'Ärger', 'Berg'] as $lastname) {
            $member = $generator->create_user(['firstname' => 'Anna', 'lastname' => $lastname]);
            $this->set_manager_value((int) $member->id, 'boss');
            relations::derive((int) $member->id);
        }
        $team = status::team((int) $manager->id, self::START);
        $this->assertSame(['Anna Ärger', 'Anna Berg', 'Anna Özdemir', 'Anna Zander'], array_column($team['members'], 'fullname'));
        $context = status::export_for_template($team, '', new \moodle_url('/local/ltqteamview/index.php'));
        $this->assertSame(['Anna Ärger', 'Anna Berg', 'Anna Özdemir', 'Anna Zander'], array_column($context['rows'], 'name'));
    }

    /**
     * A team of six persons shows exactly these persons with their duty trainings, overdue first (US-E10-003 AK1);
     * the counts per state appear only from the minimum group size on.
     */
    public function test_team_and_min_group_size(): void {
        $this->enable(compat::FEATURE);
        [$manager, $members] = $this->create_team(6);
        [$course] = $this->create_course_with_activity(['fullname' => 'Fire safety']);
        foreach ($members as $member) {
            $this->getDataGenerator()->enrol_user((int) $member->id, (int) $course->id, 'student', 'manual');
        }
        compat::override_for_testing(['complianceassignments' => [
            ['userid' => (int) $members[5]->id, 'courseid' => (int) $course->id, 'status' => 'overdue',
                'timedue' => self::START - DAYSECS],
        ]]);
        $outsider = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user((int) $outsider->id, (int) $course->id, 'student', 'manual');

        $team = status::team((int) $manager->id, self::START);
        $this->assertSame(6, $team['size']);
        $this->assertEqualsCanonicalizing(array_map(fn($m) => (int) $m->id, $members), array_column($team['members'], 'userid'));
        $this->assertSame(['overdue' => 1, 'assigned' => 5, 'inprogress' => 0, 'completed' => 0], $team['summary']);
        $context = status::export_for_template($team, '', new \moodle_url('/local/ltqteamview/index.php'));
        $this->assertSame('Member6 Team', $context['rows'][0]['name']);
        $this->assertTrue($context['rows'][0]['isoverdue']);
        $this->assertCount(6, $context['rows']);
        $this->assertTrue($context['hassummary']);
        $filtered = status::export_for_template($team, 'overdue', new \moodle_url('/local/ltqteamview/index.php'));
        $this->assertCount(1, $filtered['rows']);

        compat::override_for_testing(['mingroupsize' => 7]);
        $team = status::team((int) $manager->id, self::START);
        $this->assertNull($team['summary']);
        $context = status::export_for_template($team, '', new \moodle_url('/local/ltqteamview/index.php'));
        $this->assertFalse($context['hassummary']);
        $this->assertTrue($context['summarysuppressed']);

        compat::override_for_testing(null);
        $this->assertSame(5, compat::min_group_size());
        if (compat::component_installed(compat::COMPLIANCE)) {
            set_config('mingroupsize', 8, compat::COMPLIANCE);
            $this->assertSame(8, compat::min_group_size());
            set_config('mingroupsize', 50, compat::COMPLIANCE);
            $this->assertSame(5, compat::min_group_size());
        }
    }

    /**
     * Only the fields of the approval are shown (US-E19-015 AK4): without duedate no deadline, without
     * completionstate only the persons, without approval nothing.
     */
    public function test_visible_fields(): void {
        [$manager, [$member]] = $this->create_team(1);
        [$course] = $this->create_course_with_activity();
        $this->getDataGenerator()->enrol_user((int) $member->id, (int) $course->id, 'student', 'manual');
        compat::override_for_testing(['complianceassignments' => [
            ['userid' => (int) $member->id, 'courseid' => (int) $course->id, 'status' => 'assigned',
                'timedue' => self::START + DAYSECS],
        ]]);
        $this->assertSame([], compat::visible_fields());

        $this->enable(compat::FEATURE, ['completionstate']);
        $this->assertSame(['completionstate'], compat::visible_fields());
        $team = status::team((int) $manager->id, self::START);
        $this->assertSame(0, $team['members'][0]['courses'][0]['timedue']);
        $context = status::export_for_template($team, '', new \moodle_url('/'));
        $this->assertFalse($context['showdue']);
        $this->assertSame(get_string('nodue', 'local_ltqteamview'), $context['rows'][0]['due']);

        compat::override_for_testing([
            'complianceassignments' => [['userid' => (int) $member->id, 'courseid' => (int) $course->id,
                'status' => 'assigned', 'timedue' => self::START + DAYSECS]],
            'approval' => ['fields' => ['duedate', 'grade', 'lastaccess'], 'legalbasis' => 'BV', 'approvedat' => 1],
        ]);
        $this->assertSame(['duedate'], compat::visible_fields());
        $team = status::team((int) $manager->id, self::START);
        $this->assertSame([], $team['members'][0]['courses']);
        $this->assertNull($team['summary']);
        $context = status::export_for_template($team, '', new \moodle_url('/'));
        $this->assertTrue($context['nofields']);
        $this->assertFalse($context['showstate']);

        compat::override_for_testing(['approval' => ['fields' => ['completionstate', 'duedate'], 'legalbasis' => 'BV',
            'approvedat' => 1], 'complianceassignments' => [['userid' => (int) $member->id, 'courseid' => (int) $course->id,
            'status' => 'assigned', 'timedue' => self::START + DAYSECS]]]);
        $team = status::team((int) $manager->id, self::START);
        $this->assertSame(self::START + DAYSECS, $team['members'][0]['courses'][0]['timedue']);
        $this->assertSame(
            ['courseid', 'coursename', 'origin', 'status', 'timedue'],
            array_keys($team['members'][0]['courses'][0])
        );
    }

    /**
     * Several rules of local_ltqcompliance in one course: the most urgent state is shown, then the earlier deadline
     * (local_ltqteamview 0.1.1).
     */
    public function test_most_urgent_rule_wins(): void {
        $user = $this->getDataGenerator()->create_user();
        [$course] = $this->create_course_with_activity(['fullname' => 'Two rules']);
        [$second] = $this->create_course_with_activity(['fullname' => 'Two deadlines']);
        compat::override_for_testing(['complianceassignments' => [
            ['userid' => (int) $user->id, 'courseid' => (int) $course->id, 'status' => 'completed', 'timedue' => 0],
            ['userid' => (int) $user->id, 'courseid' => (int) $course->id, 'status' => 'assigned',
                'timedue' => self::START - 1],
            ['userid' => (int) $user->id, 'courseid' => (int) $course->id, 'status' => 'inprogress',
                'timedue' => self::START + DAYSECS],
            ['userid' => (int) $user->id, 'courseid' => (int) $second->id, 'status' => 'assigned', 'timedue' => 0],
            ['userid' => (int) $user->id, 'courseid' => (int) $second->id, 'status' => 'assigned',
                'timedue' => self::START + 2 * DAYSECS],
            ['userid' => (int) $user->id, 'courseid' => (int) $second->id, 'status' => 'assigned',
                'timedue' => self::START + 5 * DAYSECS],
        ]]);
        $courses = status::courses([(int) $user->id], self::START)[(int) $user->id];
        $states = [];
        foreach ($courses as $item) {
            $states[$item['coursename']] = [$item['status'], $item['timedue']];
        }
        ksort($states);
        $this->assertSame([
            'Two deadlines' => ['assigned', self::START + 2 * DAYSECS],
            'Two rules' => ['overdue', self::START - 1],
        ], $states);
    }

    /**
     * Integration with the installed local_ltqcompliance 0.1.1: mandatory trainings come with state and deadline
     * from api::get_team_assignments() (OP-7.Z02). Skipped where local_ltqcompliance or the method is missing
     * (feature detection, MariaDB entries of the CI).
     */
    public function test_compliance_assignments_from_installed_plugin(): void {
        global $DB;
        $api = '\\local_ltqcompliance\\api';
        if (!compat::component_installed(compat::COMPLIANCE) || !method_exists($api, 'get_team_assignments')) {
            $this->markTestSkipped('local_ltqcompliance 0.1.1 is not installed.');
        }
        $this->enable(compat::FEATURE);
        [$manager, [$member]] = $this->create_team(1);
        [$course] = $this->create_course_with_activity(['fullname' => 'Hazardous substances']);
        $DB->insert_record('local_ltqcompliance_asg', (object) ['ruleid' => 1, 'userid' => $member->id,
            'courseid' => $course->id, 'cycle' => 1, 'status' => 'assigned', 'timeassigned' => self::START - 10 * DAYSECS,
            'timedue' => self::START - DAYSECS, 'timemodified' => self::START]);
        $DB->insert_record('local_ltqcompliance_asg', (object) ['ruleid' => 2, 'userid' => $member->id,
            'courseid' => $course->id, 'cycle' => 1, 'status' => 'withdrawn', 'timeassigned' => self::START - 10 * DAYSECS,
            'timedue' => self::START - 5 * DAYSECS, 'timemodified' => self::START]);

        $rows = compat::compliance_assignments([(int) $member->id], self::START);
        $this->assertSame([['userid' => (int) $member->id, 'courseid' => (int) $course->id, 'status' => 'overdue',
            'timedue' => self::START - DAYSECS]], $rows);
        $team = status::team((int) $manager->id, self::START);
        $expected = [['courseid' => (int) $course->id, 'coursename' => 'Hazardous substances',
            'origin' => status::ORIGIN_COMPLIANCE, 'status' => status::OVERDUE, 'timedue' => self::START - DAYSECS]];
        $this->assertSame($expected, $team['members'][0]['courses']);

        // Expired evidence is due again, not a completed enrolment (QA-K0.1.1-005).
        [$second] = $this->create_course_with_activity(['fullname' => 'First aid']);
        $DB->insert_record('local_ltqcompliance_asg', (object) ['ruleid' => 3, 'userid' => $member->id,
            'courseid' => $second->id, 'cycle' => 1, 'status' => 'expired', 'timeassigned' => self::START - 400 * DAYSECS,
            'timedue' => self::START - 380 * DAYSECS, 'timecompleted' => self::START - 390 * DAYSECS,
            'timeexpires' => self::START - 2 * DAYSECS, 'timemodified' => self::START]);
        $states = [];
        foreach (status::team((int) $manager->id, self::START)['members'][0]['courses'] as $item) {
            $states[$item['coursename']] = [$item['origin'], $item['status'], $item['timedue']];
        }
        $this->assertSame([status::ORIGIN_COMPLIANCE, status::OVERDUE, self::START - 2 * DAYSECS], $states['First aid']);

        // Source of line managers of local_ltqcompliance: none of its own, then delegated to this plugin
        // (QA-K0.1.1-010).
        set_config('managersource', '', compat::COMPLIANCE);
        $this->assertSame('', compat::compliance_source());
        $this->enable(compat::FEATURE_RELATIONS);
        $this->assertSame('teamview', compat::compliance_source());
    }

    /**
     * A person outside the team is no visible member and the denied access is logged (US-E10-003 AK2). A role
     * without viewmember opens no member.
     */
    public function test_access_denied(): void {
        global $DB;
        [$manager, [$member]] = $this->create_team(1);
        $outsider = $this->getDataGenerator()->create_user();
        $this->assertTrue(access::is_visible_member((int) $manager->id, (int) $member->id));
        $this->assertFalse(access::is_visible_member((int) $manager->id, (int) $outsider->id));
        $this->assertFalse(access::is_visible_member((int) $member->id, (int) $member->id));

        $sink = $this->redirectEvents();
        $this->setUser($manager);
        access::log_denied((int) $outsider->id, 'view');
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\local_ltqteamview\event\member_access_denied::class, $events[0]);
        $this->assertSame((int) $outsider->id, (int) $events[0]->relateduserid);
        $this->assertSame('view', $events[0]->other['action']);

        $this->setAdminUser();
        unassign_capability('local/ltqteamview:viewmember', relations::role_id());
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertFalse(access::is_visible_member((int) $manager->id, (int) $member->id));
        $this->enable(compat::FEATURE);
        $this->assertSame(0, status::team((int) $manager->id, self::START)['size']);
        $this->assertTrue($DB->record_exists('role', ['shortname' => relations::ROLE_SHORTNAME]));
    }
}
