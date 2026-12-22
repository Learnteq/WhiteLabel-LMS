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

namespace local_ltqpaths\local;

use local_ltqpaths\tests\paths_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/paths_testcase.php');

/**
 * Tests of the access to the learning path assistant.
 *
 * @package    local_ltqpaths
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
final class access_test extends paths_testcase {
    /**
     * Editing teachers and managers may open the assistant; teachers without editing rights and participants not.
     */
    public function test_roles(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $context = \context_course::instance($course->id);

        foreach (['editingteacher' => true, 'manager' => true, 'teacher' => false, 'student' => false] as $role => $expected) {
            $this->setUser($generator->create_and_enrol($course, $role));
            $this->assertSame($expected, access::can_manage($context), $role);
        }
    }

    /**
     * Without the capability of the core to change activities the capability of the plugin is not enough.
     */
    public function test_needs_manageactivities(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability(access::MANAGEACTIVITIES, CAP_PROHIBIT, $roleid, $context->id, true);

        $this->setUser($teacher);
        $this->assertFalse(access::can_manage($context));
        try {
            access::require_manage($context);
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
    }

    /**
     * With the feature switched off nobody opens the assistant.
     */
    public function test_feature_switched_off(): void {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $this->setAdminUser();
        $this->assertTrue(access::can_manage($context));
        access::require_manage($context);

        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertFalse(access::can_manage($context));
        try {
            access::require_manage($context);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
    }

    /**
     * The front page and other contexts have no learning path assistant.
     */
    public function test_only_courses(): void {
        $this->setAdminUser();
        $this->assertFalse(access::can_manage(\context_course::instance(SITEID)));
        $this->assertFalse(access::can_manage(\context_system::instance()));
        try {
            access::require_manage(\context_course::instance(SITEID));
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidcourseid', $e->errorcode);
        }
    }
}
