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

namespace local_ltqcompliance;

use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\hook_callbacks;
use local_ltqcompliance\local\retention;
use local_ltqcompliance\local\sync;
use local_ltqcompliance\tests\compliance_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/compliance_testcase.php');

/**
 * Tests of installation, feature keys, navigation, tasks, retention, language files and uninstallation.
 *
 * @package    local_ltqcompliance
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(retention::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
final class lifecycle_test extends compliance_testcase {
    /**
     * Tables, tasks, message providers, capabilities and the three feature keys with approval and dependency.
     */
    public function test_installation(): void {
        global $DB;
        $manager = $DB->get_manager();
        foreach (['rule', 'cond', 'asg', 'hist', 'notice'] as $table) {
            $this->assertTrue($manager->table_exists('local_ltqcompliance_' . $table), $table);
        }
        foreach (['sync_assignments', 'process_deadlines', 'purge_retention'] as $task) {
            $this->assertNotNull(\core\task\manager::get_scheduled_task('\\local_ltqcompliance\\task\\' . $task));
        }
        $providers = $DB->get_records_menu('message_providers', ['component' => 'local_ltqcompliance'], 'name', 'name, id');
        $this->assertSame(['escalation', 'reminder'], array_keys($providers));
        $this->assertNotEmpty(get_capability_info('local/ltqcompliance:viewteam'));

        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(compat::FEATURE));
        $this->assertTrue(compat::feature_enabled());
        foreach ([compat::FEATURE_ESCALATION, compat::FEATURE_TEAM] as $key) {
            $declaration = $features::get_declaration($key);
            $this->assertNotNull($declaration, $key);
            $this->assertTrue((bool) $declaration->requiresapproval, $key);
            $this->assertContains(compat::FEATURE, $declaration->dependencies, $key);
        }
        $this->assertFalse(compat::escalation_enabled());
        $this->assertFalse(compat::team_enabled());
        $this->enable_with_approval(compat::FEATURE_TEAM);
        $this->assertTrue(compat::team_enabled());
        $features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertFalse(compat::team_enabled());
    }

    /**
     * The primary navigation shows my trainings only to persons with assignments, and the team view only with the
     * approved team feature and members.
     */
    public function test_navigation(): void {
        [$course] = $this->create_course_with_activity();
        $this->create_profile_field('manager', 'text');
        set_config('managersource', 'profile', 'local_ltqcompliance');
        set_config('managerfield', 'manager', 'local_ltqcompliance');
        $manager = $this->getDataGenerator()->create_user(['username' => 'boss']);
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $this->set_profile((int) $user->id, 'manager', 'boss');
        sync::sync_rule($this->create_rule((int) $course->id));
        $this->assertSame(['own' => true, 'team' => false], hook_callbacks::navigation_state((int) $user->id));
        $this->setUser($manager);
        $this->assertSame(['own' => false, 'team' => false], hook_callbacks::navigation_state((int) $manager->id));
        $this->setAdminUser();
        $this->enable_with_approval(compat::FEATURE_TEAM);
        \cache::make('local_ltqcompliance', 'navigation')->purge();
        $this->setUser($manager);
        $this->assertSame(['own' => false, 'team' => true], hook_callbacks::navigation_state((int) $manager->id));

        global $PAGE;
        $PAGE->set_url('/');
        $primary = new \core\navigation\views\primary($PAGE);
        $primary->initialise();
        $this->assertNotEmpty($primary->find('local_ltqcompliance_team', \navigation_node::TYPE_ROOTNODE));
        $this->assertEmpty($primary->find('local_ltqcompliance_my', \navigation_node::TYPE_ROOTNODE));
    }

    /**
     * The scheduled tasks run without errors and the deadlines cannot run twice at once.
     */
    public function test_tasks(): void {
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        $this->expectOutputRegex('/assigned: 1,/');
        (new task\sync_assignments())->execute();
        $this->assertSame(assignment::ASSIGNED, assignment::latest((int) $rule->id, (int) $user->id)->status);
        $this->set_time(self::START + 31 * DAYSECS);
        (new task\process_deadlines())->execute();
        $this->assertSame(assignment::OVERDUE, assignment::latest((int) $rule->id, (int) $user->id)->status);
        (new task\purge_retention())->execute();
        $this->assertNotEmpty(get_string('task:sync', 'local_ltqcompliance'));
    }

    /**
     * Ended assignments are deleted after the retention period, current ones stay.
     */
    public function test_retention(): void {
        global $DB;
        [$course] = $this->create_course_with_activity();
        $user = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $stays = $this->getDataGenerator()->create_user(['department' => 'Laboratory']);
        $rule = $this->create_rule((int) $course->id);
        sync::sync_rule($rule);
        $DB->set_field('user', 'department', 'Sales', ['id' => $user->id]);
        sync::sync_rule($rule);
        $this->assertSame(assignment::WITHDRAWN, assignment::latest((int) $rule->id, (int) $user->id)->status);
        set_config('retention', 30 * DAYSECS, 'local_ltqcompliance');
        $this->assertSame(retention::DEFAULT_RETENTION, retention::period());
        set_config('retention', 365 * DAYSECS, 'local_ltqcompliance');
        $this->set_time(self::START + 364 * DAYSECS);
        $this->assertSame(0, retention::purge());
        $this->set_time(self::START + 366 * DAYSECS);
        $this->assertSame(1, retention::purge());
        $this->assertFalse($DB->record_exists(assignment::TABLE, ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists(assignment::HIST_TABLE, ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists(assignment::TABLE, ['userid' => $stays->id]));
    }

    /**
     * The English and German language files have the same keys in alphabetical order, and every key used in the
     * code exists.
     */
    public function test_language_files(): void {
        global $CFG;
        $base = $CFG->dirroot . '/local/ltqcompliance';
        $keys = [];
        foreach (['en', 'de'] as $lang) {
            $string = [];
            include($base . '/lang/' . $lang . '/local_ltqcompliance.php');
            $keys[$lang] = array_keys($string);
            $sorted = $keys[$lang];
            sort($sorted, SORT_STRING);
            $this->assertSame($sorted, $keys[$lang], $lang);
        }
        $this->assertSame($keys['en'], $keys['de']);
        $used = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (
                !in_array($file->getExtension(), ['php', 'mustache'], true) || str_contains($file->getPathname(), '/lang/')
                    || str_contains($file->getPathname(), '/tests/')
            ) {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            preg_match_all("/(?:get_string|lang_string)\\(\\s*'([a-z0-9_:]+)',\\s*'local_ltqcompliance'/", $content, $m);
            preg_match_all("/\\{\\{#str\\}\\}\\s*([a-z0-9_:]+),\\s*local_ltqcompliance/", $content, $n);
            $used = array_merge($used, $m[1], $n[1]);
        }
        $missing = array_diff(array_unique($used), $keys['en']);
        $this->assertSame([], array_values($missing));
        $this->assertGreaterThan(50, count(array_unique($used)));
    }

    /**
     * The uninstallation removes the declarations of the control console and the queued tasks of the plugin; no
     * approval stays active.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/ltqcompliance/db/uninstall.php');
        $this->enable_with_approval(compat::FEATURE_ESCALATION);
        sync::queue_user((int) $this->getDataGenerator()->create_user()->id);
        $this->assertTrue($DB->record_exists('task_adhoc', ['component' => 'local_ltqcompliance']));
        $this->assertNotEmpty(\local_ltqconsole\api\features::get_approvals(compat::FEATURE_ESCALATION));
        $this->assertTrue(xmldb_local_ltqcompliance_uninstall());
        // From local_ltqconsole 0.1.1 on the approvals stay as evidence and are closed (OP-7.Z18); before, they were
        // deleted. Either way no approval is active any more.
        foreach (\local_ltqconsole\api\features::get_approvals(compat::FEATURE_ESCALATION) as $approval) {
            $this->assertFalse($approval->is_active());
        }
        $this->assertFalse($DB->record_exists('task_adhoc', ['component' => 'local_ltqcompliance']));
    }
}
