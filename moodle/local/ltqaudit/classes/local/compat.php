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

namespace local_ltqaudit\local;

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. The plugin uses only APIs that exist unchanged in Moodle 5.1, 5.2
 * and 5.3; this class answers the questions that depend on the site: the feature key in the control console, the
 * instance id of local_ltqplatform (weak dependency), the request id of the web server, the origin of the request and
 * the current time. Unit tests can override single results.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Feature key of the security log in the control console. */
    public const FEATURE = 'local_ltqaudit';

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
     * Whether the security log is switched on in the control console. During installation or uninstallation the
     * classes of the console may be missing; the feature is then off.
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
     * Whether the feature key of a report source is switched on. A source without a key is always on; an unknown key
     * is off.
     *
     * @param string|null $feature Feature key of the source.
     * @return bool
     */
    public static function source_enabled(?string $feature): bool {
        if ($feature === null) {
            return true;
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared($feature)) {
            return false;
        }
        return $class::enabled($feature, \context_system::instance());
    }

    /**
     * UUID of the instance from local_ltqplatform (forced by the platform in config.php), null without that plugin
     * or without a valid value.
     *
     * @return string|null
     */
    public static function instance_id(): ?string {
        if (self::has_override('instance')) {
            return self::$overrides['instance'];
        }
        $class = '\\local_ltqplatform\\local\\platform';
        if (!class_exists($class) || !method_exists($class, 'instance_id')) {
            return null;
        }
        $id = (string) $class::instance_id();
        return $id === '' ? null : $id;
    }

    /**
     * Request id that nginx sets in the header X-Request-ID (04, section 12), so that the forwarded line is found
     * together with the other lines of the request. Only letters, digits, dot, colon, underscore and hyphen, at most
     * 128 characters; anything else is dropped.
     *
     * @return string|null
     */
    public static function request_id(): ?string {
        if (self::has_override('requestid')) {
            return self::$overrides['requestid'];
        }
        $value = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
        if (!is_string($value) || !preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $value)) {
            return null;
        }
        return $value;
    }

    /**
     * IP address of the request as the core determines it (getremoteaddr() honours the reverse proxy settings);
     * empty for command line scripts and scheduled tasks.
     *
     * @return string
     */
    public static function ip(): string {
        if (self::has_override('ip')) {
            return (string) self::$overrides['ip'];
        }
        if (CLI_SCRIPT && empty($_SERVER['REMOTE_ADDR'])) {
            return '';
        }
        return (string) getremoteaddr('');
    }

    /**
     * Origin of the request: cli, ws, ajax or web.
     *
     * @return string
     */
    public static function origin(): string {
        if (self::has_override('origin')) {
            return (string) self::$overrides['origin'];
        }
        if (CLI_SCRIPT) {
            return 'cli';
        }
        if (defined('WS_SERVER') && WS_SERVER) {
            return 'ws';
        }
        if (AJAX_SCRIPT) {
            return 'ajax';
        }
        return 'web';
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
