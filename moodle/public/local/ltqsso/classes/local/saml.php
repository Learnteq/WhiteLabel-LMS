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
 * SAML 2.0 through the third party plugin auth_saml2 (US-E16-001), a soft dependency.
 *
 * Without auth_saml2 the assistant shows the installation steps and never fails. With auth_saml2 it writes the
 * configuration of that plugin: every value passes through the admin setting of auth_saml2 when the admin tree has it
 * (so that the plugin processes the metadata itself), otherwise through set_config. The names follow the settings of
 * auth_saml2 and the field mapping convention of the core for authentication plugins (field_map_<field>,
 * field_updatelocal_<field>). Validation of signatures, lifetime and audience of assertions is done by auth_saml2.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class saml {
    /** @var string Component of the third party plugin. */
    public const COMPONENT = 'auth_saml2';

    /** @var string Name of the backup of the settings of auth_saml2 in config_plugins of local_ltqsso. */
    public const BACKUP = 'backup_saml2';

    /** @var string[] Internal field of the core per field of the mapping, except username and manager. */
    public const INTERNAL = [
        'firstname' => 'firstname',
        'lastname' => 'lastname',
        'email' => 'email',
        'department' => 'department',
    ];

    /**
     * Address of the metadata of the service provider (this site), served by auth_saml2.
     *
     * @return \moodle_url
     */
    public static function sp_metadata_url(): \moodle_url {
        return new \moodle_url('/auth/saml2/sp/metadata.php');
    }

    /**
     * Current values for the form, read from the configuration of auth_saml2.
     *
     * @return array
     */
    public static function get_values(): array {
        $config = (array) get_config(self::COMPONENT);
        $result = [
            'name' => (string) ($config['idpdefaultname'] ?? ''),
            'idpmetadata' => (string) ($config['idpmetadata'] ?? ''),
            'spentityid' => (string) ($config['spentityid'] ?? ''),
            'mdlattr' => (string) ($config['mdlattr'] ?? 'username'),
            'autocreate' => (int) ($config['autocreate'] ?? 1),
            'wantassertionssigned' => (int) ($config['wantassertionssigned'] ?? 1),
            'claim_username' => (string) ($config['idpattr'] ?? ''),
            'managerfield' => '',
            'claim_manager' => '',
        ];
        foreach (self::INTERNAL as $field => $internal) {
            $result['claim_' . $field] = (string) ($config['field_map_' . $internal] ?? '');
        }
        foreach (array_keys(compat::profile_fields()) as $profilefield) {
            if (!empty($config['field_map_' . $profilefield])) {
                $result['managerfield'] = $profilefield;
                $result['claim_manager'] = (string) $config['field_map_' . $profilefield];
                break;
            }
        }
        return $result;
    }

    /**
     * Values of auth_saml2 for the data of the form.
     *
     * @param \stdClass $data Data of the form: name, idpmetadata, spentityid, mdlattr, autocreate,
     *     wantassertionssigned, claim_<field> and managerfield.
     * @return array Setting name to value.
     */
    public static function build_values(\stdClass $data): array {
        $values = [
            'idpdefaultname' => trim((string) $data->name),
            'idpmetadata' => trim((string) $data->idpmetadata),
            'idpattr' => trim((string) ($data->claim_username ?? '')),
            'mdlattr' => in_array($data->mdlattr ?? '', ['username', 'email', 'idnumber'], true) ? $data->mdlattr : 'username',
            'autocreate' => empty($data->autocreate) ? '0' : '1',
            'wantassertionssigned' => empty($data->wantassertionssigned) ? '0' : '1',
        ];
        $spentityid = trim((string) ($data->spentityid ?? ''));
        if ($spentityid !== '') {
            $values['spentityid'] = $spentityid;
        }
        $internal = self::INTERNAL;
        $managerfield = (string) ($data->managerfield ?? '');
        if ($managerfield !== '' && array_key_exists($managerfield, compat::profile_fields())) {
            $internal['manager'] = $managerfield;
        }
        foreach ($internal as $field => $internalfield) {
            $claim = trim((string) ($data->{'claim_' . $field} ?? ''));
            $values['field_map_' . $internalfield] = $claim;
            $values['field_updatelocal_' . $internalfield] = $claim === '' ? 'oncreate' : 'onlogin';
        }
        return $values;
    }

    /**
     * Write the configuration of auth_saml2 and enable the plugin. The previous values of all written settings are
     * backed up before (see ensure_backup()), so that the rollback restores an existing SAML configuration.
     *
     * @param \stdClass $data Data of the form, see build_values().
     * @return array Names of settings that auth_saml2 rejected, with the message of the plugin.
     * @throws \moodle_exception saml2missing if auth_saml2 is not installed.
     */
    public static function save(\stdClass $data): array {
        require_capability('moodle/site:config', \context_system::instance());
        if (!compat::saml2_available()) {
            throw new \moodle_exception('error_saml2missing', 'local_ltqsso');
        }
        login_settings::ensure_backup();
        $values = self::build_values($data);
        self::ensure_backup(array_keys($values));
        $settings = compat::saml2_admin_settings();
        $errors = [];
        foreach ($values as $name => $value) {
            $setting = $settings[$name] ?? null;
            if ($setting !== null && method_exists($setting, 'write_setting')) {
                $original = $setting->get_setting();
                $error = $setting->write_setting($value);
                if ($error !== '' && $error !== null && $error !== true) {
                    // Plain text; escaped once when it is printed.
                    $errors[$name] = clean_param(strip_tags((string) $error), PARAM_TEXT);
                    continue;
                }
                if (method_exists($setting, 'post_write_settings')) {
                    $setting->post_write_settings($original);
                }
                continue;
            }
            set_config($name, $value, self::COMPONENT);
        }
        if (!$errors) {
            login_settings::enable_auth('saml2');
            \local_ltqsso\event\configuration_updated::create_for_area('saml', providers::SAML)->trigger();
        }
        return $errors;
    }

    /**
     * Back up the current values of settings of auth_saml2 before the assistant writes them (local_ltqsso/backup_saml2).
     * A setting already in the backup keeps its first value, so that the rollback returns to the state before the
     * assistant. Only values that the assistant writes are stored: no key or certificate of the service provider.
     *
     * @param array $names Names of the settings of auth_saml2.
     * @return void
     */
    public static function ensure_backup(array $names): void {
        $backup = self::get_backup() ?? [];
        $changed = false;
        foreach ($names as $name) {
            $name = (string) $name;
            if (array_key_exists($name, $backup)) {
                continue;
            }
            $value = get_config(self::COMPONENT, $name);
            $backup[$name] = $value === false ? null : (string) $value;
            $changed = true;
        }
        if ($changed) {
            set_config(self::BACKUP, json_encode($backup), 'local_ltqsso');
        }
    }

    /**
     * Backed up values of auth_saml2.
     *
     * @return array|null Setting name to previous value (null for not set); null without backup.
     */
    public static function get_backup(): ?array {
        $raw = get_config('local_ltqsso', self::BACKUP);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $backup = json_decode($raw, true);
        return is_array($backup) ? $backup : null;
    }

    /**
     * Whether auth_saml2 has a configuration that the assistant would replace without a backup of its own.
     *
     * @return bool
     */
    public static function has_foreign_configuration(): bool {
        return trim((string) get_config(self::COMPONENT, 'idpmetadata')) !== '' && self::get_backup() === null;
    }

    /**
     * Write the backed up values back to auth_saml2 and remove the backup. Non-empty values pass through the admin
     * settings of auth_saml2 when they exist, so that the plugin processes the metadata again; empty or missing values
     * are written with set_config or removed. Without auth_saml2 only the backup is removed.
     *
     * @return bool Whether values were restored.
     */
    public static function restore_backup(): bool {
        $backup = self::get_backup();
        unset_config(self::BACKUP, 'local_ltqsso');
        if ($backup === null || !compat::saml2_available()) {
            return false;
        }
        $settings = compat::saml2_admin_settings();
        foreach ($backup as $name => $value) {
            $setting = $settings[$name] ?? null;
            if ($value === null) {
                unset_config($name, self::COMPONENT);
                continue;
            }
            if ($value !== '' && $setting !== null && method_exists($setting, 'write_setting')) {
                $error = $setting->write_setting($value);
                if ($error === '' || $error === null || $error === true) {
                    continue;
                }
            }
            set_config($name, $value, self::COMPONENT);
        }
        return true;
    }
}
