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

namespace local_ltqpaths;

use local_ltqpaths\local\hook_callbacks;
use local_ltqpaths\local\sequencer;
use local_ltqpaths\tests\paths_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/paths_testcase.php');

/**
 * Tests of installation, uninstallation, the feature declaration and the navigation.
 *
 * @package    local_ltqpaths
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqpaths\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqpaths_extend_navigation_course')]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqpaths_uninstall')]
final class lifecycle_test extends paths_testcase {
    /**
     * The installation registered the capability, the hook callback and the external function. The plugin has no
     * tables.
     */
    public function test_installation(): void {
        global $DB;
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'local/ltqpaths:manage']));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqpaths_apply_sequence']));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class);
        $this->assertContains('local_ltqpaths', array_column($callbacks, 'component'));
        $this->assertSame('privacy:metadata', \local_ltqpaths\privacy\provider::get_reason());
    }

    /**
     * The control console knows the feature key, on by default, on the instance level only.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(hook_callbacks::FEATURE));
        $this->assertTrue($features::enabled(hook_callbacks::FEATURE));
        $this->assertSame([CONTEXT_SYSTEM], array_values($features::get_declaration(hook_callbacks::FEATURE)->levels));
    }

    /**
     * The uninstallation removes the flags of the control console and leaves the restrictions as they are: they
     * are conditions of the core and keep working (AK3).
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $course = $this->course();
        $one = $this->page($course, 'One');
        $two = $this->page($course, 'Two');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setAdminUser();
        sequencer::apply($course, false);
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
        $before = $this->availability($two);
        $this->assertNotNull($before);

        require_once($CFG->dirroot . '/local/ltqpaths/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqpaths_uninstall());

        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
        $this->assertSame($before, $this->availability($two));
        $this->assertTrue($this->open_for($course, $one, $student));
        $this->assertFalse($this->open_for($course, $two, $student));
    }

    /**
     * Whether the administration of a course contains the assistant for the current person.
     *
     * @param \stdClass $course Course.
     * @return bool
     */
    private function in_navigation(\stdClass $course): bool {
        global $CFG;
        require_once($CFG->dirroot . '/local/ltqpaths/lib.php');
        $node = \navigation_node::create('Course', null, \navigation_node::TYPE_CONTAINER);
        local_ltqpaths_extend_navigation_course($node, $course, \context_course::instance($course->id));
        return (bool) $node->get('ltqpaths');
    }

    /**
     * Editing teachers find the assistant in the administration of the course; participants and sites with the
     * feature switched off do not.
     */
    public function test_navigation(): void {
        $generator = $this->getDataGenerator();
        $course = $this->course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');

        $this->setUser($teacher);
        $this->assertTrue($this->in_navigation($course));
        $this->setUser($student);
        $this->assertFalse($this->in_navigation($course));

        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->setUser($teacher);
        $this->assertFalse($this->in_navigation($course));
    }
}
