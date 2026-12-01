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

namespace local_ltqplatform\local;

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of classes, methods and installed
 * components instead. Unit tests can override single results.
 *
 * @package    local_ltqplatform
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
        if (\core_component::get_component_directory($component) === null) {
            return false;
        }
        return get_config($component, 'version') !== false;
    }

    /**
     * Whether the hook of tool_ltqmetrics exists, so that the platform metrics are collected (OP-7.M03).
     *
     * @return bool
     */
    public static function has_metrics_hook(): bool {
        return self::detect('metricshook', fn() => class_exists('\\tool_ltqmetrics\\hook\\metrics_collection')
            && self::is_installed('tool_ltqmetrics'));
    }

    /**
     * Whether a feature key of this plugin is switched on in the control console (ADR-0013).
     *
     * The console is a hard dependency. During installation or uninstallation its classes may still be missing; the
     * functions are then off.
     *
     * @param string $feature Feature key.
     * @param \context|null $context Context, the instance level without one.
     * @return bool
     */
    public static function feature_enabled(string $feature, ?\context $context = null): bool {
        if (self::$overrides !== null && array_key_exists('feature:' . $feature, self::$overrides)) {
            return (bool) self::$overrides['feature:' . $feature];
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared($feature)) {
            return false;
        }
        return $class::enabled($feature, $context);
    }

    /**
     * Current time from the clock of the dependency container, so that tests can freeze it.
     *
     * @return int
     */
    public static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }

    /**
     * A new random UUID.
     *
     * @return string
     */
    public static function uuid(): string {
        return \core\uuid::generate();
    }

    /**
     * Load the library with the curl class of the core.
     *
     * @return void
     */
    public static function require_filelib(): void {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
    }

    /**
     * Whether the code runs on the test site of Behat, where the capacity planner is simulated.
     *
     * @return bool
     */
    public static function is_behat_site(): bool {
        return self::detect('behatsite', fn() => defined('BEHAT_SITE_RUNNING') && BEHAT_SITE_RUNNING);
    }

    /**
     * Module name of the activity that a course module form edits.
     *
     * @param object $formwrapper Instance of moodleform_mod.
     * @return string
     */
    public static function form_modulename(object $formwrapper): string {
        if (!method_exists($formwrapper, 'get_current')) {
            return '';
        }
        $current = $formwrapper->get_current();
        return is_object($current) ? (string) ($current->modulename ?? '') : '';
    }
}
