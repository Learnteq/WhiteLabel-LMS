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

namespace tool_ltqpresets;

use tool_ltqpresets\local\compat;
use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\preset;
use tool_ltqpresets\local\restrictions;

/**
 * Common set up for the tests of the presets.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait presets_setup {
    /**
     * Use only the hook callbacks of the fixture and forget cached declarations.
     *
     * @param string $file Hook file of the fixture.
     * @return void
     */
    protected function use_fixture_hooks(string $file = 'hooks.php'): void {
        require_once(__DIR__ . '/presets_fixture.php');
        \core\di::set(
            \core\hook\manager::class,
            \core\hook\manager::phpunit_get_instance(['local_ltqpfixture' => __DIR__ . '/' . $file])
        );
        restrictions::reset();
        if (compat::has_console()) {
            \local_ltqconsole\api\features::reset_caches();
        }
    }

    /**
     * Skip the test if the control console is not installed (CI runs without it).
     *
     * @return void
     */
    protected function require_console(): void {
        if (!compat::has_console()) {
            $this->markTestSkipped('local_ltqconsole is not installed.');
        }
    }

    /**
     * Reset the state that the engine keeps in static properties.
     *
     * @return void
     */
    protected function reset_presets_state(): void {
        compat::override_for_testing(null);
        engine::inject_failure_for_testing(null);
        engine::simulate_lock_for_testing(false);
        restrictions::reset();
        if (compat::has_console()) {
            \local_ltqconsole\api\features::reset_caches();
        }
    }

    /**
     * Build a preset from sections.
     *
     * @param array $sections Sections such as settings, plugins, features, theme, dependencies.
     * @param string $id Identifier.
     * @param string $version Version.
     * @return preset
     */
    protected function make_preset(array $sections, string $id = 'test-preset', string $version = '1.0.0'): preset {
        $document = [
            'schemaVersion' => '1.0.0',
            'preset' => ['id' => $id, 'name' => 'Test preset', 'version' => $version],
        ] + $sections;
        return preset::from_json(json_encode($document));
    }

    /**
     * Assert that other of every captured event of a class has only keys of its JSON schema and all required ones.
     *
     * @param \core\event\base[] $events Captured events.
     * @param string $class Event class.
     * @return void
     */
    protected function assert_other_matches_schema(array $events, string $class): void {
        $events = array_filter($events, fn($event) => $event instanceof $class);
        $this->assertNotEmpty($events, $class);
        $schema = $class::get_other_schema();
        foreach ($events as $event) {
            $keys = array_keys($event->other ?? []);
            $this->assertSame([], array_values(array_diff($keys, array_keys($schema['properties']))), "Undeclared in {$class}");
            $this->assertSame([], array_values(array_diff($schema['required'], $keys)), "Missing in {$class}");
        }
    }
}
