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

namespace local_ltqenrol\local;

/**
 * Feature detection and access to services of the core that tests replace.
 *
 * Code never compares version numbers or branches (ADR-0012). Unit tests can override single results.
 *
 * @package    local_ltqenrol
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
     * Whether a feature key of this plugin is switched on in the control console (ADR-0013).
     *
     * The console is a hard dependency. During installation or uninstallation its classes may still be missing; the
     * feature is then off.
     *
     * @param string $feature Feature key.
     * @return bool
     */
    public static function feature_enabled(string $feature): bool {
        if (self::$overrides !== null && array_key_exists('feature:' . $feature, self::$overrides)) {
            return (bool) self::$overrides['feature:' . $feature];
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared($feature)) {
            return false;
        }
        return $class::enabled($feature);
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
     * Check a key against the password policy of the site. Newer branches offer the check as a service of the
     * dependency container, older ones as a function.
     *
     * @param string $password Key.
     * @param string $message Message of the policy when the key is refused.
     * @return bool Whether the key meets the policy.
     */
    public static function check_password_policy(string $password, string &$message): bool {
        $class = '\\core\\authentication\\password';
        if (class_exists($class)) {
            return (bool) \core\di::get($class)->check_policy($password, $message);
        }
        return (bool) check_password_policy($password, $message);
    }
}
