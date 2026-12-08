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

namespace local_ltqa11y\local;

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. The plugin uses only APIs that exist unchanged in Moodle 5.1, 5.2
 * and 5.3; this class answers the questions that depend on the site: the feature flag of the control console, the
 * installed state of a component, the theme of the site, the current time and, for the suggestion of known
 * limitations of the core, whether the core contains a class of the release in which a finding appeared (class_exists,
 * ADR-0012). Unit tests can override single results.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Feature key of the plugin in the control console. */
    public const FEATURE = 'local_ltqa11y';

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
     * Whether the feature key of this plugin is switched on in the control console (ADR-0013).
     *
     * The console is a hard dependency. During installation or uninstallation its classes may still be missing; the
     * feature is then off.
     *
     * @return bool
     */
    public static function feature_enabled(): bool {
        if (self::has_override('feature')) {
            return (bool) self::$overrides['feature'];
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared(self::FEATURE)) {
            return false;
        }
        return $class::enabled(self::FEATURE, \context_system::instance());
    }

    /**
     * Whether a component is installed on this site, for the suggestion of known limitations.
     *
     * @param string $component Frankenstyle component name, core for the core.
     * @return bool
     */
    public static function component_installed(string $component): bool {
        if (self::has_override('component:' . $component)) {
            return (bool) self::$overrides['component:' . $component];
        }
        if ($component === 'core') {
            return true;
        }
        $dir = \core_component::get_component_directory($component);
        return $dir !== null && is_dir($dir) && get_config($component, 'version') !== false;
    }

    /**
     * Whether the multi-factor authentication of the core is switched on.
     *
     * @return bool
     */
    public static function mfa_enabled(): bool {
        if (self::has_override('mfa')) {
            return (bool) self::$overrides['mfa'];
        }
        return self::component_installed('tool_mfa') && (bool) get_config('tool_mfa', 'enabled');
    }

    /**
     * Theme of the site (setting theme), for limitations that occur only in one theme.
     *
     * @return string Name of the theme without the prefix theme_.
     */
    public static function site_theme(): string {
        global $CFG;
        if (self::has_override('theme')) {
            return (string) self::$overrides['theme'];
        }
        return (string) ($CFG->theme ?? '');
    }

    /**
     * Whether the core has the registry of authentication plugins (class core\authentication). It came with
     * Moodle 5.3, together with the finding OP-7.R03 of the multi-factor login page in Boost.
     *
     * @return bool
     */
    public static function core_has_authentication_registry(): bool {
        if (self::has_override('core:authentication')) {
            return (bool) self::$overrides['core:authentication'];
        }
        return class_exists(\core\authentication::class);
    }

    /**
     * Whether the core has the import map for ES modules (class core\output\requirements\import_map). It came with
     * Moodle 5.2; the small options of choice activities in Boost occur only before it.
     *
     * @return bool
     */
    public static function core_has_import_map(): bool {
        if (self::has_override('core:importmap')) {
            return (bool) self::$overrides['core:importmap'];
        }
        return class_exists(\core\output\requirements\import_map::class);
    }

    /**
     * Get a lock of the core, so that check and count of the rate limit cannot interleave.
     *
     * @param string $resource Name of the locked resource.
     * @return \core\lock\lock|null The lock or null if it could not be taken within five seconds.
     */
    public static function get_lock(string $resource): ?\core\lock\lock {
        if (self::has_override('lock') && !self::$overrides['lock']) {
            return null;
        }
        $lock = \core\lock\lock_config::get_lock_factory('local_ltqa11y')->get_lock($resource, 5);
        return $lock ?: null;
    }

    /**
     * Languages installed on the site, code to name.
     *
     * @return array
     */
    public static function languages(): array {
        return get_string_manager()->get_list_of_translations();
    }

    /**
     * Current time from the clock of the dependency container, so that tests can freeze it.
     *
     * @return int
     */
    public static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }
}
