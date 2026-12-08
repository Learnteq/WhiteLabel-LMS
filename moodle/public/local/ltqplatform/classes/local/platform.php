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
 * Settings that the platform delivers to the instance (07, section 8.2).
 *
 * In the SaaS the operator sets them as forced plugin settings in config.php. Only forced values are read: a value
 * stored in the database, for example by an administrator of the customer, is ignored, so that nobody inside the
 * instance can redirect the instance token to another host or change the package values. Without forced values every
 * function of the plugin is without effect: no limits, no reservations, no notices. The instance token is read from a
 * mounted file and is never stored in the database, shown, logged or exported. Only the Behat test site, which has no
 * config.php of the platform, reads the values from the database.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class platform {
    /** @var string Component name. */
    public const COMPONENT = 'local_ltqplatform';

    /** @var int Default threshold of participants from which a reservation is needed (US-E23-014). */
    public const DEFAULT_THRESHOLD = 300;

    /** @var int Default lead time of a reservation in hours (US-E23-014 AK1). */
    public const DEFAULT_LEAD_HOURS = 48;

    /** @var int Largest accepted token file in bytes. */
    public const MAX_TOKEN_FILE_SIZE = 4096;

    /** @var string Token state: no file configured. */
    public const TOKEN_UNSET = 'unset';

    /** @var string Token state: the file cannot be read or holds no token. */
    public const TOKEN_UNREADABLE = 'unreadable';

    /** @var string Token state: a token was read. */
    public const TOKEN_OK = 'ok';

    /** @var string[] Settings that the platform delivers; shown on the settings page. */
    public const KEYS = ['instanceid', 'capacityapiurl', 'tokenfile', 'portalurl', 'limits', 'notices', 'examthreshold',
        'examleadhours'];

    /**
     * Value of a setting as trimmed text, only if the platform forced it in config.php.
     *
     * @param string $name Setting name.
     * @return string Empty if the setting is not forced.
     */
    public static function get(string $name): string {
        global $CFG;
        $forced = $CFG->forced_plugin_settings[self::COMPONENT] ?? [];
        if (is_array($forced) && array_key_exists($name, $forced)) {
            $value = $forced[$name];
        } else if (compat::is_behat_site()) {
            $value = get_config(self::COMPONENT, $name);
        } else {
            return '';
        }
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Whether the platform forced a setting in config.php.
     *
     * @param string $name Setting name.
     * @return bool
     */
    public static function is_forced(string $name): bool {
        global $CFG;
        $forced = $CFG->forced_plugin_settings[self::COMPONENT] ?? [];
        return is_array($forced) && array_key_exists($name, $forced);
    }

    /**
     * Readable state of a setting for the settings page: the forced value, never the token.
     *
     * @param string $name Setting name, one of KEYS.
     * @return string HTML, escaped.
     */
    public static function describe(string $name): string {
        if ($name === 'tokenfile') {
            return s(get_string('settings_token_' . self::token_state(), 'local_ltqplatform'));
        }
        if (!self::is_forced($name) && !compat::is_behat_site()) {
            if ($name === 'examthreshold' || $name === 'examleadhours') {
                $default = $name === 'examthreshold' ? self::DEFAULT_THRESHOLD : self::DEFAULT_LEAD_HOURS;
                return s(get_string('settings_default', 'local_ltqplatform', $default));
            }
            return s(get_string('settings_notforced', 'local_ltqplatform'));
        }
        $value = self::get($name);
        if ($value === '') {
            return s(get_string('settings_empty', 'local_ltqplatform'));
        }
        $valid = match ($name) {
            'instanceid' => self::instance_id() !== '',
            'capacityapiurl' => self::capacity_url() !== '',
            'portalurl' => self::portal_url() !== '',
            'examthreshold', 'examleadhours' => ctype_digit($value),
            default => true,
        };
        if (!$valid) {
            return s(get_string('settings_invalid', 'local_ltqplatform'));
        }
        if ($name === 'limits' || $name === 'notices') {
            return s(get_string('settings_json_set', 'local_ltqplatform'));
        }
        return \html_writer::tag('code', s($value));
    }

    /**
     * UUID of the instance in the control plane, empty if it is missing or malformed.
     *
     * @return string
     */
    public static function instance_id(): string {
        $id = strtolower(self::get('instanceid'));
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $id) ? $id : '';
    }

    /**
     * Base URL of the capacity planner without trailing slash, empty if it is missing or not an absolute HTTPS URL
     * (07, section 8.5: the token is only sent over HTTPS).
     *
     * @return string
     */
    public static function capacity_url(): string {
        $url = rtrim(self::get('capacityapiurl'), '/');
        if ($url === '' || !preg_match('#^https://[^\s/?\#@]+(/[^\s?\#]*)?$#iD', $url)) {
            return '';
        }
        return $url;
    }

    /**
     * Address of the customer portal for the package administration, empty if none is configured.
     *
     * @return string
     */
    public static function portal_url(): string {
        $url = self::get('portalurl');
        return preg_match('#^https://[^\s<>"\']+$#iD', $url) ? $url : '';
    }

    /**
     * Number of participants from which a registration is needed.
     *
     * @return int
     */
    public static function threshold(): int {
        $value = self::get('examthreshold');
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : self::DEFAULT_THRESHOLD;
    }

    /**
     * Lead time of a registration in hours, as shown to teachers; the capacity planner checks it.
     *
     * @return int
     */
    public static function lead_hours(): int {
        $value = self::get('examleadhours');
        return ctype_digit($value) ? (int) $value : self::DEFAULT_LEAD_HOURS;
    }

    /**
     * Whether the connection to the capacity planner is configured: instance id, planner URL and token file.
     *
     * @return bool
     */
    public static function is_capacity_configured(): bool {
        return self::instance_id() !== '' && self::capacity_url() !== '' && self::get('tokenfile') !== '';
    }

    /**
     * State of the instance token, without the token itself.
     *
     * @return string One of the TOKEN_ constants.
     */
    public static function token_state(): string {
        if (self::get('tokenfile') === '') {
            return self::TOKEN_UNSET;
        }
        return self::read_token() === null ? self::TOKEN_UNREADABLE : self::TOKEN_OK;
    }

    /**
     * The instance token: first non-empty line of the token file.
     *
     * @return string|null Null if no file is configured or it cannot be read.
     */
    public static function read_token(): ?string {
        $path = self::get('tokenfile');
        if ($path === '') {
            return null;
        }
        // The file is replaced when the token rotates; the size must not come from the stat cache.
        clearstatcache(true, $path);
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }
        $size = @filesize($path);
        if ($size === false || $size > self::MAX_TOKEN_FILE_SIZE) {
            return null;
        }
        $content = @file_get_contents($path);
        if ($content === false) {
            return null;
        }
        foreach (preg_split('/\R/', $content) as $line) {
            $line = trim($line);
            if ($line !== '') {
                return preg_match('/^[\x21-\x7e]+$/D', $line) ? $line : null;
            }
        }
        return null;
    }
}
