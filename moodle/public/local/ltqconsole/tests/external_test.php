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

namespace local_ltqconsole;

use core_external\external_api;
use local_ltqconsole\api\features;
use local_ltqconsole\external\get_features;
use local_ltqconsole\external\record_approval;
use local_ltqconsole\external\revoke_approval;
use local_ltqconsole\external\set_feature_state;
use local_ltqconsole\local\contexts;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fixture_setup.php');

/**
 * Tests of the web service functions.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_features::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(set_feature_state::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(record_approval::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(revoke_approval::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(contexts::class)]
final class external_test extends \advanced_testcase {
    use fixture_setup;

    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass User with the manager role on system level. */
    private \stdClass $manager;

    /** @var \stdClass Editing teacher of the course. */
    private \stdClass $teacher;

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->use_fixture_hooks();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->manager = $generator->create_user();
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $managerroleid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($managerroleid, $this->manager->id, SYSCONTEXTID);
    }

    #[\Override]
    protected function tearDown(): void {
        features::reset_caches();
        parent::tearDown();
    }

    /**
     * Call get_features and clean the result.
     *
     * @param int $contextid Context id.
     * @return array
     */
    private function get_features(int $contextid = 0): array {
        $result = get_features::execute($contextid);
        return external_api::clean_returnvalue(get_features::execute_returns(), $result);
    }

    public function test_get_features_returns_states(): void {
        $this->setUser($this->manager);
        $coursecontext = \context_course::instance($this->course->id);
        features::set_state('local_ltqfixture:reports', $coursecontext, false);

        $result = $this->get_features($coursecontext->id);
        $this->assertSame($coursecontext->id, $result['contextid']);
        $this->assertSame('course', $result['level']);
        $features = array_column($result['features'], null, 'key');
        $this->assertCount(4, $features);

        $reports = $features['local_ltqfixture:reports'];
        $this->assertSame('off', $reports['ownstate']);
        $this->assertTrue($reports['inheritedstate']);
        $this->assertFalse($reports['enabled']);
        $this->assertTrue($reports['levelallowed']);
        $this->assertSame(['system', 'category', 'course'], $reports['levels']);

        $this->assertFalse($features['local_ltqfixture:dashboard']['levelallowed']);
        $this->assertSame('inherit', $features['local_ltqfixture:dashboard']['ownstate']);
        $this->assertTrue($features['local_ltqfixture:teamview']['requiresapproval']);
        $this->assertFalse($features['local_ltqfixture:teamview']['approved']);
        $this->assertSame(['local_ltqfixture:reports'], $features['local_ltqfixture:badges']['dependencies']);

        $system = $this->get_features();
        $this->assertSame('system', $system['level']);
    }

    public function test_get_features_requires_capability(): void {
        $this->setUser($this->teacher);
        $this->expectException(\required_capability_exception::class);
        $this->get_features(\context_course::instance($this->course->id)->id);
    }

    public function test_get_features_rejects_other_context_levels(): void {
        $this->setUser($this->manager);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $this->expectException(\invalid_parameter_exception::class);
        $this->get_features(\context_module::instance($page->cmid)->id);
    }

    public function test_get_features_rejects_missing_context(): void {
        $this->setUser($this->manager);
        $this->expectException(\invalid_parameter_exception::class);
        $this->get_features(999999);
    }

    public function test_set_feature_state(): void {
        $this->setUser($this->manager);
        $coursecontext = \context_course::instance($this->course->id);
        $result = set_feature_state::execute('local_ltqfixture:reports', $coursecontext->id, 'off', 'Pilot');
        $result = external_api::clean_returnvalue(set_feature_state::execute_returns(), $result);
        $this->assertSame(['changed' => true, 'ownstate' => 'off', 'enabled' => false], $result);

        $result = set_feature_state::execute('local_ltqfixture:reports', $coursecontext->id, 'inherit');
        $result = external_api::clean_returnvalue(set_feature_state::execute_returns(), $result);
        $this->assertSame(['changed' => true, 'ownstate' => 'inherit', 'enabled' => true], $result);

        $result = set_feature_state::execute('local_ltqfixture:dashboard', 0, 'off');
        $this->assertFalse($result['enabled']);
    }

    public function test_set_feature_state_without_capability_keeps_value(): void {
        global $DB;
        $this->setUser($this->teacher);
        $coursecontext = \context_course::instance($this->course->id);
        try {
            set_feature_state::execute('local_ltqfixture:reports', $coursecontext->id, 'off');
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('ltqconsole:manageflags', 'local_ltqconsole'), $e->getMessage());
        }
        $this->assertFalse($DB->record_exists('local_ltqconsole_flag', []));
        $this->assertTrue(features::enabled('local_ltqfixture:reports', $coursecontext));
    }

    public function test_set_feature_state_without_access_to_course(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\require_login_exception::class);
        set_feature_state::execute('local_ltqfixture:reports', \context_course::instance($this->course->id)->id, 'off');
    }

    public function test_set_feature_state_invalid_values(): void {
        $this->setUser($this->manager);
        try {
            set_feature_state::execute('local_ltqfixture:reports', 0, 'maybe');
            $this->fail('Exception expected');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('State must be on, off or inherit', $e->getMessage());
        }
        try {
            set_feature_state::execute('local_ltqfixture:unknown', 0, 'on');
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('unknownfeature', $e->errorcode);
        }
        try {
            set_feature_state::execute('local_ltqfixture:dashboard', \context_course::instance($this->course->id)->id, 'off');
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('levelnotallowed', $e->errorcode);
        }
        try {
            set_feature_state::execute('local_ltqfixture:reports', \context_user::instance($this->manager->id)->id, 'off');
            $this->fail('Exception expected');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('system, category or course', $e->getMessage());
        }
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('approvalrequired', 'local_ltqconsole', 'local_ltqfixture:teamview'));
        set_feature_state::execute('local_ltqfixture:teamview', 0, 'on');
    }

    public function test_record_and_revoke_approval(): void {
        $this->setAdminUser();
        $result = record_approval::execute('local_ltqfixture:teamview', 0, 'Works agreement', 'Works council', 'BV-1', 0);
        $result = external_api::clean_returnvalue(record_approval::execute_returns(), $result);
        $this->assertGreaterThan(0, $result['id']);
        $this->assertTrue(features::has_valid_approval('local_ltqfixture:teamview', \context_system::instance()));

        $revoked = revoke_approval::execute($result['id']);
        $revoked = external_api::clean_returnvalue(revoke_approval::execute_returns(), $revoked);
        $this->assertGreaterThan(0, $revoked['revokedat']);
        $this->assertFalse(features::has_valid_approval('local_ltqfixture:teamview', \context_system::instance()));
    }

    public function test_record_approval_requires_approve_capability(): void {
        global $DB;
        // Managers can switch flags but have no approve capability by default.
        $this->setUser($this->manager);
        try {
            record_approval::execute('local_ltqfixture:teamview', 0, 'Works agreement', 'Works council');
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('ltqconsole:approve', 'local_ltqconsole'), $e->getMessage());
        }
        $this->assertSame(0, $DB->count_records('local_ltqconsole_approval'));
    }

    public function test_revoke_approval_negative_cases(): void {
        global $DB;
        $this->setAdminUser();
        $approval = features::record_approval('local_ltqfixture:teamview', \context_system::instance(), 'Consent', 'Works council');

        $this->setUser($this->manager);
        try {
            revoke_approval::execute($approval->get('id'));
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertNull($DB->get_field('local_ltqconsole_approval', 'revokedat', ['id' => $approval->get('id')]));
        }

        $this->setAdminUser();
        $this->expectException(\invalid_parameter_exception::class);
        revoke_approval::execute($approval->get('id') + 100);
    }

    /**
     * Regression test for QA-0.1.0-004: approve on category level alone is not enough.
     */
    public function test_record_approval_requires_approve_capability_on_instance_level(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        $categorycontext = \context_coursecat::instance($category->id);
        $user = $this->getDataGenerator()->create_user();
        $roleid = create_role('Approver', 'ltqapprover', '');
        set_role_contextlevels($roleid, [CONTEXT_COURSECAT]);
        assign_capability('local/ltqconsole:approve', CAP_ALLOW, $roleid, $categorycontext->id);
        assign_capability('moodle/category:viewcourselist', CAP_ALLOW, $roleid, $categorycontext->id);
        role_assign($roleid, $user->id, $categorycontext->id);
        $this->setUser($user);
        $this->assertTrue(has_capability('local/ltqconsole:approve', $categorycontext));

        try {
            record_approval::execute('local_ltqfixture:teamview', $categorycontext->id, 'Works agreement', 'Works council');
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertStringContainsString(get_string('ltqconsole:approve', 'local_ltqconsole'), $e->getMessage());
        }
        $this->assertSame(0, $DB->count_records('local_ltqconsole_approval'));

        $this->setAdminUser();
        $result = record_approval::execute('local_ltqfixture:teamview', $categorycontext->id, 'Works agreement', 'Works council');
        $this->assertTrue($DB->record_exists('local_ltqconsole_approval', ['id' => $result['id'],
            'contextid' => $categorycontext->id]));
    }

    /**
     * Regression test for QA-0.1.0-005: the approval stores the visible fields.
     */
    public function test_record_approval_stores_visible_fields(): void {
        $this->setAdminUser();
        $result = record_approval::execute(
            'local_ltqfixture:teamview',
            0,
            'Works agreement',
            'Works council',
            'BV-1',
            0,
            ['completionstate', 'duedate', 'completionstate']
        );
        $result = external_api::clean_returnvalue(record_approval::execute_returns(), $result);
        $approval = new \local_ltqconsole\persistent\approval($result['id']);
        $this->assertSame(['completionstate', 'duedate'], $approval->get_visible_fields());
        $this->assertSame('["completionstate","duedate"]', $approval->get('scope'));

        $this->expectException(\invalid_parameter_exception::class);
        record_approval::execute('local_ltqfixture:teamview', 0, 'Works agreement', 'Works council', '', 0, ['due date']);
    }

    /**
     * Regression test for QA-0.1.0-003: the web service revokes approvals of deleted contexts.
     */
    public function test_revoke_approval_of_deleted_course(): void {
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $categorycontext = \context_coursecat::instance($category->id);
        $approval = features::record_approval('local_ltqfixture:teamview', $categorycontext, 'Consent', 'Works council');
        \core_course_category::get($category->id)->delete_full(false);

        $this->setUser($this->manager);
        try {
            revoke_approval::execute($approval->get('id'));
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertTrue((new \local_ltqconsole\persistent\approval($approval->get('id')))->is_active());
        }

        $this->setAdminUser();
        $revoked = revoke_approval::execute($approval->get('id'));
        $revoked = external_api::clean_returnvalue(revoke_approval::execute_returns(), $revoked);
        $this->assertGreaterThan(0, $revoked['revokedat']);
    }

    public function test_set_feature_state_rejects_module_context(): void {
        global $DB;
        $this->setUser($this->manager);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        try {
            set_feature_state::execute('local_ltqfixture:reports', \context_module::instance($page->cmid)->id, 'off');
            $this->fail('Exception expected');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('system, category or course', $e->getMessage());
        }
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag'));
    }

    public function test_approval_form_parses_visible_fields(): void {
        $this->assertSame(
            ['completionstate', 'duedate'],
            \local_ltqconsole\form\approval_form::parse_scope(' completionstate, duedate,,completionstate ')
        );
        $this->assertSame([], \local_ltqconsole\form\approval_form::parse_scope(' , '));
        $this->expectException(\invalid_parameter_exception::class);
        \local_ltqconsole\form\approval_form::parse_scope('name<script>');
    }

    public function test_state_names(): void {
        $this->assertSame('on', contexts::state_name(true));
        $this->assertSame('off', contexts::state_name(false));
        $this->assertSame('inherit', contexts::state_name(null));
        $this->assertTrue(contexts::state_value('on'));
        $this->assertFalse(contexts::state_value('off'));
        $this->assertNull(contexts::state_value('inherit'));
        $this->assertSame((int) SYSCONTEXTID, (int) contexts::get_flag_context(0)->id);
    }
}
