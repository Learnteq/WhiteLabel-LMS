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

namespace report_ltqprogress;

use report_ltqprogress\local\hook_callbacks;
use report_ltqprogress\tests\progress_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/progress_testcase.php');

/**
 * Tests of installation, uninstallation, the feature declaration, the navigation and the event.
 *
 * @package    report_ltqprogress
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\report_ltqprogress\event\report_viewed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\report_ltqprogress\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('report_ltqprogress_extend_navigation_course')]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_report_ltqprogress_uninstall')]
final class lifecycle_test extends progress_testcase {
    /**
     * The installation registered capability, external function and hook callback. The plugin has no tables.
     */
    public function test_installation(): void {
        global $DB;
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'report/ltqprogress:view']));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'report_ltqprogress_get_course_progress']));
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class);
        $this->assertContains('report_ltqprogress', array_column($callbacks, 'component'));
        $this->assertSame('privacy:metadata', \report_ltqprogress\privacy\provider::get_reason());
    }

    /**
     * The control console knows the feature key, off by default, on the instance level only.
     */
    public function test_feature(): void {
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared(hook_callbacks::FEATURE));
        $this->assertTrue($features::enabled(hook_callbacks::FEATURE));
        $this->assertFalse($features::get_declaration(hook_callbacks::FEATURE)->default);
        $this->setAdminUser();
        $features::set_state(hook_callbacks::FEATURE, \context_system::instance(), null);
        $this->assertFalse($features::enabled(hook_callbacks::FEATURE));
        $this->assertSame([CONTEXT_SYSTEM], array_values($features::get_declaration(hook_callbacks::FEATURE)->levels));
    }

    /**
     * The uninstallation removes the flags of the control console.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));

        require_once($CFG->dirroot . '/report/ltqprogress/db/uninstall.php');
        $this->assertTrue(xmldb_report_ltqprogress_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => hook_callbacks::FEATURE]));
    }

    /**
     * Whether the reports of a course contain the report for the current person.
     *
     * @param \stdClass $course Course.
     * @return bool
     */
    private function in_navigation(\stdClass $course): bool {
        global $CFG;
        require_once($CFG->dirroot . '/report/ltqprogress/lib.php');
        $node = \navigation_node::create('Reports', null, \navigation_node::TYPE_CONTAINER);
        report_ltqprogress_extend_navigation_course($node, $course, \context_course::instance($course->id));
        return (bool) $node->get('ltqprogress');
    }

    /**
     * Teachers find the report among the reports of the course (AK4); participants and sites with the feature
     * switched off do not.
     */
    public function test_navigation(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'teacher');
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

    /**
     * The event belongs to the course, carries no further data and is documented for the catalogue.
     */
    public function test_event(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        $sink = $this->redirectEvents();
        \report_ltqprogress\event\report_viewed::create(['context' => \context_course::instance($course->id)])->trigger();
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(\local_ltqconsole\event\documented::class, $event);
        $this->assertSame('r', $event->crud);
        $this->assertEquals($course->id, $event->courseid);
        $this->assertNull($event->other);
        $this->assertStringEndsWith('/report/ltqprogress/index.php?id=' . $course->id, $event->get_url()->out(false));
        $this->assertFalse($event::get_catalog_info()['personaldata']);
        $this->assertFalse($event::get_other_schema()['additionalProperties']);
        $this->assertDebuggingNotCalled();
    }

    /**
     * The event refuses a context that is not a course.
     */
    public function test_event_needs_a_course(): void {
        $this->expectException(\coding_exception::class);
        \report_ltqprogress\event\report_viewed::create(['context' => \context_system::instance()]);
    }
}
