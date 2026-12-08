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

namespace local_ltqfeedback;

/**
 * Tests of installation, uninstallation and the feature declaration.
 *
 * @package    local_ltqfeedback
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqfeedback\local\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_local_ltqfeedback_uninstall')]
final class lifecycle_test extends \advanced_testcase {
    /**
     * The installation registered capability, external function and hook callbacks; the plugin has no tables.
     */
    public function test_installation(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->assertTrue($DB->record_exists('capabilities', ['name' => 'local/ltqfeedback:view']));
        $this->assertTrue($DB->record_exists('external_functions', ['name' => 'local_ltqfeedback_get_my_feedback']));
        $callbacks = \core\di::get(\core\hook\manager::class)->get_callbacks_for_hook(\core_user\hook\extend_user_menu::class);
        $this->assertContains('local_ltqfeedback', array_column($callbacks, 'component'));
        $this->assertFileDoesNotExist($CFG->dirroot . '/local/ltqfeedback/db/install.xml');
        $this->assertFileDoesNotExist($CFG->dirroot . '/local/ltqfeedback/db/caches.php');
    }

    /**
     * The control console knows the feature key, on by default and switchable down to a course.
     */
    public function test_feature(): void {
        $this->resetAfterTest();
        $features = \local_ltqconsole\api\features::class;
        $this->assertTrue($features::is_declared('local_ltqfeedback'));
        $this->assertTrue($features::enabled('local_ltqfeedback'));
        $declaration = $features::get_declaration('local_ltqfeedback');
        $this->assertContains(CONTEXT_COURSE, $declaration->levels);
        $this->assertContains(CONTEXT_COURSECAT, $declaration->levels);
    }

    /**
     * The uninstallation removes the flags of the control console and the user preferences.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        \local_ltqconsole\api\features::set_state('local_ltqfeedback', \context_course::instance($course->id), false);
        \local_ltqfeedback\local\seen::set((int) $user->id, 1796630400);
        set_user_preference('local_ltqfeedback_other', '1', $user->id);
        $this->assertSame(1, $DB->count_records('local_ltqconsole_flag', ['feature' => 'local_ltqfeedback']));

        require_once($CFG->dirroot . '/local/ltqfeedback/db/uninstall.php');
        $this->assertTrue(xmldb_local_ltqfeedback_uninstall());
        $this->assertSame(0, $DB->count_records('local_ltqconsole_flag', ['feature' => 'local_ltqfeedback']));
        $this->assertSame(0, $DB->count_records('user_preferences', ['name' => 'local_ltqfeedback_lastseen']));
        $this->assertSame(1, $DB->count_records('user_preferences', ['name' => 'local_ltqfeedback_other']));
    }
}
