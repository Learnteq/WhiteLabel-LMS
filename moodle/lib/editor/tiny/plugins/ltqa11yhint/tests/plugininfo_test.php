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

use tiny_ltqa11yhint\local\compat;
use tiny_ltqa11yhint\local\hook_callbacks;
use tiny_ltqa11yhint\local\preferences;
use tiny_ltqa11yhint\local\rules;

/**
 * Tests of the plugin information for the editor: loading with and without the feature key, capability and the
 * configuration handed to the editor.
 *
 * @package    tiny_ltqa11yhint
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(plugininfo::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
final class plugininfo_test extends \advanced_testcase {
    /** @var string Key of the plugin in the configuration of the editor. */
    private const KEY = 'tiny_ltqa11yhint/plugin';

    /**
     * Reset the database and the overrides of the feature detection.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(null);
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Configuration of all plugins of the editor as the editor requests it for a context.
     *
     * @param \context $context Context of the editor.
     * @return array
     */
    private function editor_configuration(\context $context): array {
        return (new \editor_tiny\manager())->get_plugin_configuration($context, [], []);
    }

    /**
     * With the feature key on, the editor loads the plugin with button, menu item and configuration.
     */
    public function test_loaded_when_enabled(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $plugins = $this->editor_configuration($context);
        $this->assertArrayHasKey(self::KEY, $plugins);
        $this->assertSame([plugininfo::BUTTON], $plugins[self::KEY]['buttons']);
        $this->assertSame([plugininfo::BUTTON], $plugins[self::KEY]['menuitems']);
        $config = $plugins[self::KEY]['config'];
        $this->assertSame(rules::all(), $config['rules']);
        $this->assertTrue($config['savehint']);
        $this->assertFalse($config['dismissed']);
        $this->assertSame((int) $context->id, $config['contextid']);
        $this->assertIsBool($config['corechecker']);
    }

    /**
     * With the feature key off in a course, nothing of the plugin reaches the editor in that course; other courses
     * keep it. Switched off at the instance level, it is gone everywhere.
     */
    public function test_flag_off_loads_nothing(): void {
        $this->setAdminUser();
        $off = $this->getDataGenerator()->create_course();
        $on = $this->getDataGenerator()->create_course();
        $features = \local_ltqconsole\api\features::class;
        $features::set_state(hook_callbacks::FEATURE, \context_course::instance($off->id), false);

        $this->assertArrayNotHasKey(self::KEY, $this->editor_configuration(\context_course::instance($off->id)));
        $this->assertArrayHasKey(self::KEY, $this->editor_configuration(\context_course::instance($on->id)));

        $module = $this->getDataGenerator()->create_module('page', ['course' => $off->id]);
        $this->assertArrayNotHasKey(self::KEY, $this->editor_configuration(\context_module::instance($module->cmid)));

        $features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        $this->assertArrayNotHasKey(self::KEY, $this->editor_configuration(\context_course::instance($on->id)));
        $this->assertArrayNotHasKey(self::KEY, $this->editor_configuration(\context_system::instance()));
    }

    /**
     * The automatic hint depends on the check: off in a category, the check stays and the hint is off.
     */
    public function test_savehint_flag(): void {
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        \local_ltqconsole\api\features::set_state(
            hook_callbacks::FEATURE_SAVEHINT,
            \context_coursecat::instance($category->id),
            false
        );
        $plugins = $this->editor_configuration(\context_course::instance($course->id));
        $this->assertArrayHasKey(self::KEY, $plugins);
        $this->assertFalse($plugins[self::KEY]['config']['savehint']);
    }

    /**
     * Without the capability the plugin is not loaded; with a stored preference the editor knows that the person
     * switched the automatic hints off.
     */
    public function test_capability_and_preference(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertArrayHasKey(self::KEY, $this->editor_configuration($context));

        preferences::set_dismissed(true);
        $this->assertTrue($this->editor_configuration($context)[self::KEY]['config']['dismissed']);

        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'user']);
        assign_capability('tiny/ltqa11yhint:use', CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);
        $this->assertArrayNotHasKey(self::KEY, $this->editor_configuration($context));
    }

    /**
     * Only the rules switched on by the administration reach the editor.
     */
    public function test_rules_in_configuration(): void {
        $this->setAdminUser();
        rules::set_enabled([rules::CONTRAST, rules::HEADINGS]);
        $config = $this->editor_configuration(\context_system::instance())[self::KEY]['config'];
        $this->assertSame([rules::HEADINGS, rules::CONTRAST], $config['rules']);
    }

    /**
     * The core functions are detected through the plugins of the editor; the core checker can be switched off.
     */
    public function test_core_functions(): void {
        $this->setAdminUser();
        $this->assertTrue(compat::media_requires_alt());
        $this->assertTrue(compat::core_checker_available());
        $this->assertTrue($this->editor_configuration(\context_system::instance())[self::KEY]['config']['corechecker']);

        \editor_tiny\plugininfo\tiny::enable_plugin('accessibilitychecker', 0);
        $this->assertFalse(compat::core_checker_available());
        $this->assertFalse($this->editor_configuration(\context_system::instance())[self::KEY]['config']['corechecker']);

        \editor_tiny\plugininfo\tiny::enable_plugin('media', 0);
        $this->assertFalse(compat::media_requires_alt());

        compat::override_for_testing(['mediaalt' => true, 'tiny:accessibilitychecker' => true]);
        $this->assertTrue(compat::media_requires_alt());
        $this->assertTrue(compat::core_checker_available());
    }

    /**
     * Switched off in the plugin management of the editor, the plugin is not loaded either.
     */
    public function test_disabled_in_editor_management(): void {
        $this->setAdminUser();
        \editor_tiny\plugininfo\tiny::enable_plugin('ltqa11yhint', 0);
        $this->assertArrayNotHasKey(self::KEY, $this->editor_configuration(\context_system::instance()));
    }

    /**
     * The test overrides of the feature detection are only available in unit tests and work for feature keys.
     */
    public function test_feature_override(): void {
        compat::override_for_testing(['feature:' . hook_callbacks::FEATURE => false]);
        $this->assertFalse(compat::feature_enabled(hook_callbacks::FEATURE));
        $this->assertFalse(compat::feature_enabled('tiny_ltqa11yhint:unknown'));
    }
}
