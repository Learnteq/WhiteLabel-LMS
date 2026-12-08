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

namespace local_ltqsso\local;

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of plugins, classes and methods instead.
 * Unit tests can override single results, for example to simulate the third party plugin auth_saml2.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Feature key of the plugin in the control console. */
    public const FEATURE = 'local_ltqsso';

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
     * Whether the third party plugin auth_saml2 is installed. The plugin is a soft dependency (01, row auth_saml2):
     * without it the assistant shows a hint with the installation steps and offers OpenID Connect.
     *
     * @return bool
     */
    public static function saml2_available(): bool {
        if (self::has_override('saml2')) {
            return (bool) self::$overrides['saml2'];
        }
        $dir = \core_component::get_component_directory('auth_saml2');
        return $dir !== null && is_dir($dir) && file_exists($dir . '/auth.php')
            && get_config('auth_saml2', 'version') !== false;
    }

    /**
     * Whether the multi-factor authentication of the core (tool_mfa) is installed.
     *
     * @return bool
     */
    public static function mfa_available(): bool {
        if (self::has_override('mfa')) {
            return (bool) self::$overrides['mfa'];
        }
        return \core_component::get_component_directory('tool_mfa') !== null
            && get_config('tool_mfa', 'version') !== false;
    }

    /**
     * Admin settings of auth_saml2 from the admin tree, indexed by setting name, so that values pass through the own
     * setting classes of the plugin (for example the processing of the metadata). Empty when the page is missing.
     *
     * @return array
     */
    public static function saml2_admin_settings(): array {
        global $CFG;
        if (self::has_override('saml2settings')) {
            return (array) self::$overrides['saml2settings'];
        }
        require_once($CFG->libdir . '/adminlib.php');
        $page = admin_get_root(true, true)->locate('authsettingsaml2');
        if (!$page || !property_exists($page, 'settings') || !$page->settings) {
            return [];
        }
        $result = [];
        foreach ($page->settings as $setting) {
            if (is_object($setting) && ($setting->plugin ?? '') === 'auth_saml2') {
                $result[$setting->name] = $setting;
            }
        }
        return $result;
    }

    /**
     * Custom user profile fields as input name (profile_field_shortname) to display name.
     *
     * @return array
     */
    public static function profile_fields(): array {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $result = [];
        foreach (get_profile_field_list() as $fields) {
            foreach ($fields as $inputname => $name) {
                $result[$inputname] = $name;
            }
        }
        return $result;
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
