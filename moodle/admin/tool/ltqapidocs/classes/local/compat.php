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

namespace tool_ltqapidocs\local;

/**
 * Feature detection for differences between Moodle versions, optional plugins and the site (ADR-0012).
 *
 * Code never compares version numbers or branches. The External API of the core (external_api::external_function_info()
 * and the description classes in core_external) is unchanged in Moodle 5.1, 5.2 and 5.3; this class answers the
 * questions that depend on the site: the feature flag of the control console, the feature keys of other components,
 * the privacy declaration of a component, the release of a plugin and the version of the suite. Unit tests can
 * override single results.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Feature key of the plugin in the control console. */
    public const FEATURE = 'tool_ltqapidocs';

    /** @var string Class of the feature registry of the control console. */
    private const FEATURES = '\\local_ltqconsole\\api\\features';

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
        $class = self::FEATURES;
        if (!class_exists($class) || !$class::is_declared(self::FEATURE)) {
            return false;
        }
        return $class::enabled(self::FEATURE, \context_system::instance());
    }

    /**
     * Feature key of the control console that switches a component, if the component declares exactly one key.
     * With several keys the key of a function cannot be derived (the function may check any of them): null, and the
     * catalogue reports a hint.
     *
     * @param string $component Frankenstyle component.
     * @return string|null
     */
    public static function component_feature(string $component): ?string {
        if (self::has_override('componentfeature:' . $component)) {
            return self::$overrides['componentfeature:' . $component];
        }
        $keys = self::component_features($component);
        return count($keys) === 1 ? $keys[0] : null;
    }

    /**
     * All feature keys of the control console that a component declares, sorted.
     *
     * @param string $component Frankenstyle component.
     * @return string[]
     */
    public static function component_features(string $component): array {
        if (self::has_override('componentfeatures:' . $component)) {
            return (array) self::$overrides['componentfeatures:' . $component];
        }
        $class = self::FEATURES;
        if (!class_exists($class)) {
            return [];
        }
        $keys = [];
        foreach ($class::get_declarations() as $key => $declaration) {
            if ($declaration->component === $component || $key === $component) {
                $keys[] = (string) $key;
            }
        }
        $keys = array_values(array_unique($keys));
        sort($keys, SORT_STRING);
        return $keys;
    }

    /**
     * Whether a feature key is declared in the control console.
     *
     * @param string $feature Feature key.
     * @return bool
     */
    public static function feature_declared(string $feature): bool {
        $class = self::FEATURES;
        return class_exists($class) && $class::is_declared($feature);
    }

    /**
     * Whether the privacy provider of a component declares personal data: false for a null provider, true for a
     * metadata provider with at least one item, null if the component has no provider.
     *
     * @param string $component Frankenstyle component.
     * @return bool|null
     */
    public static function component_personal_data(string $component): ?bool {
        if (self::has_override('personaldata:' . $component)) {
            return self::$overrides['personaldata:' . $component];
        }
        $class = '\\' . $component . '\\privacy\\provider';
        if (!class_exists($class)) {
            return null;
        }
        if (is_subclass_of($class, \core_privacy\local\metadata\null_provider::class)) {
            return false;
        }
        if (!is_subclass_of($class, \core_privacy\local\metadata\provider::class)) {
            return null;
        }
        $collection = $class::get_metadata(new \core_privacy\local\metadata\collection($component));
        return count($collection->get_collection()) > 0;
    }

    /**
     * Release of an installed plugin, for example 0.1.0, or an empty string.
     *
     * @param string $component Frankenstyle component.
     * @return string
     */
    public static function plugin_release(string $component): string {
        if (self::has_override('release:' . $component)) {
            return (string) self::$overrides['release:' . $component];
        }
        $info = \core_plugin_manager::instance()->get_plugin_info($component);
        return $info ? trim((string) ($info->release ?? '')) : '';
    }

    /**
     * Version of the suite from the forced setting suiteversion of tool_ltqmetrics, if the platform sets it, otherwise
     * an empty string.
     *
     * @return string
     */
    public static function suite_version(): string {
        if (self::has_override('suiteversion')) {
            return (string) self::$overrides['suiteversion'];
        }
        $value = trim((string) get_config('tool_ltqmetrics', 'suiteversion'));
        return preg_match('/^[0-9A-Za-z.+-]{1,40}$/', $value) ? $value : '';
    }
}
