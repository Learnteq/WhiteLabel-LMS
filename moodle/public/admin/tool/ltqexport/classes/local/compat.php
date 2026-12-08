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

namespace tool_ltqexport\local;

/**
 * Feature detection for differences between Moodle versions, optional plugins and the site (ADR-0012).
 *
 * Code never compares version numbers or branches. The plugin uses only APIs that exist unchanged in Moodle 5.1, 5.2
 * and 5.3 (Backup API, Task API, File API, Messaging API, External API); this class answers the questions that depend
 * on the site: the feature flag of the control console, whether a plugin belongs to the standard distribution, the
 * versions of the code base and the current time. Unit tests can override single results.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Feature key of the plugin in the control console. */
    public const FEATURE = 'tool_ltqexport';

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
     * Whether a plugin belongs to the standard distribution of Moodle. Elements of other plugins are skipped when a
     * backup is restored on a site without them (US-E20-002 AK3).
     *
     * @param string $type Plugin type, for example mod or block.
     * @param string $name Plugin name without the type.
     * @return bool
     */
    public static function is_standard_plugin(string $type, string $name): bool {
        if (self::has_override('standard:' . $type . '_' . $name)) {
            return (bool) self::$overrides['standard:' . $type . '_' . $name];
        }
        $list = \core_plugin_manager::standard_plugins_list($type);
        return is_array($list) && in_array($name, $list, true);
    }

    /**
     * Get a lock of the core, so that two tasks of a job cannot finish it twice.
     *
     * @param string $resource Name of the locked resource.
     * @param int $timeout Seconds to wait for the lock.
     * @return \core\lock\lock|null The lock or null if it could not be taken in time.
     */
    public static function get_lock(string $resource, int $timeout = 10): ?\core\lock\lock {
        if (self::has_override('lock') && !self::$overrides['lock']) {
            return null;
        }
        $lock = \core\lock\lock_config::get_lock_factory('tool_ltqexport')->get_lock($resource, $timeout);
        return $lock ?: null;
    }

    /**
     * Release of the Moodle code base without the build, for example 5.3.1.
     *
     * @return string
     */
    public static function moodle_release(): string {
        global $CFG;
        if (self::has_override('moodlerelease')) {
            return (string) self::$overrides['moodlerelease'];
        }
        $release = trim((string) ($CFG->release ?? ''));
        return preg_match('/^[0-9][0-9.]*[0-9A-Za-z+-]*/', $release, $matches) ? $matches[0] : $release;
    }

    /**
     * Version of the suite from the forced setting suiteversion of tool_ltqmetrics, if the platform sets it, otherwise
     * unknown.
     *
     * @return string
     */
    public static function suite_version(): string {
        if (self::has_override('suiteversion')) {
            return (string) self::$overrides['suiteversion'];
        }
        $value = trim((string) get_config('tool_ltqmetrics', 'suiteversion'));
        return preg_match('/^[0-9A-Za-z.+-]{1,40}$/', $value) ? $value : 'unknown';
    }

    /**
     * Release of the backup format of the core, for example 5.3.
     *
     * @return string
     */
    public static function backup_release(): string {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        return (string) \backup::RELEASE;
    }

    /**
     * Whether the current request is a call of a web service with a token (not a call of the browser session by AJAX).
     * Such a client cannot fetch pluginfile.php and needs the address of webservice/pluginfile.php.
     *
     * @return bool
     */
    public static function is_webservice_request(): bool {
        if (self::has_override('webservice')) {
            return (bool) self::$overrides['webservice'];
        }
        return defined('WS_SERVER') && WS_SERVER;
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
