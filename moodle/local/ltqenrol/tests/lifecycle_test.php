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

namespace local_ltqenrol;

use local_ltqenrol\local\hook_callbacks;
use local_ltqenrol\tests\enrol_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/enrol_testcase.php');

/**
 * Tests of installation, uninstallation, the feature declaration and the navigation.
 *
 * @package    local_ltqenrol
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqenrol\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_ltqenrol_extend_navigation_course')]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqenrol_uninstall')]
final class lifecycle_test extends enrol_testcase {
    /**
     * The installation registered the capability and the hook callback. The plugin has no tables.
     */
    public function test_installation(): void {
        global $DB;
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'local/ltqenrol:manage']));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class);
        $this->assertContains('local_ltqenrol', array_column($callbacks, 'component'));
        $this->assertSame('privacy:metadata', \local_ltqenrol\privacy\provider::get_reason());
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
     * The uninstallation removes the flags of the control console and leaves enrolment methods and enrolments as
     * they are (AK3).
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $cohort = $generator->create_cohort();
        $member = $generator->create_user();
        cohort_add_member($cohort->id, $member->id);
        $this->setAdminUser();
        $this->save($course, [
            'selfenabled' => 1,
            'selfkey' => 'secret',
            'selfrole' => $this->role('student'),
            'cohortid' => $cohort->id,
            'cohortrole' => $this->role('student'),
        ]);
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
        $instances = $DB->get_records('enrol', ['courseid' => $course->id], 'id');
        $enrolments = $DB->get_records('user_enrolments', ['userid' => $member->id], 'id');
        $this->assertCount(1, $enrolments);

        require_once($CFG->dirroot . '/local/ltqenrol/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqenrol_uninstall());

        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
        $this->assertEquals($instances, $DB->get_records('enrol', ['courseid' => $course->id], 'id'));
        $this->assertEquals($enrolments, $DB->get_records('user_enrolments', ['userid' => $member->id], 'id'));
    }

    /**
     * Whether the administration of a course contains the assistant for the current person.
     *
     * @param \stdClass $course Course.
     * @return bool
     */
    private function in_navigation(\stdClass $course): bool {
        global $CFG;
        require_once($CFG->dirroot . '/local/ltqenrol/lib.php');
        $node = \navigation_node::create('Course', null, \navigation_node::TYPE_CONTAINER);
        local_ltqenrol_extend_navigation_course($node, $course, \context_course::instance($course->id));
        return (bool) $node->get('ltqenrol');
    }

    /**
     * Editing teachers find the assistant in the administration of the course; participants and sites with the
     * feature switched off do not.
     */
    public function test_navigation(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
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
