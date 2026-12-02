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
 * Login page and authentication order through settings of the core, with backup and rollback (US-E01-002).
 *
 * The assistant changes only these settings of the core: the list of enabled authentication plugins (auth), the
 * display of the manual login form (showloginform) and the instructions on the login page (auth_instructions). Before
 * the first change it stores their values in config_plugins (local_ltqsso/backup); the settings of auth_saml2 are backed
 * up by saml::ensure_backup() (local_ltqsso/backup_saml2). The rollback writes them back, disables the issuer created
 * by the assistant and removes the backups. The uninstallation runs the rollback as well.
 *
 * "Only single sign-on" hides the manual login form with showloginform. Persons with a manual account (the admins)
 * keep an emergency access: the page /local/ltqsso/emergency.php shows the login form of the core, which posts to
 * /login/index.php as usual. Without the page the core way remains: php admin/cli/cfg.php --name=showloginform --set=1.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class login_settings {
    /** @var string Login page with single sign-on and the manual login form. */
    public const MODE_BOTH = 'both';

    /** @var string Login page with single sign-on only; manual login through the emergency access. */
    public const MODE_SSOONLY = 'ssoonly';

    /** @var string[] Settings of the core that the assistant changes and backs up. */
    public const CORE_SETTINGS = ['auth', 'showloginform', 'auth_instructions'];

    /**
     * Store the values of the core settings before the first change. Later calls keep the first backup, so that the
     * rollback always returns to the state before the assistant.
     *
     * @return bool True if a backup was created now.
     */
    public static function ensure_backup(): bool {
        if (self::get_backup() !== null) {
            return false;
        }
        $values = [];
        foreach (self::CORE_SETTINGS as $name) {
            $value = get_config('core', $name);
            $values[$name] = $value === false ? null : (string) $value;
        }
        set_config('backup', json_encode(['values' => $values, 'time' => compat::now()]), 'local_ltqsso');
        return true;
    }

    /**
     * Stored backup.
     *
     * @return array|null Keys values (setting name to value, null for not set) and time; null without backup.
     */
    public static function get_backup(): ?array {
        $raw = get_config('local_ltqsso', 'backup');
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $backup = json_decode($raw, true);
        if (!is_array($backup) || !isset($backup['values']) || !is_array($backup['values'])) {
            return null;
        }
        return $backup;
    }

    /**
     * Write a setting of the core and record the change in the configuration log of the core.
     *
     * @param string $name Setting name.
     * @param string|null $value New value, null to remove the setting.
     * @return void
     */
    public static function write_core(string $name, ?string $value): void {
        $old = get_config('core', $name);
        $old = $old === false ? null : (string) $old;
        if ($old === $value) {
            return;
        }
        add_to_config_log($name, $old, $value, 'core');
        if ($value === null) {
            unset_config($name);
        } else {
            set_config($name, $value);
        }
    }

    /**
     * Enable an authentication plugin with the API of the core, after the backup.
     *
     * @param string $auth Name of the authentication plugin, for example oauth2 or saml2.
     * @return void
     */
    public static function enable_auth(string $auth): void {
        self::ensure_backup();
        \core\plugininfo\auth::enable_plugin($auth, 1);
    }

    /**
     * Number of active accounts with a password of this site (authentication "Manual accounts") that are not site
     * admins. "Single sign-on only" hides the login form, but these accounts can still log in with the password.
     *
     * @return int
     */
    public static function count_manual_accounts(): int {
        global $CFG, $DB;
        $admins = array_filter(array_map('intval', explode(',', (string) ($CFG->siteadmins ?? ''))));
        $params = ['auth' => 'manual', 'guestid' => (int) ($CFG->siteguest ?? 0)];
        $select = 'auth = :auth AND deleted = 0 AND suspended = 0 AND id <> :guestid';
        if ($admins) {
            [$notin, $adminparams] = $DB->get_in_or_equal($admins, SQL_PARAMS_NAMED, 'admin', false);
            $select .= ' AND id ' . $notin;
            $params += $adminparams;
        }
        return $DB->count_records_select('user', $select, $params);
    }

    /**
     * Current login mode, read from the core.
     *
     * @return string MODE_BOTH or MODE_SSOONLY.
     */
    public static function get_mode(): string {
        $value = get_config('core', 'showloginform');
        return ($value !== false && !$value) ? self::MODE_SSOONLY : self::MODE_BOTH;
    }

    /**
     * Whether the emergency access page is available.
     *
     * @return bool
     */
    public static function emergency_enabled(): bool {
        $value = get_config('local_ltqsso', 'emergencyaccess');
        return $value === false || (bool) $value;
    }

    /**
     * Address of the emergency access.
     *
     * @return \moodle_url
     */
    public static function emergency_url(): \moodle_url {
        return new \moodle_url('/local/ltqsso/emergency.php');
    }

    /**
     * Apply the settings of the login step.
     *
     * @param string $mode MODE_BOTH or MODE_SSOONLY.
     * @param bool $emergency Whether the emergency access page is available.
     * @param string $instructions Instructions for the login page, empty to keep the current text.
     * @return void
     * @throws \moodle_exception nosso if "only single sign-on" is chosen without an active provider.
     */
    public static function apply(string $mode, bool $emergency, string $instructions = ''): void {
        if ($mode === self::MODE_SSOONLY && !status::sso_active()) {
            throw new \moodle_exception('error_nosso', 'local_ltqsso');
        }
        self::ensure_backup();
        set_config('emergencyaccess', $emergency ? 1 : 0, 'local_ltqsso');
        self::write_core('showloginform', $mode === self::MODE_SSOONLY ? '0' : '1');
        if ($instructions !== '') {
            self::write_core('auth_instructions', $instructions);
        }
        $protocol = (string) get_config('local_ltqsso', 'protocol');
        \local_ltqsso\event\configuration_updated::create_for_area('login', in_array($protocol, ['oidc', 'saml'], true)
            ? $protocol : '')->trigger();
    }

    /**
     * Restore the settings of the core and of auth_saml2 from the backups and disable the issuer of the assistant.
     *
     * @return bool False if there was no backup.
     */
    public static function rollback(): bool {
        global $CFG;
        $backup = self::get_backup();
        if ($backup === null) {
            return false;
        }
        $values = $backup['values'];
        $before = array_filter(explode(',', (string) ($values['auth'] ?? '')));
        $now = array_filter(explode(',', (string) ($CFG->auth ?? '')));
        // Disable added plugins with the API of the core, so that their sessions end as in the admin page.
        foreach (array_diff($now, $before) as $auth) {
            \core\plugininfo\auth::enable_plugin($auth, 0);
        }
        foreach (self::CORE_SETTINGS as $name) {
            if (array_key_exists($name, $values)) {
                self::write_core($name, $values[$name] === null ? null : (string) $values[$name]);
            }
        }
        \core_plugin_manager::reset_caches();
        saml::restore_backup();
        $issuerid = (int) get_config('local_ltqsso', 'issuerid');
        if ($issuerid && \core\oauth2\issuer::record_exists($issuerid)) {
            // Same as \core\oauth2\api::disable_issuer(), without its capability check, because the rollback also
            // runs during the uninstallation from the command line without a logged in admin.
            $issuer = new \core\oauth2\issuer($issuerid);
            $issuer->set('enabled', 0);
            $issuer->update();
        }
        unset_config('backup', 'local_ltqsso');
        \local_ltqsso\event\configuration_rolled_back::create_for_backup((int) ($backup['time'] ?? 0))->trigger();
        set_config('completed', 0, 'local_ltqsso');
        set_config('logindone', 0, 'local_ltqsso');
        return true;
    }

    /**
     * Show the manual login form again if the login page shows single sign-on only. Used when the plugin is
     * uninstalled after the rollback, because the emergency access page disappears with the plugin; this covers the
     * case without backup (settings made outside of the assistant).
     *
     * @return void
     */
    public static function restore_login_form(): void {
        $backup = self::get_backup();
        if (self::get_mode() === self::MODE_SSOONLY) {
            $value = $backup['values']['showloginform'] ?? null;
            self::write_core('showloginform', ($value === null || $value === '0') ? '1' : (string) $value);
        }
    }
}
