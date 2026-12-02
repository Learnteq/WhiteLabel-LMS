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

namespace local_ltqsso\tests;

use local_ltqsso\local\compat;

/**
 * Base class of the unit tests of local_ltqsso: discovery documents, metadata, an issuer created through the assistant
 * and reset of the feature detection.
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class sso_testcase extends \advanced_testcase {
    /** @var string Issuer of the test provider. */
    public const ISSUER = 'https://idp.example.org/realms/staff';

    /** @var string Client secret used in the tests; it must never appear in results, events or logs. */
    public const SECRET = 'S3cret-Value-For-Tests-7f2c';

    /**
     * Reset the database and the feature detection; the curl security of the site is switched off, so that the tests
     * resolve no host names. Single tests switch it on again.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        compat::override_for_testing(['feature' => true]);
        set_config('curlsecurityblockedhosts', '');
        set_config('curlsecurityallowedport', '');
    }

    /**
     * Reset the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Discovery document of the test provider as JSON.
     *
     * @param array $remove Keys to leave out.
     * @return string
     */
    protected static function discovery(array $remove = []): string {
        $document = [
            'issuer' => self::ISSUER,
            'authorization_endpoint' => self::ISSUER . '/protocol/openid-connect/auth',
            'token_endpoint' => self::ISSUER . '/protocol/openid-connect/token',
            'userinfo_endpoint' => self::ISSUER . '/protocol/openid-connect/userinfo',
            'jwks_uri' => self::ISSUER . '/protocol/openid-connect/certs',
            'scopes_supported' => ['openid', 'profile', 'email'],
            'code_challenge_methods_supported' => ['S256'],
            'claims_supported' => ['sub', 'email', 'given_name', 'family_name', 'preferred_username', 'department'],
        ];
        return json_encode(array_diff_key($document, array_flip($remove)));
    }

    /**
     * Metadata of a SAML identity provider.
     *
     * @param bool $certificate Whether a signing certificate is included.
     * @param string $validuntil Value of validUntil, empty for none.
     * @return string
     */
    protected static function saml_metadata(bool $certificate = true, string $validuntil = ''): string {
        $valid = $validuntil !== '' ? ' validUntil="' . $validuntil . '"' : '';
        $key = $certificate ? '<md:KeyDescriptor use="signing"><ds:KeyInfo><ds:X509Data><ds:X509Certificate>MIIC'
            . '</ds:X509Certificate></ds:X509Data></ds:KeyInfo></md:KeyDescriptor>' : '';
        return '<?xml version="1.0"?><md:EntityDescriptor xmlns:md="urn:oasis:names:tc:SAML:2.0:metadata" '
            . 'xmlns:ds="http://www.w3.org/2000/09/xmldsig#" entityID="https://idp.example.org/idp/shibboleth"' . $valid . '>'
            . '<md:IDPSSODescriptor protocolSupportEnumeration="urn:oasis:names:tc:SAML:2.0:protocol">' . $key
            . '<md:SingleSignOnService Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect" '
            . 'Location="https://idp.example.org/idp/profile/SAML2/Redirect/SSO"/></md:IDPSSODescriptor></md:EntityDescriptor>';
    }

    /**
     * Form data of the OpenID Connect step.
     *
     * @param array $overrides Values to change.
     * @return \stdClass
     */
    protected static function oidc_data(array $overrides = []): \stdClass {
        return (object) array_merge([
            'name' => 'Staff account',
            'baseurl' => self::ISSUER . '/.well-known/openid-configuration',
            'clientid' => 'lms',
            'clientsecret' => self::SECRET,
            'loginscopes' => 'openid profile email',
            'alloweddomains' => 'example.org',
            'requireconfirmation' => 0,
            'emailverified' => 1,
            'image' => '',
            'claim_firstname' => 'given_name',
            'claim_lastname' => 'family_name',
            'claim_email' => 'email',
            'claim_username' => 'preferred_username',
            'claim_department' => 'department',
            'claim_manager' => '',
            'managerfield' => '',
        ], $overrides);
    }

    /**
     * Create the issuer through the assistant, with a mocked discovery document.
     *
     * @param array $overrides Values of the form to change.
     * @return \core\oauth2\issuer
     */
    protected function create_issuer(array $overrides = []): \core\oauth2\issuer {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        \curl::mock_response(self::discovery());
        return \local_ltqsso\local\oidc::save(self::oidc_data($overrides));
    }

    /**
     * Create a custom text profile field.
     *
     * @param string $shortname Short name.
     * @return string Input name of the field (profile_field_shortname).
     */
    protected function create_profile_field(string $shortname = 'manager'): string {
        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text',
            'shortname' => $shortname,
            'name' => 'Manager',
        ]);
        return 'profile_field_' . $shortname;
    }
}
