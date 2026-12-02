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

namespace tiny_ltqa11yhint\local;

/**
 * Feature detection for differences between Moodle versions and for the plugins of the core that the check uses
 * (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for classes, plugins and language strings instead. Unit
 * tests can override single results.
 *
 * @package    tiny_ltqa11yhint
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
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
     * Whether a test override exists for a feature.
     *
     * @param string $feature Feature name.
     * @return bool
     */
    private static function has_override(string $feature): bool {
        return self::$overrides !== null && array_key_exists($feature, self::$overrides);
    }

    /**
     * Whether a feature key of this plugin is switched on in the control console (ADR-0013).
     *
     * The console is a hard dependency. During installation or uninstallation its classes may still be missing; the
     * feature is then off.
     *
     * @param string $feature Feature key.
     * @param \context|null $context Context, the instance level without one.
     * @return bool
     */
    public static function feature_enabled(string $feature, ?\context $context = null): bool {
        if (self::has_override('feature:' . $feature)) {
            return (bool) self::$overrides['feature:' . $feature];
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared($feature)) {
            return false;
        }
        return $class::enabled($feature, $context);
    }

    /**
     * Whether a plugin of the editor is installed and switched on in the plugin management of the editor.
     *
     * @param string $name Name of the plugin without the prefix "tiny_".
     * @return bool
     */
    public static function tiny_plugin_enabled(string $name): bool {
        if (self::has_override('tiny:' . $name)) {
            return (bool) self::$overrides['tiny:' . $name];
        }
        $class = '\\editor_tiny\\plugininfo\\tiny';
        if (!class_exists($class)) {
            return false;
        }
        return in_array($name, $class::get_enabled_plugins(), true);
    }

    /**
     * Whether the core accessibility checker of the editor (tiny_accessibilitychecker) can be offered next to this
     * check. It exists in 5.1 to 5.3, but can be switched off.
     *
     * @return bool
     */
    public static function core_checker_available(): bool {
        return self::tiny_plugin_enabled('accessibilitychecker');
    }

    /**
     * Whether the image dialog of the core (tiny_media) asks for an alternative text or the marking "decorative"
     * (US-E05-006 AK1). Detected through the plugin and the validation message of the dialog.
     *
     * @return bool
     */
    public static function media_requires_alt(): bool {
        if (self::has_override('mediaalt')) {
            return (bool) self::$overrides['mediaalt'];
        }
        return self::tiny_plugin_enabled('media')
            && get_string_manager()->string_exists('presentationoraltrequired', 'tiny_media');
    }
}
