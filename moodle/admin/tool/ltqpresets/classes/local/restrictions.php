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

namespace tool_ltqpresets\local;

use tool_ltqpresets\hook\offonly_registration;

/**
 * Functions that a preset may only switch off.
 *
 * Plugins of the AI subsystem of the core (plugin types aiplacement and aiprovider) and the AI plugin of the
 * editor are never switched on by a preset (ADR-0006). Other plugins register further components or feature keys
 * through the hook {@see offonly_registration}, so the engine does not need to know them (ADR-0004).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class restrictions {
    /** @var string[] Plugin types of the core that are only switched off. */
    private const OFFONLY_TYPES = ['aiplacement', 'aiprovider'];

    /** @var string[] Single core components that are only switched off. */
    private const OFFONLY_COMPONENTS = ['tiny_aiplacement'];

    /** @var string[]|null Registrations of the hook, null until collected. */
    private static ?array $registered = null;

    /** @var bool Whether collecting the registrations failed; then nothing may be switched on. */
    private static bool $failed = false;

    /**
     * Whether a plugin may only be switched off.
     *
     * @param string $component Frankenstyle component.
     * @return bool
     */
    public static function plugin_is_offonly(string $component): bool {
        [$type] = \core_component::normalize_component($component);
        if (in_array($type, self::OFFONLY_TYPES, true) || in_array($component, self::OFFONLY_COMPONENTS, true)) {
            return true;
        }
        $registered = self::registered();
        return self::$failed || in_array($component, $registered, true);
    }

    /**
     * Whether a feature key may only be switched off.
     *
     * @param string $key Feature key.
     * @return bool
     */
    public static function feature_is_offonly(string $key): bool {
        $component = explode(':', $key, 2)[0];
        return self::plugin_is_offonly($component) || in_array($key, self::registered(), true);
    }

    /**
     * Forget collected registrations. Used in unit tests.
     *
     * @return void
     */
    public static function reset(): void {
        self::$registered = null;
        self::$failed = false;
    }

    /**
     * Collect the registrations of all plugins.
     *
     * If a callback fails, the result is unknown. The engine then treats every plugin and feature as off-only, so a
     * faulty plugin can never open a way to switch on a restricted function.
     *
     * @return string[]
     */
    private static function registered(): array {
        if (self::$registered === null) {
            $hook = new offonly_registration();
            try {
                \core\di::get(\core\hook\manager::class)->dispatch($hook);
            } catch (\Throwable $e) {
                self::$failed = true;
                debugging(
                    'Registration of functions that presets may only switch off failed: ' . $e->getMessage(),
                    DEBUG_DEVELOPER
                );
            }
            self::$registered = $hook->get_entries();
        }
        return self::$registered;
    }
}
