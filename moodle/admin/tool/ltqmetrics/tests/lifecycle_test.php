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

namespace tool_ltqmetrics;

use tool_ltqmetrics\local\registry;

/**
 * Test of the uninstallation (US-E29-010).
 *
 * @package    tool_ltqmetrics
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class lifecycle_test extends \advanced_testcase {
    /**
     * After the endpoint was configured and values were collected, the uninstallation leaves no setting, task or
     * cached value behind. The plugin needs no db/uninstall.php, the core removes all of it.
     */
    public function test_uninstall_leaves_no_data(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $component = 'tool_ltqmetrics';
        set_config('enabled', 1, $component);
        set_config('token', \core\encryption::encrypt('Setting-Token-1234567890'), $component);
        registry::collect(true);
        $this->assertTrue(registry::collect()['status']['build']['cached']);
        $version = get_config($component, 'version');
        $before = $DB->get_tables(false);
        $this->assertTrue($DB->record_exists('task_scheduled', ['component' => $component]));

        ob_start();
        uninstall_plugin('tool', 'ltqmetrics');
        ob_end_clean();

        foreach (
            ['config_plugins' => 'plugin', 'files' => 'component', 'capabilities' => 'component',
            'task_scheduled' => 'component', 'task_adhoc' => 'component'] as $table => $column
        ) {
            $this->assertFalse($DB->record_exists($table, [$column => $component]), $table);
        }
        $this->assertEquals($before, $DB->get_tables(false));
        // Collected again, not taken from the cache.
        $this->assertFalse(registry::collect()['status']['build']['cached']);

        // Restore the plugin so that the following tests find it installed.
        \core\task\manager::reset_scheduled_tasks_for_component($component);
        set_config('version', $version, $component);
        \core_plugin_manager::reset_caches();
        purge_all_caches();
    }
}
