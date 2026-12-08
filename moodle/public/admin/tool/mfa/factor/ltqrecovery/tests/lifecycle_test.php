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

namespace factor_ltqrecovery;

use factor_ltqrecovery\local\code_manager;
use factor_ltqrecovery\local\compat;
use factor_ltqrecovery\local\hook_callbacks;
use factor_ltqrecovery\tests\recovery_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/recovery_testcase.php');

/**
 * Tests of installation, feature key, message providers and uninstallation.
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_factor_ltqrecovery_uninstall')]
final class lifecycle_test extends recovery_testcase {
    /**
     * The installation creates no table, registers the hook callback, both message providers and the defaults; the
     * factor is off until an admin enables it.
     */
    public function test_installation(): void {
        global $DB;
        $tables = array_filter($DB->get_tables(), fn($table) => str_starts_with($table, 'factor_ltqrecovery'));
        $this->assertSame([], array_values($tables));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class);
        $this->assertContains('factor_ltqrecovery', array_column($callbacks, 'component'));
        $providers = $DB->get_fieldset_select('message_providers', 'name', 'component = ?', ['factor_ltqrecovery']);
        sort($providers);
        $this->assertSame(['codesgenerated', 'codeused'], $providers);
        $plugin = \core_plugin_manager::instance()->get_plugin_info('factor_ltqrecovery');
        $this->assertNotNull($plugin);
        $this->assertTrue($plugin->is_uninstall_allowed());
        $this->assertSame('10', (string) get_config('factor_ltqrecovery', 'codecount'));
        $this->assertSame('3', (string) get_config('factor_ltqrecovery', 'warnthreshold'));
        $this->assertSame('300', (string) get_config('factor_ltqrecovery', 'reauthwindow'));
    }

    /**
     * The feature key is declared, on by default and only switchable for the whole site.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(compat::FEATURE));
        $declaration = $features::get_declaration(compat::FEATURE);
        $this->assertTrue($declaration->default);
        $this->assertSame([CONTEXT_SYSTEM], $declaration->levels);
        $this->assertTrue(compat::feature_enabled());
        $features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertFalse(compat::feature_enabled());
        $this->assertFalse(\tool_mfa\plugininfo\factor::get_factor('ltqrecovery')->is_enabled());
    }

    /**
     * The uninstallation removes all rows of the factor, also of other persons, and the flags of the console; other
     * factors stay.
     */
    public function test_uninstall(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/admin/tool/mfa/factor/ltqrecovery/db/uninstall.php');
        $this->generate();
        $other = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('factor_ltqrecovery')->create_codes([
            'userid' => $other->id,
            'codes' => ['AAAA-BBBB-CCCC', 'DDDD-EEEE-FFFF'],
        ]);
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertTrue(xmldb_factor_ltqrecovery_uninstall());
        $this->assertFalse($DB->record_exists('tool_mfa', ['factor' => code_manager::FACTOR]));
        $this->assertTrue($DB->record_exists('tool_mfa', ['factor' => 'totp']));
        $this->assertTrue(compat::feature_enabled());
    }
}
