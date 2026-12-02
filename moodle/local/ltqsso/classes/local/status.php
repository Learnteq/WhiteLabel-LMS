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
 * State of the single sign-on, read from the core: issuer of auth_oauth2, auth_saml2, login page and tool_mfa.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class status {
    /**
     * Whether an authentication plugin is enabled in the core.
     *
     * @param string $auth Name of the authentication plugin.
     * @return bool
     */
    public static function auth_enabled(string $auth): bool {
        return in_array($auth, \core\plugininfo\auth::get_enabled_plugins() ?: [], true);
    }

    /**
     * Whether the issuer of the assistant shows its button on the login page: auth_oauth2 is enabled and the issuer is
     * enabled, configured and available for login.
     *
     * @return bool
     */
    public static function oidc_active(): bool {
        $issuer = oidc::get_issuer();
        return $issuer !== null && self::auth_enabled('oauth2') && $issuer->get('enabled')
            && $issuer->is_available_for_login();
    }

    /**
     * Whether auth_saml2 is installed, enabled and has metadata of an identity provider.
     *
     * @return bool
     */
    public static function saml_active(): bool {
        return compat::saml2_available() && self::auth_enabled('saml2')
            && trim((string) get_config('auth_saml2', 'idpmetadata')) !== '';
    }

    /**
     * Whether a provider of the assistant is active.
     *
     * @return bool
     */
    public static function sso_active(): bool {
        return self::oidc_active() || self::saml_active();
    }

    /**
     * Status of the multi-factor authentication of the core for privileged roles (US-E16-006). The assistant only
     * reads the settings of tool_mfa; it configures no own factor.
     *
     * Privileged roles are the site admins and every role with the archetype manager (US-E16-006 AK1). The factor
     * "Role" of the core gives its points only to persons without the selected roles, so these roles must all be
     * selected. Single sign-on as a factor (factor "Authentication type" with oauth2 or saml2) is a warning: it gives
     * every account of the provider the points of a second factor, and the core cannot check a proof of the provider
     * such as acr or AuthnContext (US-E16-006 AK3, OP-7.S04).
     *
     * @return array Keys available, enabled, items (list of name, ok, warning, text, state) and url.
     */
    public static function mfa(): array {
        $url = (new \moodle_url('/admin/settings.php', ['section' => 'managemfa']))->out(false);
        if (!compat::mfa_available()) {
            return ['available' => false, 'enabled' => false, 'items' => [], 'url' => $url];
        }
        $enabled = (bool) get_config('tool_mfa', 'enabled');
        $factor = fn(string $name): bool => (bool) get_config('factor_' . $name, 'enabled');
        $strong = $factor('totp') || $factor('webauthn');
        $roles = array_filter(array_map('trim', explode(',', (string) get_config('factor_role', 'roles'))));
        $required = array_merge(['admin'], array_map('strval', array_keys(get_archetype_roles('manager'))));
        $privileged = $factor('role') && !array_diff($required, $roles);
        $goodauth = array_filter(explode(',', (string) get_config('factor_auth', 'goodauth')));
        $ssotrusted = $factor('auth') && (in_array('oauth2', $goodauth, true) || in_array('saml2', $goodauth, true));
        $items = [
            ['name' => 'mfa_enabled', 'ok' => $enabled, 'warning' => false],
            ['name' => 'mfa_strong', 'ok' => $strong, 'warning' => false],
            ['name' => 'mfa_privileged', 'ok' => $privileged, 'warning' => false],
            ['name' => 'mfa_ssonotfactor', 'ok' => !$ssotrusted, 'warning' => $ssotrusted],
        ];
        foreach ($items as $index => $item) {
            $items[$index]['text'] = get_string('status_' . $item['name'] . ($item['ok'] ? '_ok' : '_missing'), 'local_ltqsso');
            $state = $item['ok'] ? 'status_ok' : ($item['warning'] ? 'status_warning' : 'status_open');
            $items[$index]['state'] = get_string($state, 'local_ltqsso');
        }
        return ['available' => true, 'enabled' => $enabled, 'items' => $items, 'url' => $url];
    }
}
