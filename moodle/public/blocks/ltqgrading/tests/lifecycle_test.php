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

namespace block_ltqgrading;

/**
 * Tests of installation, uninstallation and the feature declaration.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\block_ltqgrading\local\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_block_ltqgrading_uninstall')]
final class lifecycle_test extends \advanced_testcase {
    /**
     * The installation registered block, capability, cache definitions, external function, observers and hooks.
     */
    public function test_installation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->assertTrue($DB->record_exists('block', ['name' => 'ltqgrading']));
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'block/ltqgrading:myaddinstance']));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'block_ltqgrading_get_items']));
        $this->assertInstanceOf(\cache::class, \cache::make('block_ltqgrading', 'items'));
        $this->assertInstanceOf(\cache::class, \cache::make('block_ltqgrading', 'courses'));
        $observers = \core\event\manager::get_all_observers();
        $this->assertArrayHasKey('\core\event\assessable_submitted', $observers);
        $this->assertContains(
            '\block_ltqgrading\observer::course_changed',
            array_column($observers['\core\event\assessable_submitted'], 'callable')
        );
        $callbacks = \core\di::get(\core\hook\manager::class)->get_callbacks_for_hook(
            \block_ltqgrading\hook\source_registration::class
        );
        $this->assertContains('block_ltqgrading', array_column($callbacks, 'component'));
        $this->assertSame(['assign', 'forum', 'quiz'], array_keys(\block_ltqgrading\local\sources::all()));
    }

    /**
     * The control console knows the feature key, on by default and switchable down to a course.
     */
    public function test_feature(): void {
        $this->resetAfterTest();
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared('block_ltqgrading'));
        $this->assertTrue($features::enabled('block_ltqgrading'));
        $declaration = $features::get_declaration('block_ltqgrading');
        $this->assertContains(CONTEXT_COURSE, $declaration->levels);
    }

    /**
     * The block can be added to the dashboard only, once, and has no settings.
     */
    public function test_block_formats(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/ltqgrading/block_ltqgrading.php');
        $block = new \block_ltqgrading();
        $formats = $block->applicable_formats();
        $this->assertTrue($formats['my']);
        $this->assertFalse($formats['all']);
        $this->assertArrayNotHasKey('course-view', $formats);
        $this->assertFalse($block->instance_allow_multiple());
        $this->assertFalse($block->has_config());
        $this->assertFileDoesNotExist($CFG->dirroot . '/blocks/ltqgrading/settings.php');
        $this->assertFileDoesNotExist($CFG->dirroot . '/blocks/ltqgrading/edit_form.php');
    }

    /**
     * The uninstallation removes the flags of the control console.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        \local_ltqconsole\api\features::set_state('block_ltqgrading', \context_course::instance($course->id), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => 'block_ltqgrading']));

        require_once($CFG->dirroot . '/blocks/ltqgrading/db/uninstall.php');
        $this->assertTrue(xmldb_block_ltqgrading_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => 'block_ltqgrading']));
    }
}
