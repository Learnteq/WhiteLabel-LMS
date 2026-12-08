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

namespace tool_ltqmetrics\local;

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of classes, methods, columns and
 * installed components instead. Unit tests can override single results.
 *
 * @package    tool_ltqmetrics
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
     * Value of a test override.
     *
     * @param string $feature Feature name.
     * @param mixed $default Value without override.
     * @return mixed
     */
    private static function overridden(string $feature, mixed $default): mixed {
        if (self::$overrides !== null && array_key_exists($feature, self::$overrides)) {
            return self::$overrides[$feature];
        }
        return $default;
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
     * Whether the flag service of the control console can be read. Without it the flag metric is left out.
     *
     * @return bool
     */
    public static function has_console(): bool {
        return self::detect('console', fn() => self::is_installed('local_ltqconsole')
            && class_exists('\\local_ltqconsole\\api\\features')
            && method_exists('\\local_ltqconsole\\api\\features', 'get_declarations')
            && method_exists('\\local_ltqconsole\\api\\features', 'enabled'));
    }

    /**
     * Instance values of all feature flags of the control console.
     *
     * @return array Feature key to bool, sorted by key; empty without the console.
     */
    public static function console_flags(): array {
        if (!self::has_console()) {
            return [];
        }
        $class = '\\local_ltqconsole\\api\\features';
        $flags = [];
        foreach (array_keys($class::get_declarations()) as $key) {
            $flags[(string) $key] = (bool) $class::enabled((string) $key, \context_system::instance());
        }
        ksort($flags);
        return $flags;
    }

    /**
     * Whether the adhoc task table records the remaining attempts (column attemptsavailable).
     *
     * @return bool
     */
    public static function has_adhoc_attempts(): bool {
        return self::detect('adhocattempts', function (): bool {
            global $DB;
            return array_key_exists('attemptsavailable', $DB->get_columns('task_adhoc'));
        });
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
     * Current time from the clock of the dependency container, so that tests can freeze it.
     *
     * @return int
     */
    public static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }

    /**
     * Version of the database server, as reported by the driver.
     *
     * @return string
     */
    public static function db_server_version(): string {
        global $DB;
        $info = $DB->get_server_info();
        return (string) ($info['version'] ?? '');
    }

    /**
     * Whether the code base is newer than the installed database (upgrade pending).
     *
     * @return bool
     */
    public static function upgrade_pending(): bool {
        return self::detect('upgradepending', fn() => moodle_needs_upgrading());
    }

    /**
     * Installed plugins of the suite and all installed plugins that are not standard plugins of the core.
     *
     * @return array Component to array with the keys version (installed version), release and source ("suite" for
     *     plugins whose name starts with "ltq", "addon" for the others), sorted by component.
     */
    public static function plugin_inventory(): array {
        $inventory = self::overridden('plugininventory', null);
        if (is_array($inventory)) {
            return $inventory;
        }
        $inventory = [];
        foreach (\core_plugin_manager::instance()->get_plugins() as $type => $plugins) {
            foreach ($plugins as $name => $info) {
                $suite = str_starts_with((string) $name, 'ltq');
                if ($info->versiondb === null || (!$suite && $info->is_standard())) {
                    continue;
                }
                $inventory[$type . '_' . $name] = [
                    'version' => (string) $info->versiondb,
                    'release' => (string) ($info->release ?? ''),
                    'source' => $suite ? 'suite' : 'addon',
                ];
            }
        }
        ksort($inventory);
        return $inventory;
    }

    /**
     * Callbacks registered for a hook, each with the keys component and callback; disabled ones are left out.
     *
     * @param string $hookclass Class of the hook.
     * @return array
     */
    public static function hook_callbacks(string $hookclass): array {
        $manager = \core\di::get(\core\hook\manager::class);
        $callbacks = [];
        foreach ($manager->get_callbacks_for_hook($hookclass) as $definition) {
            if (!empty($definition['disabled'])) {
                continue;
            }
            $callbacks[] = ['component' => (string) $definition['component'], 'callback' => $definition['callback']];
        }
        return $callbacks;
    }

    /**
     * Decrypt a value stored by an encrypted password setting.
     *
     * @param string $value Stored value.
     * @return string|null Plain value, null if it cannot be decrypted.
     */
    public static function decrypt(string $value): ?string {
        try {
            return \core\encryption::decrypt($value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Whether an address lies in one of the given networks, using the subnet syntax of the core.
     *
     * @param string $address IPv4 or IPv6 address.
     * @param string $networks Networks separated by commas or line breaks.
     * @return bool
     */
    public static function address_in_networks(string $address, string $networks): bool {
        $list = implode(',', array_filter(array_map('trim', preg_split('/[\s,;]+/', $networks))));
        if ($list === '' || $address === '') {
            return false;
        }
        return address_in_subnet($address, $list);
    }
}
