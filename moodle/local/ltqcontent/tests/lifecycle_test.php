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

namespace local_ltqcontent;

use local_ltqcontent\api\metadata;
use local_ltqcontent\tests\content_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/content_testcase.php');

/**
 * Tests of installation, uninstallation and the feature declarations.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqcontent\local\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqcontent_uninstall')]
final class lifecycle_test extends content_testcase {
    /**
     * The installation created the tables, the service (off) and the external functions.
     */
    public function test_installation(): void {
        global $DB;
        $dbman = $DB->get_manager();
        foreach (['local_ltqcontent_meta', 'local_ltqcontent_profile', 'local_ltqcontent_profmap'] as $table) {
            $this->assertTrue($dbman->table_exists($table));
        }
        $service = $DB->get_record('external_services', ['shortname' => 'ltq_integration'], '*', MUST_EXIST);
        $this->assertEquals(0, $service->enabled);
        $this->assertSame('local_ltqcontent', $service->component);
        $this->assertSame(4, $DB->count_records('external_services_functions', ['externalserviceid' => $service->id]));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqcontent_save_fieldprofile']));
    }

    /**
     * The control console knows both feature keys; the data counter counts the metadata of a context.
     */
    public function test_features(): void {
        $this->setAdminUser();
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared('local_ltqcontent:metadata'));
        $this->assertTrue($features::is_declared('local_ltqcontent:contentapi'));
        $this->assertTrue($features::enabled('local_ltqcontent:metadata'));
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        metadata::set(\context_course::instance($course->id), ['level' => 'advanced']);
        metadata::set(\context_module::instance($page->cmid), ['level' => 'advanced']);
        $this->assertSame(2, local\hook_callbacks::count_metadata(\context_course::instance($course->id)));
        $this->assertSame(2, local\hook_callbacks::count_metadata(\context_system::instance()));
        $this->assertSame(0, local\hook_callbacks::count_metadata(
            \context_course::instance($this->getDataGenerator()->create_course()->id)
        ));
    }

    /**
     * The uninstallation removes custom reports of the report source and the flags of the control console; the core
     * then drops the tables.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report(['name' => 'Metadata',
            'source' => reportbuilder\datasource\content_metadata::class, 'default' => 1]);
        $other = $generator->create_report(['name' => 'Courses',
            'source' => \core_course\reportbuilder\datasource\courses::class, 'default' => 0]);
        $course = $this->getDataGenerator()->create_course();
        \local_ltqconsole\api\features::set_state('local_ltqcontent:metadata', \context_course::instance($course->id), false);
        $flags = 'feature LIKE :prefix';
        $this->assertSame(1, $DB->count_records_select('local_ltqconsole_flag', $flags, ['prefix' => 'local_ltqcontent:%']));
        require_once($CFG->dirroot . '/local/ltqcontent/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqcontent_uninstall());
        $this->assertFalse($DB->record_exists('reportbuilder_report', ['id' => $report->get('id')]));
        $this->assertTrue($DB->record_exists('reportbuilder_report', ['id' => $other->get('id')]));
        // The flags of the control console are removed too (QA-C0.1.0-013).
        $this->assertSame(0, $DB->count_records_select('local_ltqconsole_flag', $flags, ['prefix' => 'local_ltqcontent:%']));
    }
}
