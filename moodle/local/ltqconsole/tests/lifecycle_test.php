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

use local_ltqconsole\api\features;
use local_ltqconsole\api\lifecycle;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fixture_setup.php');

/**
 * Tests of clean up on uninstall and on deleted contexts.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(lifecycle::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
final class lifecycle_test extends \advanced_testcase {
    use fixture_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_fixture_hooks();
    }

    #[\Override]
    protected function tearDown(): void {
        features::reset_caches();
        parent::tearDown();
    }

    /**
     * purge() removes the flags of the component and keeps its approvals as evidence; a valid approval is closed at
     * the time of the uninstallation, a revoked one keeps its date, approvals of other components stay untouched
     * (OP-7.Z18, P5).
     */
    public function test_purge_removes_flags_and_keeps_approvals_of_component(): void {
        global $DB;
        $system = \context_system::instance();
        features::set_state('local_ltqfixture:reports', $system, false);
        $approval = features::record_approval(
            'local_ltqfixture:teamview',
            $system,
            'Consent',
            'Works council',
            'BV-1',
            0,
            ['completionstate']
        );
        $old = features::record_approval('local_ltqfixture:teamview', $system, 'Old consent', 'Works council');
        $DB->set_field('local_ltqconsole_approval', 'revokedat', 1000, ['id' => $old->get('id')]);
        $DB->insert_record('local_ltqconsole_flag', (object) [
            'feature' => 'local_ltqfixtureother:thing', 'contextid' => $system->id, 'state' => 1,
            'usermodified' => 0, 'timecreated' => time(), 'timemodified' => time(),
        ]);
        $DB->insert_record('local_ltqconsole_flag', (object) [
            'feature' => 'local_ltqfixture', 'contextid' => $system->id, 'state' => 1,
            'usermodified' => 0, 'timecreated' => time(), 'timemodified' => time(),
        ]);
        $other = $DB->insert_record('local_ltqconsole_approval', (object) [
            'feature' => 'local_ltqfixtureother:thing', 'contextid' => $system->id, 'legalbasis' => 'Other',
            'responsible' => 'Works council', 'approvedat' => 1, 'usermodified' => 0, 'timecreated' => 1,
            'timemodified' => 1,
        ]);
        $this->assertFalse(features::enabled('local_ltqfixture:reports'));
        $this->assertTrue(features::has_valid_approval('local_ltqfixture:teamview', $system));

        $before = time();
        // The uninstallation runs as another person than the one who recorded the approval (QA-C0.1.1-001).
        $operator = $this->getDataGenerator()->create_user();
        $this->setUser($operator);
        // Two flags removed, one valid approval closed.
        $sink = $this->redirectEvents();
        $this->assertSame(3, lifecycle::purge('local_ltqfixture'));
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqconsole\event\approval_revoked
        ));
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertSame((int) $approval->get('id'), (int) $events[0]->objectid);
        $this->assertSame((int) $operator->id, (int) $events[0]->userid);
        $this->assertSame((int) SYSCONTEXTID, (int) $events[0]->contextid);
        $this->assertSame(['feature' => 'local_ltqfixture:teamview', 'reason' => 'uninstall'], $events[0]->other);
        $this->assertSame(
            ['local_ltqfixtureother:thing'],
            array_values($DB->get_fieldset_select('local_ltqconsole_flag', 'feature', '1 = 1'))
        );
        $this->assertSame(3, $DB->count_records('local_ltqconsole_approval'));
        $kept = $DB->get_record('local_ltqconsole_approval', ['id' => $approval->get('id')]);
        $this->assertGreaterThanOrEqual($before, (int) $kept->revokedat);
        $this->assertSame('Consent', $kept->legalbasis);
        $this->assertSame('BV-1', $kept->documentref);
        $this->assertSame('["completionstate"]', $kept->scope);
        $this->assertSame((int) $operator->id, (int) $kept->usermodified);
        $this->assertSame((int) get_admin()->id, (int) $DB->get_field(
            'local_ltqconsole_approval',
            'usermodified',
            ['id' => $old->get('id')]
        ));
        $this->assertSame(1000, (int) $DB->get_field('local_ltqconsole_approval', 'revokedat', ['id' => $old->get('id')]));
        $this->assertNull($DB->get_field('local_ltqconsole_approval', 'revokedat', ['id' => $other]));
        $this->assertFalse(features::has_valid_approval('local_ltqfixture:teamview', $system));
        $this->assertTrue(features::enabled('local_ltqfixture:reports'));

        // A second run finds nothing to do and logs nothing.
        $sink = $this->redirectEvents();
        $this->assertSame(0, lifecycle::purge('local_ltqfixture'));
        $this->assertSame([], $sink->get_events());
        $sink->close();

        $this->expectException(\coding_exception::class);
        lifecycle::purge("local_x' OR 1=1");
    }

    public function test_uninstall_removes_user_preferences(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/ltqconsole/db/uninstall.php');
        $user = $this->getDataGenerator()->create_user();
        set_user_preference('local_ltqconsole_lastcontext', 5, $user);
        set_user_preference('local_ltqconsolex', 1, $user);
        set_user_preference('other_preference', 1, $user);

        $this->assertTrue(xmldb_local_ltqconsole_uninstall());
        $preferences = $DB->get_records_menu('user_preferences', ['userid' => $user->id], '', 'name, value');
        $this->assertArrayNotHasKey('local_ltqconsole_lastcontext', $preferences);
        $this->assertArrayHasKey('local_ltqconsolex', $preferences);
        $this->assertArrayHasKey('other_preference', $preferences);
    }

    public function test_core_removes_remaining_parts_on_uninstall(): void {
        // Tables, capabilities, cache definitions and web services are registered with the core,
        // which removes them in uninstall_plugin().
        // Plugins with a hard dependency on the console (local_ltqplatform) block the uninstallation while installed.
        $pluginman = \core_plugin_manager::instance();
        $dependants = $pluginman->other_plugins_that_require('local_ltqconsole');
        $this->assertSame($dependants === [], $pluginman->can_uninstall_plugin('local_ltqconsole'));
        $definitions = \core_cache\config::instance()->get_definitions();
        $this->assertArrayHasKey('local_ltqconsole/flags', $definitions);
        $this->assertArrayHasKey('local_ltqconsole/resolved', $definitions);
        $this->assertNotEmpty(get_capability_info('local/ltqconsole:approve'));
        $tables = (new \xmldb_file(__DIR__ . '/../db/install.xml'));
        $this->assertTrue($tables->loadXMLStructure());
        $names = array_map(fn($table) => $table->getName(), $tables->getStructure()->getTables());
        $this->assertSame(['local_ltqconsole_flag', 'local_ltqconsole_approval'], $names);
    }

    /**
     * Category A with subcategory A1 and a course in A1, target category D.
     *
     * @return array Contexts indexed by catA, catA1, course, catD and the category A record.
     */
    private function create_branch(): array {
        $generator = $this->getDataGenerator();
        $cata = $generator->create_category(['name' => 'A']);
        $cata1 = $generator->create_category(['name' => 'A1', 'parent' => $cata->id]);
        $catd = $generator->create_category(['name' => 'D']);
        $course = $generator->create_course(['category' => $cata1->id]);
        return [
            'catA' => \context_coursecat::instance($cata->id),
            'catA1' => \context_coursecat::instance($cata1->id),
            'course' => \context_course::instance($course->id),
            'catD' => \context_coursecat::instance($catd->id),
            'category' => $cata,
        ];
    }

    public function test_delete_full_removes_flags_of_the_whole_branch(): void {
        global $DB;
        $branch = $this->create_branch();
        features::set_state('local_ltqfixture:reports', $branch['catA'], false);
        features::set_state('local_ltqfixture:reports', $branch['catA1'], true);
        features::set_state('local_ltqfixture:badges', $branch['course'], true);
        features::set_state('local_ltqfixture:badges', $branch['catD'], true);
        $this->assertTrue(features::enabled('local_ltqfixture:badges', $branch['course']));

        \core_course_category::get($branch['category']->id)->delete_full(false);

        $this->assertSame(
            [(int) $branch['catD']->id],
            array_map('intval', $DB->get_fieldset_select('local_ltqconsole_flag', 'contextid', '1 = 1'))
        );
        $this->assertNull(features::get_own_state('local_ltqfixture:reports', $branch['catA']));
        $this->assertTrue(features::enabled('local_ltqfixture:badges', $branch['catD']));
    }

    public function test_delete_move_keeps_flags_of_moved_children(): void {
        global $DB;
        $branch = $this->create_branch();
        features::set_state('local_ltqfixture:badges', $branch['catA'], true);
        features::set_state('local_ltqfixture:reports', $branch['catA1'], true);
        features::set_state('local_ltqfixture:reports', $branch['catD'], false);
        features::set_state('local_ltqfixture:badges', $branch['course'], false);
        $this->assertTrue(features::enabled('local_ltqfixture:badges', $branch['catA1']));

        \core_course_category::get($branch['category']->id)->delete_move($branch['catD']->instanceid, false);

        $this->assertFalse($DB->record_exists('local_ltqconsole_flag', ['contextid' => $branch['catA']->id]));
        $this->assertTrue($DB->record_exists('local_ltqconsole_flag', ['contextid' => $branch['catA1']->id]));
        $this->assertTrue($DB->record_exists('local_ltqconsole_flag', ['contextid' => $branch['course']->id]));
        // A1 now lies below D: its own value stays, the value of A is gone.
        $movedcategory = \context_coursecat::instance($branch['catA1']->instanceid);
        $this->assertTrue(features::enabled('local_ltqfixture:reports', $movedcategory));
        $this->assertFalse(features::enabled('local_ltqfixture:badges', $movedcategory));
        $this->assertFalse(features::get_own_state('local_ltqfixture:badges', $branch['course']));
    }

    /**
     * Regression test for QA-0.1.0-003: approvals of deleted contexts can still be revoked.
     */
    public function test_revoke_approval_after_category_was_deleted(): void {
        $branch = $this->create_branch();
        $approval = features::record_approval('local_ltqfixture:teamview', $branch['catA'], 'Works agreement', 'Works council');
        $this->assertTrue(features::has_valid_approval('local_ltqfixture:teamview', $branch['catA1']));

        \core_course_category::get($branch['category']->id)->delete_full(false);
        $this->assertFalse(\context::instance_by_id($approval->get('contextid'), IGNORE_MISSING));

        $sink = $this->redirectEvents();
        $revoked = features::revoke_approval($approval->get('id'));
        $events = $sink->get_events();
        $sink->close();
        $this->assertFalse($revoked->is_active());
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\local_ltqconsole\event\approval_revoked::class, $events[0]);
        $this->assertSame((int) SYSCONTEXTID, (int) $events[0]->contextid);
    }

    /**
     * Approvals revoked longer than three years ago lose the reference to the person (pattern P5, QA-C0.1.1-002);
     * the evidence stays. Fixed test time, independent of the real clock.
     */
    public function test_pseudonymise_revoked_after_retention(): void {
        global $DB;
        // Only the records of this test, so that the fixed time never meets records stamped with the real clock.
        $DB->delete_records('local_ltqconsole_approval');
        $now = 1893456000;
        $limit = $now - lifecycle::APPROVAL_RETENTION_YEARS * YEARSECS;
        $user = $this->getDataGenerator()->create_user();
        $system = \context_system::instance();
        $ids = [];
        foreach (['due' => $limit, 'recent' => $limit + 1, 'active' => 0] as $key => $revokedat) {
            $ids[$key] = (int) $DB->insert_record('local_ltqconsole_approval', (object) [
                'feature' => 'local_ltqfixture:teamview', 'contextid' => $system->id, 'legalbasis' => 'Works agreement',
                'responsible' => 'Works council', 'documentref' => 'BV-' . $key, 'approvedat' => 1,
                'revokedat' => $revokedat ?: null, 'usermodified' => $user->id, 'timecreated' => 1, 'timemodified' => 1,
            ]);
        }
        $this->assertSame(1, lifecycle::pseudonymise_revoked($now));
        $due = $DB->get_record('local_ltqconsole_approval', ['id' => $ids['due']]);
        $this->assertSame(0, (int) $due->usermodified);
        $this->assertSame('BV-due', $due->documentref);
        $this->assertSame($limit, (int) $due->revokedat);
        $this->assertSame((int) $user->id, (int) $DB->get_field(
            'local_ltqconsole_approval',
            'usermodified',
            ['id' => $ids['recent']]
        ));
        $this->assertSame((int) $user->id, (int) $DB->get_field(
            'local_ltqconsole_approval',
            'usermodified',
            ['id' => $ids['active']]
        ));
        $this->assertSame(0, lifecycle::pseudonymise_revoked($now));

        // The scheduled task is registered and runs the same function.
        $task = \core\task\manager::get_scheduled_task(\local_ltqconsole\task\pseudonymise_approvals::class);
        $this->assertInstanceOf(\local_ltqconsole\task\pseudonymise_approvals::class, $task);
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertSame(0, (int) $DB->get_field('local_ltqconsole_approval', 'usermodified', ['id' => $ids['due']]));
    }

    public function test_uninstall_removes_tables_capabilities_and_settings(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/adminlib.php');
        $dbman = $DB->get_manager();
        $tables = ['local_ltqconsole_flag', 'local_ltqconsole_approval'];
        set_config('packagefeatures', '[]', 'local_ltqconsole');
        $version = get_config('local_ltqconsole', 'version');
        $before = $DB->get_tables(false);
        foreach ($tables as $table) {
            $this->assertArrayHasKey($table, $before);
        }
        $this->assertNotEmpty(get_capability_info('local/ltqconsole:approve'));

        ob_start();
        uninstall_plugin('local', 'ltqconsole');
        ob_end_clean();

        $after = $DB->get_tables(false);
        $this->assertSame(array_values(array_diff(array_keys($before), $tables)), array_values(array_keys($after)));
        $this->assertFalse($DB->record_exists('capabilities', ['component' => 'local_ltqconsole']));
        $this->assertFalse($DB->record_exists('config_plugins', ['plugin' => 'local_ltqconsole']));
        $this->assertFalse($DB->record_exists('external_functions', ['component' => 'local_ltqconsole']));

        // Restore the plugin so that the following tests find it installed.
        $dbman->install_from_xmldb_file(__DIR__ . '/../db/install.xml');
        update_capabilities('local_ltqconsole');
        require_once($CFG->libdir . '/upgradelib.php');
        external_update_descriptions('local_ltqconsole');
        set_config('version', $version, 'local_ltqconsole');
        \core_plugin_manager::reset_caches();
        purge_all_caches();
        $this->assertEquals($before, $DB->get_tables(false));
    }

    public function test_deleting_course_removes_its_flags(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $category = $this->getDataGenerator()->create_category();
        $coursecontext = \context_course::instance($course->id);
        $categorycontext = \context_coursecat::instance($category->id);
        features::set_state('local_ltqfixture:reports', $coursecontext, false);
        features::set_state('local_ltqfixture:reports', $categorycontext, false);
        features::set_state('local_ltqfixture:reports', \context_system::instance(), true);
        $this->assertSame(3, $DB->count_records('local_ltqconsole_flag'));

        delete_course($course, false);
        $this->assertFalse($DB->record_exists('local_ltqconsole_flag', ['contextid' => $coursecontext->id]));

        \core_course_category::get($category->id)->delete_full(false);
        $this->assertFalse($DB->record_exists('local_ltqconsole_flag', ['contextid' => $categorycontext->id]));
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag'));
        $this->assertSame(0, lifecycle::purge_context($categorycontext->id));
    }
}
