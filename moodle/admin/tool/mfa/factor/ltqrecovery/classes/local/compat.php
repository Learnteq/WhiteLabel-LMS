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

namespace factor_ltqrecovery\local;

/**
 * Feature detection for differences between Moodle versions and the control console (ADR-0012).
 *
 * Code never compares version numbers or branches. The factor API of tool_mfa that the plugin uses (object_factor_base,
 * the tables tool_mfa and tool_mfa_secrets, the settings lockout and factor_order) is the same in Moodle 5.1, 5.2 and
 * 5.3; the only detected features are the control console and the lock factory of the core.
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Feature key of the plugin in the control console. */
    public const FEATURE = 'factor_ltqrecovery';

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
     * Whether multi-factor authentication of the core is switched on for the site.
     *
     * @return bool
     */
    public static function mfa_enabled(): bool {
        if (self::has_override('mfa')) {
            return (bool) self::$overrides['mfa'];
        }
        return class_exists(\tool_mfa\manager::class) && (bool) get_config('tool_mfa', 'enabled');
    }

    /**
     * Whether the current session is a "Log in as" session of the core.
     *
     * @return bool
     */
    public static function is_loggedinas(): bool {
        if (self::has_override('loggedinas')) {
            return (bool) self::$overrides['loggedinas'];
        }
        return \core\session\manager::is_loggedinas();
    }

    /**
     * Get a lock of the core for one person, so that a code cannot be used twice by parallel requests.
     *
     * @param int $userid Id of the person.
     * @return \core\lock\lock|null The lock or null if it could not be taken within five seconds.
     */
    public static function get_user_lock(int $userid): ?\core\lock\lock {
        if (self::has_override('userlock') && !self::$overrides['userlock']) {
            return null;
        }
        $factory = \core\lock\lock_config::get_lock_factory('factor_ltqrecovery');
        $lock = $factory->get_lock('user' . $userid, 5);
        return $lock ?: null;
    }
}
