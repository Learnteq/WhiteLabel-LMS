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

namespace block_ltqnext;

use block_ltqnext\local\preferences;

/**
 * Tests of installation, uninstallation and the feature declaration.
 *
 * @package    block_ltqnext
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\block_ltqnext\local\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_block_ltqnext_uninstall')]
#[\PHPUnit\Framework\Attributes\CoversFunction('block_ltqnext_user_preferences')]
final class lifecycle_test extends \advanced_testcase {
    /**
     * The installation registered block, capabilities, cache definition, external function and hooks.
     */
    public function test_installation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->assertTrue($DB->record_exists('block', ['name' => 'ltqnext']));
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'block/ltqnext:myaddinstance']));
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'block/ltqnext:addinstance']));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'block_ltqnext_get_items']));
        $this->assertInstanceOf(\cache::class, \cache::make('block_ltqnext', 'items'));
        $callbacks = \core\di::get(\core\hook\manager::class)->get_callbacks_for_hook(
            \core_completion\hook\after_cm_completion_updated::class
        );
        $this->assertContains('block_ltqnext', array_column($callbacks, 'component'));
    }

    /**
     * The control console knows the feature key, on by default and switchable down to a course.
     */
    public function test_feature(): void {
        $this->resetAfterTest();
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared('block_ltqnext'));
        $this->assertTrue($features::enabled('block_ltqnext'));
        $declaration = $features::get_declaration('block_ltqnext');
        $this->assertContains(CONTEXT_COURSE, $declaration->levels);
    }

    /**
     * The block can be added to the dashboard and course pages only, once per page, and has no settings.
     */
    public function test_block_formats(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/ltqnext/block_ltqnext.php');
        $block = new \block_ltqnext();
        $formats = $block->applicable_formats();
        $this->assertTrue($formats['my']);
        $this->assertTrue($formats['course-view']);
        $this->assertFalse($formats['all']);
        $this->assertFalse($block->instance_allow_multiple());
        $this->assertFalse($block->has_config());
        $this->assertFileDoesNotExist($CFG->dirroot . '/blocks/ltqnext/settings.php');
        $this->assertFileDoesNotExist($CFG->dirroot . '/blocks/ltqnext/edit_form.php');
    }

    /**
     * The preferences may be changed by the person through the web service of the core.
     */
    public function test_user_preference_definitions(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/ltqnext/lib.php');
        $definitions = block_ltqnext_user_preferences();
        $this->assertSame([preferences::COLLAPSED, preferences::COUNT], array_keys($definitions));
        $this->assertSame(preferences::COUNTS, $definitions[preferences::COUNT]['choices']);
    }

    /**
     * The uninstallation removes the preferences and the flags of the control console.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set_collapsed(true);
        preferences::set_count(10);
        set_user_preference('other_preference', 1);
        $course = $this->getDataGenerator()->create_course();
        \local_ltqconsole\api\features::set_state('block_ltqnext', \context_course::instance($course->id), false);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => 'block_ltqnext']));

        require_once($CFG->dirroot . '/blocks/ltqnext/db/uninstall.php');
        $this->assertTrue(xmldb_block_ltqnext_uninstall());
        $this->assertSame([], preferences::get_stored((int) $user->id));
        $this->assertTrue($DB->record_exists('user_preferences', ['userid' => $user->id, 'name' => 'other_preference']));
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => 'block_ltqnext']));
    }
}
