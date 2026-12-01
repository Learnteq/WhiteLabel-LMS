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

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of classes, methods and installed
 * components instead. Unit tests can override single results.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var int State of a filter that is on (TEXTFILTER_ON of the filter API). */
    public const FILTER_ON = 1;

    /** @var int State of a filter that is off but available in contexts (TEXTFILTER_OFF). */
    public const FILTER_OFF = -1;

    /** @var int State of a filter that is disabled (TEXTFILTER_DISABLED). */
    public const FILTER_DISABLED = -9999;

    /** @var array|null Overrides for unit tests, indexed by feature name. */
    private static ?array $overrides = null;

    /**
     * Override detected features in unit tests.
     *
     * @param array|null $overrides Feature name to result, null to reset.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function override_for_testing(?array $overrides): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('compat::override_for_testing() is only available in unit tests.');
        }
        self::$overrides = $overrides;
    }

    /**
     * Result of a detection, honouring test overrides.
     *
     * @param string $feature Feature name.
     * @param callable $detect Detection callback.
     * @return bool
     */
    private static function detect(string $feature, callable $detect): bool {
        if (self::$overrides !== null && array_key_exists($feature, self::$overrides)) {
            return (bool) self::$overrides[$feature];
        }
        return (bool) $detect();
    }

    /**
     * Whether a component is installed (code present and version recorded).
     *
     * @param string $component Frankenstyle component.
     * @return bool
     */
    public static function is_installed(string $component): bool {
        if ($component === 'core') {
            return true;
        }
        if (\core_component::get_component_directory($component) === null) {
            return false;
        }
        return get_config($component, 'version') !== false;
    }

    /**
     * Whether the flag service of the control console can be used.
     *
     * @return bool
     */
    public static function has_console(): bool {
        return self::detect('console', fn() => self::is_installed('local_ltqconsole')
            && class_exists('\\local_ltqconsole\\api\\features')
            && method_exists('\\local_ltqconsole\\api\\features', 'set_state')
            && method_exists('\\local_ltqconsole\\api\\features', 'get_own_state'));
    }

    /**
     * Whether theme_ltq is installed, so that its settings can be applied.
     *
     * @return bool
     */
    public static function has_theme_ltq(): bool {
        return self::detect('themeltq', fn() => self::is_installed('theme_ltq'));
    }

    /**
     * Load the admin library. Setting classes extend its classes and cannot be autoloaded without it.
     *
     * @return void
     */
    public static function require_adminlib(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
    }

    /**
     * Plugin info class of a plugin type if plugins of the type can be switched through the plugin management.
     *
     * @param string $type Plugin type.
     * @return string|null Class name or null if the type cannot be switched.
     */
    public static function switchable_plugininfo(string $type): ?string {
        $types = \core_component::get_plugin_types();
        if (!array_key_exists($type, $types)) {
            return null;
        }
        $class = \core_plugin_manager::resolve_plugininfo_class($type);
        if (!class_exists($class) || !method_exists($class, 'enable_plugin') || !method_exists($class, 'get_enabled_plugins')) {
            return null;
        }
        if (method_exists($class, 'plugintype_supports_disabling') && !$class::plugintype_supports_disabling()) {
            return null;
        }
        return $class;
    }

    /**
     * Value that the plugin info class of a type expects for switching a plugin on or off.
     *
     * Filters use the states of the filter API (on and disabled) instead of 1 and 0.
     *
     * @param string $type Plugin type.
     * @param bool $enabled Whether the plugin is switched on.
     * @return int
     */
    public static function plugin_switch_value(string $type, bool $enabled): int {
        global $CFG;
        if ($type === 'filter') {
            require_once($CFG->libdir . '/filterlib.php');
            return $enabled ? TEXTFILTER_ON : TEXTFILTER_DISABLED;
        }
        return $enabled ? 1 : 0;
    }

    /**
     * Exact state of a plugin whose type has more states than on and off, null for other types.
     *
     * Filters are on, off but available, or disabled, and on or off for strings. The state is returned as the filter
     * state, followed by ",strings" if the filter also applies to strings, for example "-1" or "1,strings".
     *
     * @param string $component Frankenstyle component.
     * @return string|null
     */
    public static function exact_plugin_state(string $component): ?string {
        global $CFG;
        [$type, $name] = \core_component::normalize_component($component);
        if ($type !== 'filter') {
            return null;
        }
        require_once($CFG->libdir . '/filterlib.php');
        $states = filter_get_global_states();
        $state = isset($states[$name]) ? (int) $states[$name]->active : self::FILTER_DISABLED;
        $strings = array_key_exists($name, filter_get_string_filters());
        return $state . ($strings && $state !== self::FILTER_DISABLED ? ',strings' : '');
    }

    /**
     * Parse a recorded plugin value as filter state.
     *
     * @param string $value 1, 0 or an exact state of {@see self::exact_plugin_state()}.
     * @return array|null With keys state (int) and strings (bool), null if the value is no filter state.
     */
    public static function parse_filter_state(string $value): ?array {
        if (!preg_match('/^(-?[0-9]+)(,strings)?$/D', $value, $matches)) {
            return null;
        }
        $state = (int) $matches[1];
        if ($state === 0) {
            $state = self::FILTER_DISABLED;
        }
        if (!in_array($state, [self::FILTER_ON, self::FILTER_OFF, self::FILTER_DISABLED], true)) {
            return null;
        }
        return ['state' => $state, 'strings' => !empty($matches[2])];
    }

    /**
     * Whether a recorded plugin value means that the plugin is enabled; filters that are off but available count.
     *
     * @param string $value 1, 0 or an exact filter state.
     * @return bool
     */
    public static function plugin_value_enabled(string $value): bool {
        $filter = self::parse_filter_state($value);
        if ($filter !== null) {
            return $filter['state'] !== self::FILTER_DISABLED;
        }
        return $value === '1';
    }

    /**
     * Restore the exact state of a filter through the plugin management and the filter API.
     *
     * @param string $name Name of the filter without prefix.
     * @param int $state One of the FILTER constants.
     * @param bool $strings Whether the filter also applies to strings.
     * @return void
     */
    public static function set_filter_state(string $name, int $state, bool $strings): void {
        global $CFG;
        require_once($CFG->libdir . '/filterlib.php');
        $class = self::switchable_plugininfo('filter');
        $class::enable_plugin($name, $state);
        if ($state !== self::FILTER_DISABLED) {
            filter_set_applies_to_strings($name, $strings);
        }
    }

    /**
     * Release of this plugin, for exports and the check of minEngineVersion.
     *
     * @return string
     */
    public static function engine_release(): string {
        $info = \core_plugin_manager::instance()->get_plugin_info('tool_ltqpresets');
        return (string) ($info->release ?? '0.0.0');
    }

    /**
     * Release of the Moodle code base, used as source information in exports.
     *
     * @return string
     */
    public static function moodle_release(): string {
        global $CFG;
        return (string) ($CFG->release ?? '');
    }

    /**
     * Run code as the main administrator, as the command line scripts need the full admin tree.
     *
     * The session user is changed for the rest of the process. Command line scripts end afterwards.
     *
     * @return void
     */
    public static function become_admin_for_cli(): void {
        $admin = get_admin();
        if ($admin) {
            \core\session\manager::set_user($admin);
        }
    }
}
