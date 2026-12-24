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

namespace tool_ltqpresets;

use tool_ltqpresets\local\engine;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/presets_setup.php');

/**
 * Test of the uninstallation (US-E29-010).
 *
 * @package    tool_ltqpresets
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class lifecycle_test extends \advanced_testcase {
    use presets_setup;

    #[\Override]
    protected function tearDown(): void {
        $this->reset_presets_state();
        parent::tearDown();
    }

    /**
     * After a preset was applied, the uninstallation leaves no table, setting, file, capability or task behind, and
     * the tables can be installed again. The plugin needs no db/uninstall.php, the core removes all of it.
     */
    public function test_uninstall_leaves_no_data(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $component = 'tool_ltqpresets';
        $tables = ['tool_ltqpresets_run', 'tool_ltqpresets_change', 'tool_ltqpresets_preset'];
        set_config('enablegravatar', 0);
        $result = (new engine())->apply($this->make_preset([
            'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => true]],
        ]), engine::ORIGIN_UI);
        $this->assertNotNull(engine::get_preset_file($result->runid));
        set_config('behattestvalue', '1', $component);
        $version = get_config($component, 'version');
        $before = $DB->get_tables(false);
        foreach ($tables as $table) {
            $this->assertArrayHasKey($table, $before);
        }
        $this->assertNotEmpty(get_capability_info('tool/ltqpresets:manage'));
        $this->assertTrue($DB->record_exists('task_scheduled', ['component' => $component]));

        try {
            ob_start();
            uninstall_plugin('tool', 'ltqpresets');
            ob_end_clean();

            $after = $DB->get_tables(false);
            $this->assertEqualsCanonicalizing(array_diff(array_keys($before), $tables), array_keys($after));
            foreach (
                ['config_plugins' => 'plugin', 'files' => 'component', 'capabilities' => 'component',
                'task_scheduled' => 'component', 'task_adhoc' => 'component'] as $table => $column
            ) {
                $this->assertFalse($DB->record_exists($table, [$column => $component]), $table);
            }
            $this->assertFalse($DB->record_exists('role_capabilities', ['capability' => 'tool/ltqpresets:manage']));
            // The setting applied by the preset belongs to the core and stays.
            $this->assertSame('1', get_config('core', 'enablegravatar'));
        } finally {
            // Restore the plugin so that the following tests find it installed.
            if (!$DB->get_manager()->table_exists($tables[0])) {
                $DB->get_manager()->install_from_xmldb_file(__DIR__ . '/../db/install.xml');
            }
            update_capabilities($component);
            \core\task\manager::reset_scheduled_tasks_for_component($component);
            set_config('version', $version, $component);
            \core_plugin_manager::reset_caches();
            purge_all_caches();
        }
        $this->assertEqualsCanonicalizing($before, $DB->get_tables(false));
        $this->assertSame(0, $DB->count_records('tool_ltqpresets_run'));
    }
}
