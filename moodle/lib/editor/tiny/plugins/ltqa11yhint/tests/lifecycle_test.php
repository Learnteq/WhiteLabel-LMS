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

namespace tiny_ltqa11yhint;

use tiny_ltqa11yhint\local\hook_callbacks;
use tiny_ltqa11yhint\local\preferences;

/**
 * Tests of installation, feature declaration, the user preference of the web service of the core and uninstallation.
 *
 * @package    tiny_ltqa11yhint
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(preferences::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('xmldb_tiny_ltqa11yhint_uninstall')]
#[\PHPUnit\Framework\Attributes\CoversFunction('tiny_ltqa11yhint_user_preferences')]
final class lifecycle_test extends \advanced_testcase {
    /**
     * The installation registered the capability, the hook callbacks and the default of the rules; the plugin keeps
     * no tables.
     */
    public function test_installation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->assertTrue($DB->record_exists(
            'capabilities',
            ['name' => 'tiny/ltqa11yhint:use', 'component' => 'tiny_ltqa11yhint']
        ));
        $manager = \core\di::get(\core\hook\manager::class);
        $this->assertContains(
            'tiny_ltqa11yhint',
            array_column($manager->get_callbacks_for_hook(\local_ltqconsole\hook\feature_registration::class), 'component')
        );
        $this->assertContains(
            'tiny_ltqa11yhint',
            array_column($manager->get_callbacks_for_hook(\core\hook\after_config::class), 'component')
        );
        $this->assertNotFalse(get_config('tiny_ltqa11yhint', 'rules'));
        $this->assertFalse(file_exists(__DIR__ . '/../db/install.xml'));
        $this->assertContains('ltqa11yhint', \editor_tiny\plugininfo\tiny::get_enabled_plugins());
    }

    /**
     * The control console knows both feature keys, on by default, switchable down to a course; the hint depends on
     * the check.
     */
    public function test_features(): void {
        $this->resetAfterTest();
        $features = \local_ltqconsole\api\features::class;
        foreach ([hook_callbacks::FEATURE, hook_callbacks::FEATURE_SAVEHINT] as $key) {
            $this->assertTrue($features::is_declared($key), $key);
            $this->assertTrue($features::enabled($key), $key);
            $declaration = $features::get_declaration($key);
            $this->assertContains(CONTEXT_COURSECAT, $declaration->levels);
            $this->assertContains(CONTEXT_COURSE, $declaration->levels);
            $this->assertFalse($declaration->requiresapproval);
        }
        $this->assertSame([hook_callbacks::FEATURE], $features::get_declaration(hook_callbacks::FEATURE_SAVEHINT)->dependencies);

        $features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertFalse($features::enabled(hook_callbacks::FEATURE_SAVEHINT));
    }

    /**
     * The web service of the core may change the preference only for the own account and only to 0 or 1.
     */
    public function test_preference_definition(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/lib/editor/tiny/plugins/ltqa11yhint/lib.php');
        $this->assertArrayHasKey(preferences::DISMISSED, \tiny_ltqa11yhint_user_preferences());
        $definition = \core_user::get_preference_definition(preferences::DISMISSED);
        $this->assertSame([0, 1], $definition['choices']);
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertTrue(\core_user::can_edit_preference(preferences::DISMISSED, $user));
        $this->assertFalse(\core_user::can_edit_preference(preferences::DISMISSED, $other));
        $this->assertSame(1, \core_user::clean_preference('1', preferences::DISMISSED));

        $this->assertFalse(preferences::is_dismissed());
        preferences::set_dismissed(true);
        $this->assertTrue(preferences::is_dismissed());
        $this->assertTrue(preferences::is_dismissed((int) $user->id));
        $this->assertFalse(preferences::is_dismissed((int) $other->id));
    }

    /**
     * The uninstallation removes the flags of the control console and the preference of all persons.
     */
    public function test_uninstall_callback(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $features = \local_ltqconsole\api\features::class;
        $features::set_state(hook_callbacks::FEATURE, \context_coursecat::instance($category->id), false);
        $features::set_state(hook_callbacks::FEATURE_SAVEHINT, \context_system::instance(), false);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set_dismissed(true);
        $this->assertSame(2, $DB->count_records_select(
            'local_ltqconsole_flag',
            $DB->sql_like('feature', ':prefix'),
            ['prefix' => 'tiny\_ltqa11yhint%']
        ));

        require_once($CFG->dirroot . '/lib/editor/tiny/plugins/ltqa11yhint/db/uninstall.php');
        $this->assertTrue(xmldb_tiny_ltqa11yhint_uninstall());
        $this->assertSame(0, $DB->count_records_select(
            'local_ltqconsole_flag',
            $DB->sql_like('feature', ':prefix'),
            ['prefix' => 'tiny\_ltqa11yhint%']
        ));
        $this->assertFalse($DB->record_exists('user_preferences', ['name' => preferences::DISMISSED]));
    }
}
