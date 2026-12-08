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

use local_ltqteamview\tests\teamview_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/teamview_testcase.php');

/**
 * Tests of the transparency page (US-E10-013, US-E19-015 AK3).
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(visibility::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqteamview\task\notify_visibility_change::class)]
final class visibility_test extends teamview_testcase {
    /**
     * Names of the line managers, kinds of data in plain text and the approval (AK1); without line manager the one
     * sentence (AK3).
     */
    public function test_names_and_kinds_of_data(): void {
        [$manager, [$member]] = $this->create_team(1, ['firstname' => 'Mia', 'lastname' => 'Manager']);
        $lonely = $this->getDataGenerator()->create_user();
        $this->assertFalse(visibility::for_user((int) $member->id)['hasmanager']);

        $this->enable(compat::FEATURE, ['completionstate']);
        $data = visibility::for_user((int) $member->id);
        $this->assertSame(['Mia Manager'], $data['managers']);
        $this->assertSame([
            get_string('datatype:membership', 'local_ltqteamview'),
            get_string('datatype:completionstate', 'local_ltqteamview'),
        ], $data['views'][0]['datatypes']);
        $context = visibility::export_for_template($data);
        $this->assertTrue($context['hasapproval']);
        $this->assertSame('Works agreement 2026/4', $context['legalbasis']);

        $lonelydata = visibility::for_user((int) $lonely->id);
        $this->assertFalse($lonelydata['hasmanager']);
        $this->assertSame([], $lonelydata['views']);
        $string = [];
        include(__DIR__ . '/../../lang/de/local_ltqteamview.php');
        $this->assertSame('Keine Führungskraft sieht deine Lerndaten', $string['nomanager']);
        $this->assertSame('No line manager sees your learning data', get_string('nomanager', 'local_ltqteamview'));
    }

    /**
     * Views of local_ltqcompliance and the roles of the education management appear by feature detection (decision
     * D9: role names and numbers, no names). Skipped without local_ltqcompliance.
     */
    public function test_compliance_views_and_roles(): void {
        global $DB;
        if (!compat::component_installed(compat::COMPLIANCE)) {
            $this->markTestSkipped('local_ltqcompliance is not installed.');
        }
        [, [$member]] = $this->create_team(1);
        set_config('managersource', 'role', compat::COMPLIANCE);
        set_config('managerroleid', \local_ltqteamview\api\relations::role_id(), compat::COMPLIANCE);
        $officer = $this->getDataGenerator()->create_user();
        $managerrole = (int) array_key_first(get_archetype_roles('manager'));
        role_assign($managerrole, (int) $officer->id, \context_system::instance()->id);
        $this->enable('local_ltqcompliance:team', []);
        $this->enable('local_ltqcompliance:escalation', []);
        $data = visibility::for_user((int) $member->id);
        $this->assertTrue($data['hasmanager']);
        $this->assertSame(['complianceteam', 'escalation'], array_column($data['views'], 'key'));
        $roles = array_column($data['roles'], 'count', 'name');
        $this->assertSame(1, $roles[role_get_name($DB->get_record('role', ['id' => $managerrole]), \context_system::instance())]);
    }

    /**
     * After an approval and after its revocation every person with a line manager gets exactly one notice; persons
     * without line manager get none (AK2).
     */
    public function test_notice_after_changes(): void {
        global $DB;
        $this->expectOutputRegex('/visibility notices sent: 2/');
        [$manager, $members] = $this->create_team(2);
        $this->getDataGenerator()->create_user();
        $DB->delete_records('task_adhoc', ['component' => 'local_ltqteamview']);
        $this->enable(compat::FEATURE);
        $this->assertSame(1, $DB->count_records(
            'task_adhoc',
            ['classname' => '\\local_ltqteamview\\task\\notify_visibility_change']
        ));
        $sink = $this->redirectMessages();
        $this->runAdhocTasks(\local_ltqteamview\task\notify_visibility_change::class);
        $messages = $sink->get_messages();
        $sink->close();
        $this->assertCount(2, $messages);
        $this->assertEqualsCanonicalizing(
            array_map(fn($m) => (int) $m->id, $members),
            array_map(fn($m) => (int) $m->useridto, $messages)
        );
        $this->assertSame('visibilitychanged', $messages[0]->eventtype);

        $approvals = \local_ltqconsole\api\features::get_approvals(compat::FEATURE);
        $approval = reset($approvals);
        \local_ltqconsole\api\features::revoke_approval((int) $approval->get('id'));
        $sink = $this->redirectMessages();
        $this->runAdhocTasks(\local_ltqteamview\task\notify_visibility_change::class);
        $this->assertSame(2, $sink->count());
        $sink->close();

        // Other keys and the key transparency off queue nothing.
        \local_ltqconsole\api\features::set_state(compat::FEATURE_RELATIONS, \context_system::instance(), true);
        $this->disable(compat::FEATURE_TRANSPARENCY);
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertSame(0, $DB->count_records(
            'task_adhoc',
            ['classname' => '\\local_ltqteamview\\task\\notify_visibility_change']
        ));
        $this->assertNotEmpty($manager);
    }

    /**
     * local_ltqcompliance with another source than the role (profile field): the page names the line manager of
     * that source for the compliance views and never says "no line manager" while that source cannot be read
     * (regression of QA-TV0.1.0-003, Review A S-03).
     */
    public function test_compliance_with_own_source(): void {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $generator = $this->getDataGenerator();
        $member = $generator->create_user();
        $boss = $generator->create_user(['firstname' => 'Paula', 'lastname' => 'Profile']);
        $overrides = ['component:' . compat::COMPLIANCE => true, compat::COMPLIANCE => true,
            compat::COMPLIANCE . ':team' => true, compat::COMPLIANCE . ':escalation' => true];
        compat::override_for_testing($overrides + ['compliancemanagers' => [(int) $member->id => [(int) $boss->id]]]);
        $data = visibility::for_user((int) $member->id);
        $this->assertTrue($data['hasmanager']);
        $this->assertSame(['Paula Profile'], $data['managers']);
        $this->assertSame(['complianceteam', 'escalation'], array_column($data['views'], 'key'));
        $this->assertNull($data['approval']);

        compat::override_for_testing($overrides + ['compliancemanagers' => null]);
        $data = visibility::for_user((int) $member->id);
        $this->assertFalse($data['hasmanager']);
        $this->assertTrue($data['uncertain']);
        $context = visibility::export_for_template($data);
        $this->assertFalse($context['nomanager']);
        $this->assertTrue($context['uncertain']);

        // Without overrides, so the check sees whether local_ltqcompliance is really installed.
        compat::override_for_testing(null);
        if (compat::component_installed(compat::COMPLIANCE)) {
            // The real source profile of local_ltqcompliance 0.1.0.
            $this->create_profile_field('compliancemanager');
            $boss2 = $generator->create_user(['username' => 'paula']);
            profile_save_custom_fields((int) $member->id, ['compliancemanager' => 'paula']);
            set_config('managersource', 'profile', compat::COMPLIANCE);
            set_config('managerfield', 'compliancemanager', compat::COMPLIANCE);
            set_config('managermatch', 'username', compat::COMPLIANCE);
            $this->enable(compat::COMPLIANCE . ':team', []);
            $data = visibility::for_user((int) $member->id);
            $this->assertTrue($data['hasmanager']);
            $this->assertSame([fullname($boss2)], $data['managers']);
        }
    }

    /**
     * The kind of data of the team compliance follows the scope of its approval (QA-TV0.1.1-001): state and deadline,
     * the state only, or the name only; without the method of local_ltqcompliance 0.1.1 state and deadline.
     */
    public function test_compliance_team_follows_scope(): void {
        $generator = $this->getDataGenerator();
        $member = $generator->create_user();
        $boss = $generator->create_user();
        $overrides = ['component:' . compat::COMPLIANCE => true, compat::COMPLIANCE => true,
            compat::COMPLIANCE . ':team' => true, compat::COMPLIANCE . ':escalation' => false,
            'compliancemanagers' => [(int) $member->id => [(int) $boss->id]]];
        $cases = [
            [null, 'datatype:compliancestate'],
            [['completionstate', 'duedate'], 'datatype:compliancestate'],
            [['completionstate'], 'datatype:compliancestateonly'],
            [['duedate'], 'datatype:compliancemembership'],
            [[], 'datatype:compliancemembership'],
        ];
        foreach ($cases as [$fields, $key]) {
            compat::override_for_testing($overrides + ['complianceteamfields' => $fields]);
            $views = visibility::for_user((int) $member->id)['views'];
            $this->assertSame(['complianceteam'], array_column($views, 'key'));
            $this->assertSame([get_string($key, 'local_ltqteamview')], $views[0]['datatypes'], $key);
        }
    }

    /**
     * Site administrators appear as a number, without names (regression of QA-TV0.1.0-008, Review A S-07).
     */
    public function test_site_administrators(): void {
        global $CFG, $OUTPUT;
        $member = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $CFG->siteadmins .= ',' . $second->id;
        $data = visibility::for_user((int) $member->id);
        $this->assertSame(2, $data['admins']);
        $context = visibility::export_for_template($data);
        $this->assertTrue($context['hasadmins']);
        $this->assertTrue($context['nomanager']);
        $html = $OUTPUT->render_from_template('local_ltqteamview/visibility', $context);
        $this->assertStringContainsString(get_string('visibility:adminsintro', 'local_ltqteamview', 2), $html);
        $this->assertStringNotContainsString(fullname($second), $html);
    }
}
