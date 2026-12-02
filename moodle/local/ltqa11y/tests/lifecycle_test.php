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

namespace local_ltqa11y;

use local_ltqa11y\local\compat;
use local_ltqa11y\local\observer;
use local_ltqa11y\local\report;
use local_ltqa11y\local\statement;
use local_ltqa11y\tests\a11y_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/a11y_testcase.php');

/**
 * Tests of installation, uninstallation, the observer for deleted accounts and the definitions of the plugin.
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqa11y_uninstall')]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqa11y_install')]
final class lifecycle_test extends a11y_testcase {
    /**
     * The installation created tables, capabilities, external functions, message providers, the task, the cache
     * definition, the hook callbacks and the signing key.
     */
    public function test_installation(): void {
        global $CFG, $DB;
        $manager = $DB->get_manager();
        $this->assertTrue($manager->table_exists(statement::TABLE));
        $this->assertTrue($manager->table_exists(report::TABLE));
        foreach (['managestatement', 'managereports'] as $capability) {
            $this->assertTrue($DB->record_exists('capabilities', ['name' => 'local/ltqa11y:' . $capability]));
        }
        $this->assertFalse(\core_external\external_api::external_function_info('local_ltqa11y_submit_report')
            ->loginrequired);
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqa11y_update_report']));
        foreach (['newreport', 'reportreceived', 'reportupdated'] as $provider) {
            $this->assertTrue($DB->record_exists('message_providers', ['component' => 'local_ltqa11y',
                'name' => $provider]));
        }
        $this->assertNotNull(\core\task\manager::get_scheduled_task(\local_ltqa11y\task\delete_expired_reports::class));
        $this->assertInstanceOf(\cache_application::class, \cache::make('local_ltqa11y', 'ratelimit'));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqa11y\hook\known_limitations::class);
        $this->assertContains('local_ltqa11y', array_column($callbacks, 'component'));
        $this->assertSame(64, strlen((string) get_config('local_ltqa11y', 'secret')));

        unset_config('secret', 'local_ltqa11y');
        require_once($CFG->dirroot . '/local/ltqa11y/db/install.php');
        $this->assertTrue(xmldb_local_ltqa11y_install());
        $this->assertSame(64, strlen((string) get_config('local_ltqa11y', 'secret')));
    }

    /**
     * Deleting an account removes it from reports and statements.
     */
    public function test_user_deleted(): void {
        $user = $this->getDataGenerator()->create_user();
        $created = report::create($this->report_data(['contactemail' => 'pat@example.org']), (int) $user->id);
        statement::save_draft('en', statement::new_document('en'), (int) $user->id);
        delete_user($user);
        $record = report::get((int) $created->id);
        $this->assertSame(0, (int) $record->userid);
        $this->assertNull($record->contactemail);
        $this->assertSame(0, (int) statement::get_draft('en')->usermodified);
    }

    /**
     * The uninstallation removes the flags of the control console; the core removes tables and definitions.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => compat::FEATURE]));
        require_once($CFG->dirroot . '/local/ltqa11y/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqa11y_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => compat::FEATURE]));
    }

    /**
     * Language files have the same keys in alphabetical order.
     */
    public function test_language_files(): void {
        global $CFG;
        $keys = [];
        foreach (['en', 'de'] as $lang) {
            $string = [];
            include($CFG->dirroot . '/local/ltqa11y/lang/' . $lang . '/local_ltqa11y.php');
            $keys[$lang] = array_keys($string);
            $sorted = $keys[$lang];
            sort($sorted, SORT_STRING);
            $this->assertSame($sorted, $keys[$lang], $lang);
        }
        $this->assertSame($keys['en'], $keys['de']);
    }
}
