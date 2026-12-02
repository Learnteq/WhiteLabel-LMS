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
 * Steps and state of the assistant: provider, connection, login page, summary.
 *
 * The state lives in config_plugins of the plugin (template, protocol, issuerid, completed) and in the settings of the
 * core and of auth_saml2. The assistant continues at the first open step.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class wizard {
    /** @var string[] Steps in order. */
    public const STEPS = ['provider', 'connection', 'login', 'summary'];

    /**
     * Chosen template key, empty before step 1.
     *
     * @return string
     */
    public static function template(): string {
        $template = (string) get_config('local_ltqsso', 'template');
        return providers::exists($template) ? $template : '';
    }

    /**
     * Protocol of the chosen template, empty before step 1.
     *
     * @return string
     */
    public static function protocol(): string {
        $template = self::template();
        return $template === '' ? '' : providers::protocol($template);
    }

    /**
     * Store the template of step 1.
     *
     * @param string $template Template key.
     * @return void
     */
    public static function set_template(string $template): void {
        if (!providers::exists($template)) {
            throw new \coding_exception('Unknown template.');
        }
        set_config('template', $template, 'local_ltqsso');
        set_config('protocol', providers::protocol($template), 'local_ltqsso');
    }

    /**
     * Whether the connection of the chosen protocol is configured.
     *
     * @return bool
     */
    public static function connection_done(): bool {
        if (self::protocol() === providers::SAML) {
            return status::saml_active();
        }
        return self::protocol() === providers::OIDC && status::oidc_active();
    }

    /**
     * Whether a step can be opened.
     *
     * @param string $step Step name.
     * @return bool
     */
    public static function reachable(string $step): bool {
        switch ($step) {
            case 'provider':
                return true;
            case 'connection':
                return self::template() !== '';
            default:
                return self::connection_done();
        }
    }

    /**
     * First open step, where the assistant continues.
     *
     * @return string
     */
    public static function current_step(): string {
        if (self::template() === '') {
            return 'provider';
        }
        if (!self::connection_done()) {
            return 'connection';
        }
        return get_config('local_ltqsso', 'logindone') ? 'summary' : 'login';
    }

    /**
     * Context of the template local_ltqsso/stepper.
     *
     * @param string $current Current step.
     * @return array
     */
    public static function stepper(string $current): array {
        $steps = [];
        $currentindex = array_search($current, self::STEPS, true);
        foreach (self::STEPS as $index => $step) {
            $iscurrent = $step === $current;
            $done = !$iscurrent && $index < $currentindex && self::reachable($step);
            $reachable = self::reachable($step);
            $steps[] = [
                'number' => $index + 1,
                'name' => get_string('step_' . $step, 'local_ltqsso'),
                'current' => $iscurrent,
                'done' => $done,
                'state' => get_string(
                    $iscurrent ? 'stepstate_current' : ($done ? 'stepstate_done' : 'stepstate_open'),
                    'local_ltqsso'
                ),
                'url' => (!$iscurrent && $reachable)
                    ? (new \moodle_url('/local/ltqsso/index.php', ['step' => $step]))->out(false) : '',
            ];
        }
        return [
            'steps' => $steps,
            'progress' => get_string('stepprogress', 'local_ltqsso', (object) [
                'current' => $currentindex + 1,
                'total' => count(self::STEPS),
                'name' => get_string('step_' . $current, 'local_ltqsso'),
            ]),
        ];
    }

    /**
     * Name of the login button of the active provider.
     *
     * @return string
     */
    public static function button_name(): string {
        if (self::protocol() === providers::SAML) {
            return (string) get_config('auth_saml2', 'idpdefaultname');
        }
        $issuer = oidc::get_issuer();
        return $issuer ? (string) $issuer->get('loginpagename') : '';
    }

    /**
     * Context of the template local_ltqsso/summary.
     *
     * @return array
     */
    public static function summary(): array {
        global $CFG;
        $protocol = self::protocol();
        $template = self::template();
        $active = status::sso_active();
        $mode = login_settings::get_mode();
        $warnings = [];
        if (!empty($CFG->alternateloginurl)) {
            $warnings[] = ['text' => get_string('summary_warn_alternateloginurl', 'local_ltqsso')];
        }
        if ($mode === login_settings::MODE_SSOONLY && !login_settings::emergency_enabled()) {
            $warnings[] = ['text' => get_string('summary_warn_noemergency', 'local_ltqsso')];
        }
        $issuer = oidc::get_issuer();
        if ($protocol === providers::OIDC && $issuer && !$issuer->get('requireconfirmation')) {
            // The core links the first login to an existing account with the same e-mail address, also to admins.
            $warnings[] = ['text' => get_string('summary_warn_emaillink', 'local_ltqsso')];
            if (trim((string) $issuer->get('alloweddomains')) === '') {
                $warnings[] = ['text' => get_string('summary_warn_nodomains', 'local_ltqsso')];
            }
        }
        if ($protocol === providers::SAML && get_config('auth_saml2', 'mdlattr') === 'email') {
            $warnings[] = ['text' => get_string('summary_warn_samlemail', 'local_ltqsso')];
        }
        if ($mode === login_settings::MODE_SSOONLY) {
            // The mode "single sign-on only" hides the form only; these ways stay open (US-E01-002 AK2).
            if (!empty($CFG->registerauth)) {
                $warnings[] = ['text' => get_string('summary_warn_selfregistration', 'local_ltqsso')];
            }
            if (!empty($CFG->guestloginbutton)) {
                $warnings[] = ['text' => get_string('summary_warn_guestlogin', 'local_ltqsso')];
            }
            $manual = login_settings::count_manual_accounts();
            if ($manual > 0) {
                $warnings[] = ['text' => get_string('summary_warn_manualaccounts', 'local_ltqsso', $manual)];
            }
        }
        $items = [
            ['label' => get_string('summary_provider', 'local_ltqsso'),
                'value' => $template !== '' ? get_string('template_' . $template, 'local_ltqsso') : '-'],
            ['label' => get_string('summary_protocol', 'local_ltqsso'),
                'value' => $protocol !== '' ? get_string('protocol_' . $protocol, 'local_ltqsso') : '-'],
            ['label' => get_string('summary_button', 'local_ltqsso'), 'value' => self::button_name() ?: '-'],
            ['label' => get_string('summary_active', 'local_ltqsso'),
                'value' => get_string($active ? 'summary_active_yes' : 'summary_active_no', 'local_ltqsso')],
            ['label' => get_string('summary_loginmode', 'local_ltqsso'),
                'value' => get_string('loginmode_' . $mode, 'local_ltqsso')],
            ['label' => get_string('summary_emergency', 'local_ltqsso'),
                'value' => login_settings::emergency_enabled()
                    ? login_settings::emergency_url()->out(false) : get_string('summary_emergency_cli', 'local_ltqsso')],
        ];
        if ($protocol === providers::SAML) {
            $items[] = ['label' => get_string('spmetadata', 'local_ltqsso'), 'value' => saml::sp_metadata_url()->out(false)];
        }
        $backup = login_settings::get_backup();
        return [
            'items' => $items,
            'warnings' => $warnings,
            'haswarnings' => !empty($warnings),
            'mfa' => status::mfa(),
            'canrollback' => $backup !== null,
            'rollbackurl' => (new \moodle_url('/local/ltqsso/index.php', ['action' => 'rollback']))->out(false),
            'completed' => (bool) get_config('local_ltqsso', 'completed'),
        ];
    }
}
