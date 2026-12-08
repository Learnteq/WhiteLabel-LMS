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

namespace local_ltqtemplates;

use local_ltqtemplates\local\access;
use local_ltqtemplates\local\creator;
use local_ltqtemplates\local\hook_callbacks;
use local_ltqtemplates\local\observer;
use local_ltqtemplates\local\repository;
use local_ltqtemplates\tests\templates_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/templates_testcase.php');

/**
 * Tests of installation, uninstallation, feature declaration and the observers that keep the data consistent.
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqtemplates_uninstall')]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqtemplates_install')]
final class lifecycle_test extends templates_testcase {
    /**
     * The installation created the tables and registered capabilities, external functions, hook callbacks and
     * observers; in the test installation no starter template exists and nothing is pending.
     */
    public function test_installation(): void {
        global $CFG, $DB;
        $manager = $DB->get_manager();
        foreach ([repository::TPL, repository::VER, repository::CAT, repository::USE] as $table) {
            $this->assertTrue($manager->table_exists($table), $table);
        }
        $this->assertTrue($DB->record_exists('capabilities', ['name' => access::CAP_USE]));
        $this->assertTrue($DB->record_exists('capabilities', ['name' => access::CAP_MANAGE]));
        foreach (['get_templates', 'create_course', 'publish_template', 'get_job_status'] as $function) {
            $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqtemplates_' . $function]));
        }
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\core_course\hook\after_form_definition::class);
        $this->assertContains('local_ltqtemplates', array_column($callbacks, 'component'));
        $this->assertSame(0, $DB->count_records(repository::TPL));
        $this->assertFalse(\local_ltqtemplates\local\starter\installer::is_pending());

        // The install function skips the starter templates in test installations.
        require_once($CFG->dirroot . '/local/ltqtemplates/db/install.php');
        $this->assertTrue(xmldb_local_ltqtemplates_install());
        $this->assertSame(0, $DB->count_records('task_adhoc', ['component' => 'local_ltqtemplates']));
    }

    /**
     * The control console knows the feature key, on by default and switchable down to a course, and counts
     * templates.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(access::FEATURE));
        $this->assertTrue($features::enabled(access::FEATURE));
        $declaration = $features::get_declaration(access::FEATURE);
        $this->assertContains(CONTEXT_COURSECAT, $declaration->levels);
        $this->assertContains(CONTEXT_COURSE, $declaration->levels);

        $category = $this->getDataGenerator()->create_category();
        $source = $this->create_source_course(['category' => $category->id]);
        $this->publish($source, [(int) $category->id]);
        $this->publish($this->create_source_course(['shortname' => 'second']), [0]);
        $this->assertSame(2, $features::count_data(access::FEATURE, \context_system::instance()));
        $this->assertSame(1, $features::count_data(access::FEATURE, \context_coursecat::instance($category->id)));
        $this->assertSame(1, $features::count_data(access::FEATURE, \context_course::instance($source->id)));
    }

    /**
     * Deleting the source course keeps the template without source; deleting a created course removes its origin;
     * deleting a category removes its releases; deleting a person removes the person from all records.
     */
    public function test_observers(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        $source = $this->create_source_course();
        $author = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($author->id, $source->id, 'manager');
        $this->setUser($author);
        $template = $this->publish($source, [(int) $category->id, 0]);
        $this->setAdminUser();
        $creator = $this->getDataGenerator()->create_user();
        $created = creator::create_unchecked($template, 'Created', '', (int) $category->id, (int) $creator->id)['course'];

        delete_course($source, false);
        $this->assertNull($DB->get_field(repository::TPL, 'sourcecourseid', ['id' => $template->id]));
        $this->assertTrue($DB->record_exists(repository::VER, ['tplid' => $template->id]));

        delete_user($creator);
        $this->assertSame(0, (int) $DB->get_field(repository::USE, 'userid', ['courseid' => $created->id]));
        delete_user($author);
        $this->assertSame(0, (int) $DB->get_field(repository::TPL, 'usermodified', ['id' => $template->id]));
        $this->assertSame(0, (int) $DB->get_field(repository::VER, 'userid', ['tplid' => $template->id]));

        delete_course($created, false);
        $this->assertFalse($DB->record_exists(repository::USE, ['courseid' => $created->id]));

        \core_course_category::get($category->id)->delete_full(false);
        $this->assertSame([0], array_keys(repository::categories((int) $template->id)));
    }

    /**
     * The uninstallation removes the flags of the control console.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $category = $this->getDataGenerator()->create_category();
        \local_ltqconsole\api\features::set_state(access::FEATURE, \context_coursecat::instance($category->id), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => access::FEATURE]));
        require_once($CFG->dirroot . '/local/ltqtemplates/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqtemplates_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => access::FEATURE]));
    }
}
