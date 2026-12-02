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
 * Templates for common identity providers: protocol, address pattern and the usual names of the attributes.
 *
 * The templates only prefill the forms. Names of providers appear as text, without logos or other brand elements.
 * Attributes that a provider does not send by default (department, manager) stay empty unless the provider documents a
 * usual name; the admin adds them in the provider and in the mapping.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class providers {
    /** @var string Protocol OpenID Connect. */
    public const OIDC = 'oidc';

    /** @var string Protocol SAML 2.0. */
    public const SAML = 'saml';

    /** @var string[] Fields of the attribute mapping, in the order of the forms. */
    public const FIELDS = ['firstname', 'lastname', 'email', 'username', 'department', 'manager'];

    /**
     * All templates, indexed by key.
     *
     * Keys of a template: protocol, url (address pattern shown as example), scopes (OpenID Connect), domainrequired
     * (OpenID Connect providers that serve every account of the world), note (string key of a hint below the mapping,
     * empty for none) and the attribute name per field of FIELDS. Microsoft Entra ID maps the username to sub: the user
     * information endpoint of Entra, the only source of auth_oauth2, sends neither oid nor preferred_username, and the
     * e-mail address can change.
     *
     * @return array
     */
    public static function all(): array {
        return [
            'entra' => [
                'protocol' => self::OIDC,
                'url' => 'https://login.microsoftonline.com/TENANT-ID/v2.0',
                'scopes' => 'openid profile email',
                'domainrequired' => false,
                'firstname' => 'given_name',
                'lastname' => 'family_name',
                'email' => 'email',
                'username' => 'sub',
                'department' => '',
                'manager' => '',
                'note' => 'mapping_entra_note',
            ],
            'google' => [
                'protocol' => self::OIDC,
                'url' => 'https://accounts.google.com',
                'scopes' => 'openid profile email',
                'domainrequired' => true,
                'firstname' => 'given_name',
                'lastname' => 'family_name',
                'email' => 'email',
                'username' => 'email',
                'department' => '',
                'manager' => '',
                'note' => '',
            ],
            'keycloak' => [
                'protocol' => self::OIDC,
                'url' => 'https://sso.example.org/realms/REALM',
                'scopes' => 'openid profile email',
                'domainrequired' => false,
                'firstname' => 'given_name',
                'lastname' => 'family_name',
                'email' => 'email',
                'username' => 'preferred_username',
                'department' => 'department',
                'manager' => 'manager',
                'note' => '',
            ],
            'oidc' => [
                'protocol' => self::OIDC,
                'url' => 'https://idp.example.org',
                'scopes' => 'openid profile email',
                'domainrequired' => false,
                'firstname' => 'given_name',
                'lastname' => 'family_name',
                'email' => 'email',
                'username' => 'preferred_username',
                'department' => '',
                'manager' => '',
                'note' => '',
            ],
            'adfs' => [
                'protocol' => self::SAML,
                'url' => 'https://adfs.example.org/FederationMetadata/2007-06/FederationMetadata.xml',
                'scopes' => '',
                'domainrequired' => false,
                'firstname' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/givenname',
                'lastname' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/surname',
                'email' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress',
                'username' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/upn',
                'department' => '',
                'manager' => '',
                'note' => '',
            ],
            'shibboleth' => [
                'protocol' => self::SAML,
                'url' => 'https://idp.example.org/idp/shibboleth',
                'scopes' => '',
                'domainrequired' => false,
                'firstname' => 'urn:oid:2.5.4.42',
                'lastname' => 'urn:oid:2.5.4.4',
                'email' => 'urn:oid:0.9.2342.19200300.100.1.3',
                'username' => 'urn:oid:1.3.6.1.4.1.5923.1.1.1.6',
                'department' => 'urn:oid:2.5.4.11',
                'manager' => 'urn:oid:0.9.2342.19200300.100.1.10',
                'note' => '',
            ],
            'saml' => [
                'protocol' => self::SAML,
                'url' => 'https://idp.example.org/metadata',
                'scopes' => '',
                'domainrequired' => false,
                'firstname' => 'givenName',
                'lastname' => 'sn',
                'email' => 'mail',
                'username' => 'uid',
                'department' => 'ou',
                'manager' => 'manager',
                'note' => '',
            ],
        ];
    }

    /**
     * One template; the generic template of OpenID Connect for unknown keys.
     *
     * @param string $key Template key.
     * @return array
     */
    public static function get(string $key): array {
        $all = self::all();
        return $all[$key] ?? $all['oidc'];
    }

    /**
     * Whether a template key exists.
     *
     * @param string $key Template key.
     * @return bool
     */
    public static function exists(string $key): bool {
        return array_key_exists($key, self::all());
    }

    /**
     * Protocol of a template.
     *
     * @param string $key Template key.
     * @return string
     */
    public static function protocol(string $key): string {
        return self::get($key)['protocol'];
    }
}
