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

namespace local_ltqassessment;

use local_ltqassessment\local\hook_callbacks;
use local_ltqassessment\local\presets\repository;
use local_ltqassessment\local\presets\rubric_templates;

/**
 * Tests of installation, uninstallation, feature declaration and the entry in the course menu.
 *
 * @package    local_ltqassessment
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqassessment\local\access::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqassessment_install')]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqassessment_uninstall')]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqassessment_extend_navigation_course')]
final class lifecycle_test extends \advanced_testcase {
    /**
     * The installation registered capabilities, the external function, the hook callback and the observer; the plugin
     * has no tables and keeps its presets in the configuration.
     */
    public function test_installation(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        foreach (['managepresets', 'usepresets', 'managegradescheme'] as $name) {
            $this->assertTrue($DB->record_exists('capabilities', ['name' => 'local/ltqassessment:' . $name]));
        }
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqassessment_apply_gradescheme']));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class);
        $this->assertContains('local_ltqassessment', array_column($callbacks, 'component'));
        $this->assertFileDoesNotExist($CFG->dirroot . '/local/ltqassessment/db/install.xml');
        $this->assertNotEmpty(get_config('local_ltqassessment', repository::CONFIG));
        $this->assertNotEmpty(get_config('local_ltqassessment', rubric_templates::CONFIG));
    }

    /**
     * The control console knows both feature keys, on by default and switchable down to a course.
     */
    public function test_features(): void {
        $this->resetAfterTest();
        $features = \local_ltqconsole\api\features::class;
        foreach ([hook_callbacks::FEATURE_PRESETS, hook_callbacks::FEATURE_GRADESCHEME] as $key) {
            $this->assertTrue($features::is_declared($key));
            $this->assertTrue($features::enabled($key));
            $declaration = $features::get_declaration($key);
            $this->assertContains(CONTEXT_COURSE, $declaration->levels);
            $this->assertContains(CONTEXT_COURSECAT, $declaration->levels);
        }
    }

    /**
     * "Set up grade scheme" is in the course menu for editing teachers, not for students and not with the feature
     * switched off.
     */
    public function test_course_navigation(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/ltqassessment/lib.php');
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $count = function () use ($course, $context): int {
            $node = \navigation_node::create('Course');
            local_ltqassessment_extend_navigation_course($node, $course, $context);
            return $node->find('local_ltqassessment_gradescheme', \navigation_node::TYPE_SETTING) ? 1 : 0;
        };
        $this->setUser($teacher);
        $this->assertSame(1, $count());
        $this->setUser($student);
        $this->assertSame(0, $count());
        $this->setUser($teacher);
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE_GRADESCHEME, $context, false);
        $this->assertSame(0, $count());
        $this->assertFalse(\local_ltqassessment\local\access::can_manage_gradescheme(\context_course::instance(SITEID)));
    }

    /**
     * The uninstallation removes the flags of the control console and the unchanged rubric templates; a changed
     * template and copies in activities stay.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE_PRESETS, \context_course::instance($course->id), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE_PRESETS]));
        $templates = array_keys(rubric_templates::get_options());
        $this->assertCount(3, $templates);
        $changed = $templates[0];
        $DB->set_field('grading_definitions', 'timemodified', 1, ['id' => $changed]);
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $this->assertTrue(rubric_templates::copy_to(
            (int) $templates[1],
            \context_module::instance($assign->cmid),
            'mod_assign',
            'submissions'
        ));

        require_once($CFG->dirroot . '/local/ltqassessment/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqassessment_uninstall());
        $this->assertSame(0, $DB->count_records_select(
            'local_ltqconsole_flag',
            $DB->sql_like('feature', ':f'),
            ['f' => 'local_ltqassessment%']
        ));
        $this->assertSame([$changed], array_keys(rubric_templates::get_options()));
        $this->assertSame(1, $DB->count_records('grading_definitions', ['areaid' => $DB->get_field(
            'grading_areas',
            'id',
            ['contextid' => \context_module::instance($assign->cmid)->id]
        )]));
        $this->assertFalse(get_config('local_ltqassessment', rubric_templates::CONFIG));
    }

    /**
     * The installation callback creates templates and presets again on an empty configuration.
     */
    public function test_install_callback(): void {
        global $CFG;
        $this->resetAfterTest();
        unset_config(repository::CONFIG, 'local_ltqassessment');
        require_once($CFG->dirroot . '/local/ltqassessment/db/install.php');
        $this->assertTrue(xmldb_local_ltqassessment_install());
        $this->assertCount(5, repository::get_all());
        $this->assertCount(6, rubric_templates::get_options());
    }
}
