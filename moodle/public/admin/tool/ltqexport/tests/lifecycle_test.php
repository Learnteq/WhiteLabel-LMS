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

namespace tool_ltqexport;

use tool_ltqexport\local\compat;
use tool_ltqexport\local\job;
use tool_ltqexport\tests\export_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/export_testcase.php');

/**
 * Tests of installation, uninstallation, feature flag, events, navigation and the definitions of the plugin.
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(event\export_started::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(event\export_completed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(event\export_downloaded::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_tool_ltqexport_uninstall')]
#[\PHPUnit\Framework\Attributes\CoversFunction('tool_ltqexport_extend_navigation_category_settings')]
#[\PHPUnit\Framework\Attributes\CoversFunction('tool_ltqexport_pluginfile')]
final class lifecycle_test extends export_testcase {
    /**
     * The installation created tables, capabilities, external functions, the message provider, the tasks and the
     * feature key.
     */
    public function test_installation(): void {
        global $DB;
        $manager = $DB->get_manager();
        $this->assertTrue($manager->table_exists(job::TABLE));
        $this->assertTrue($manager->table_exists(job::ITEMS));
        foreach (['export', 'exportuserdata'] as $capability) {
            $this->assertTrue($DB->record_exists('capabilities', ['name' => 'tool/ltqexport:' . $capability,
                'contextlevel' => CONTEXT_COURSECAT]));
        }
        foreach (['tool_ltqexport_start_job', 'tool_ltqexport_get_jobs'] as $function) {
            $this->assertTrue($DB->record_exists('external_functions', ['name' => $function]));
        }
        $this->assertTrue($DB->record_exists('message_providers', ['component' => 'tool_ltqexport',
            'name' => 'exportfinished']));
        $this->assertNotNull(\core\task\manager::get_scheduled_task(\tool_ltqexport\task\cleanup_exports::class));
        $this->assertTrue(\local_ltqconsole\api\features::is_declared(compat::FEATURE));
        $this->assertTrue(compat::feature_enabled());
        $this->assertSame('1', (string) get_config('tool_ltqexport', 'expireafterdownload'));
        $this->assertSame((string) (7 * DAYSECS), (string) get_config('tool_ltqexport', 'filelifetime'));
    }

    /**
     * The data counter of the console counts available packages only.
     */
    public function test_count_packages(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->start_list([$course->id]);
        $this->assertSame(0, local\hook_callbacks::count_packages(\context_system::instance()));
        $this->run_export_tasks();
        $this->assertSame(1, local\hook_callbacks::count_packages(\context_system::instance()));
        $this->assertSame(0, local\hook_callbacks::count_packages(\context_coursecat::instance(
            (int) $course->category
        )));
    }

    /**
     * The uninstallation removes the flags of the control console; the core removes tables, files and tasks.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        \local_ltqconsole\api\features::set_state(compat::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => compat::FEATURE]));
        require_once($CFG->dirroot . '/admin/tool/ltqexport/db/uninstall.php');
        $this->assertTrue(xmldb_tool_ltqexport_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => compat::FEATURE]));
    }

    /**
     * Events carry the documented fields of other and valid catalogue information.
     */
    public function test_events(): void {
        $course = $this->getDataGenerator()->create_course();
        $job = $this->start_list([$course->id]);
        $this->run_export_tasks();
        $job = job::get((int) $job->id);
        foreach ([event\export_started::class, event\export_completed::class, event\export_downloaded::class] as $class) {
            $event = $class::create_from_job($job);
            $schema = $class::get_other_schema();
            $this->assertSame($schema['required'], array_keys($event->other));
            foreach ($event->other as $key => $value) {
                $this->assertSame($schema['properties'][$key]['type'], is_int($value) ? 'integer' : 'string');
            }
            $this->assertSame(
                ['personaldata' => false, 'auditcategory' => 'export', 'since' => '0.1.0'],
                $class::get_catalog_info()
            );
            $this->assertInstanceOf(\moodle_url::class, $event->get_url());
            $this->assertNotEmpty($event->get_description());
            $this->assertNotEmpty($class::get_name());
        }
        $this->assertSame('done', event\export_completed::create_from_job($job)->other['status']);
    }

    /**
     * The link in the settings of a category appears only with the right and the feature.
     */
    public function test_category_navigation(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/admin/tool/ltqexport/lib.php');
        $category = $this->getDataGenerator()->create_category();
        $context = \context_coursecat::instance($category->id);
        $PAGE->set_url('/course/index.php');
        $node = \navigation_node::create('root');
        tool_ltqexport_extend_navigation_category_settings($node, $context);
        $this->assertNotFalse($node->find('tool_ltqexport', \navigation_node::TYPE_SETTING));

        $node = \navigation_node::create('root');
        compat::override_for_testing(['feature' => false]);
        tool_ltqexport_extend_navigation_category_settings($node, $context);
        $this->assertFalse($node->find('tool_ltqexport', \navigation_node::TYPE_SETTING));

        compat::override_for_testing(null);
        $this->setUser($this->getDataGenerator()->create_user());
        $node = \navigation_node::create('root');
        tool_ltqexport_extend_navigation_category_settings($node, $context);
        $this->assertFalse($node->find('tool_ltqexport', \navigation_node::TYPE_SETTING));
    }

    /**
     * The file callback serves nothing outside of the export area and the system context.
     */
    public function test_pluginfile_refuses_other_areas(): void {
        global $CFG;
        require_once($CFG->dirroot . '/admin/tool/ltqexport/lib.php');
        $course = get_site();
        $this->assertFalse(tool_ltqexport_pluginfile(
            $course,
            null,
            \context_system::instance(),
            'course',
            [1, 'a.mbz'],
            true
        ));
        $this->assertFalse(tool_ltqexport_pluginfile(
            $course,
            null,
            \context_course::instance(SITEID),
            'export',
            [1, 'a.zip'],
            true
        ));
    }

    /**
     * Language files have the same keys in alphabetical order.
     */
    public function test_language_files(): void {
        global $CFG;
        $keys = [];
        foreach (['en', 'de'] as $lang) {
            $string = [];
            include($CFG->dirroot . '/admin/tool/ltqexport/lang/' . $lang . '/tool_ltqexport.php');
            $keys[$lang] = array_keys($string);
            $sorted = $keys[$lang];
            sort($sorted, SORT_STRING);
            $this->assertSame($sorted, $keys[$lang], $lang);
        }
        $this->assertSame($keys['en'], $keys['de']);
    }
}
