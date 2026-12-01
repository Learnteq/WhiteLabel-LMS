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

namespace tool_ltqpresets\local;

/**
 * Block list for secrets and security critical settings (ADR-0013 point 7, N8 and N10 of the threat model).
 *
 * A preset never contains passwords, keys, tokens or other credentials, neither in an export nor in an import.
 * Settings are recognised by the class of the admin setting (password fields), by name patterns, by an explicit list
 * and by the core list of sensitive settings of the admin presets (adminpresets/sensiblesettings). Values are also
 * checked against patterns of keys and tokens before they are exported or applied. A second list names security
 * critical settings that may only be set in config.php.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class secrets {
    /** @var string Fixed, language neutral marker stored instead of a protected value; shown as value_protected. */
    public const PROTECTED_VALUE = '[protected]';

    /** @var string[] Markers of earlier development versions that are still recognised in recorded runs. */
    private const LEGACY_MARKERS = ['[geschützt]'];

    /** @var string[] Patterns of setting names that hold secrets. */
    private const NAME_PATTERNS = [
        '/(^|_)(password|passwd|pass|pwd|passphrase)$/i',
        '/secret/i',
        '/token/i',
        '/(^|_)(api|access|private|public|client|shared|licen[cs]e|encryption|signing|site)?_?key$/i',
        '/(^|_)salt$/i',
        '/pepper/i',
        '/credential/i',
        '/certificate/i',
    ];

    /** @var string[] Secrets by name, `component/name` with component core for the main configuration. */
    private const SECRET_SETTINGS = [
        'core/airnotifieraccesskey',
        'core/cronremotepassword',
        'core/jabberpassword',
        'core/messageinbound_hostpass',
        'core/passwordsaltmain',
        'core/proxypassword',
        'core/recaptchaprivatekey',
        'core/recaptchapublickey',
        'core/registrationtoken',
        'core/siteidentifier',
        'core/smtppass',
        'core/smtpuser',
        'core/supportemail',
        'core/badges_badgesalt',
        'core/calendar_exportsalt',
    ];

    /** @var string[] Security critical settings that may only be set in config.php, never by a preset (N8). */
    private const CRITICAL_SETTINGS = [
        'core/additionalhtmlfooter',
        'core/additionalhtmlhead',
        'core/additionalhtmltopofbody',
        'core/allowframembedding',
        'core/allowthemechangeonurl',
        'core/aspellpath',
        'core/auth',
        'core/cookiehttponly',
        'core/cookiesecure',
        'core/curlsecurityallowedport',
        'core/curlsecurityblockedhosts',
        'core/debug',
        'core/debugdisplay',
        'core/enablewebservices',
        'core/geoip2file',
        'core/pathtodot',
        'core/pathtodu',
        'core/pathtogs',
        'core/pathtopdftoppm',
        'core/pathtophp',
        'core/pathtopython',
        'core/pathtounoconv',
        'core/preventexecpath',
        'core/proxybypass',
        'core/proxyhost',
        'core/proxyport',
        'core/proxytype',
        'core/proxyuser',
        'core/reverseproxy',
        'core/siteadmins',
        'core/smtphosts',
        'core/sslproxy',
        'core/theme',
        'core/webserviceprotocols',
        'antivirus_clamav/pathtoclam',
        'filter_mathjaxloader/httpsurl',
        'local_ltqconsole/packagefeatures',
        'theme_ltq/customscss',
    ];

    /** @var string[] Patterns of values that look like keys or tokens. */
    private const VALUE_PATTERNS = [
        '/-----BEGIN [A-Z ]*(PRIVATE KEY|CERTIFICATE|PUBLIC KEY)-----/',
        '/\beyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\./',
        '/\b(sk|pk|rk)[-_](live|test|proj)?[-_]?[A-Za-z0-9]{16,}/',
        '/\bgh[pousr]_[A-Za-z0-9]{30,}/',
        '/\bAKIA[0-9A-Z]{16}\b/',
        '/\bxox[abposr]-[A-Za-z0-9-]{10,}/',
    ];

    /**
     * Whether a setting holds a secret.
     *
     * @param string $component Component, core for the main configuration.
     * @param string $name Setting name.
     * @param object|null $setting Admin setting if known; password fields are always secrets.
     * @return bool
     */
    public static function is_secret_setting(string $component, string $name, ?object $setting = null): bool {
        if ($setting !== null && self::is_password_field($setting)) {
            return true;
        }
        foreach (self::NAME_PATTERNS as $pattern) {
            if (preg_match($pattern, $name)) {
                return true;
            }
        }
        $address = $component . '/' . $name;
        return in_array($address, self::SECRET_SETTINGS, true) || in_array($address, self::core_sensitive_settings(), true);
    }

    /**
     * Whether a stored value is the marker of a protected value.
     *
     * @param string|null $value Stored value.
     * @return bool
     */
    public static function is_protected_marker(?string $value): bool {
        return $value === self::PROTECTED_VALUE || in_array($value, self::LEGACY_MARKERS, true);
    }

    /**
     * Readable form of a value: the localised text for the marker of protected values, the value otherwise.
     *
     * @param string $value Value.
     * @return string
     */
    public static function display(string $value): string {
        return self::is_protected_marker($value) ? get_string('value_protected', 'tool_ltqpresets') : $value;
    }

    /**
     * Whether a setting is security critical and may only be set in config.php.
     *
     * @param string $component Component, core for the main configuration.
     * @param string $name Setting name.
     * @return bool
     */
    public static function is_critical_setting(string $component, string $name): bool {
        if (str_starts_with($name, 'pathto')) {
            return true;
        }
        return in_array($component . '/' . $name, self::CRITICAL_SETTINGS, true);
    }

    /**
     * Whether a value looks like a key, a token or a certificate (N10).
     *
     * @param string $value Value.
     * @return bool
     */
    public static function looks_like_secret(string $value): bool {
        foreach (self::VALUE_PATTERNS as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }
        // A single long token of letters and digits, for example a web service token of 32 hexadecimal characters.
        $trimmed = trim($value);
        return strlen($trimmed) >= 32 && preg_match('/^[A-Za-z0-9+\/=_-]+$/', $trimmed)
            && preg_match('/[0-9]/', $trimmed) && preg_match('/[A-Za-z]/', $trimmed);
    }

    /**
     * Whether an admin setting is a password field.
     *
     * The class names are aliases of namespaced classes in newer versions, which keeps instanceof working.
     *
     * @param object $setting Admin setting.
     * @return bool
     */
    private static function is_password_field(object $setting): bool {
        foreach (['admin_setting_configpasswordunmask', 'admin_setting_encryptedpassword'] as $class) {
            if (is_a($setting, $class)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Sensitive settings of the core admin presets, as `component/name`.
     *
     * The core setting adminpresets/sensiblesettings lists entries as name, two at signs and the plugin, `none` meaning the main
     * configuration.
     *
     * @return string[]
     */
    private static function core_sensitive_settings(): array {
        $list = (string) get_config('adminpresets', 'sensiblesettings');
        $result = [];
        foreach (explode(',', $list) as $entry) {
            $parts = explode('@@', trim($entry));
            if (count($parts) !== 2 || $parts[0] === '') {
                continue;
            }
            $component = trim($parts[1]) === 'none' ? 'core' : trim($parts[1]);
            $result[] = $component . '/' . trim($parts[0]);
        }
        return $result;
    }
}
