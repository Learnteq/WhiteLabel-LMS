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

use local_ltqsso\tests\sso_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/sso_testcase.php');

/**
 * Tests of the connection test with the curl mock of the core.
 *
 * The mock of the core returns the queued answers last in, first out and skips the network; the security checks of
 * the tester run before every request.
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(connection_tester::class)]
final class connection_tester_test extends sso_testcase {
    /**
     * Load the curl class of the core.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->libdir . '/filelib.php');
    }

    /**
     * Discovery addresses become issuer addresses; only absolute http and https addresses are valid.
     */
    public function test_addresses(): void {
        $this->assertSame(self::ISSUER, connection_tester::normalise_issuer_url(' ' . self::ISSUER . '/ '));
        $this->assertSame(
            self::ISSUER,
            connection_tester::normalise_issuer_url(self::ISSUER . connection_tester::DISCOVERY_SUFFIX)
        );
        $this->assertTrue(connection_tester::is_valid_url(self::ISSUER));
        $this->assertFalse(connection_tester::is_valid_url('ftp://idp.example.org'));
        $this->assertFalse(connection_tester::is_valid_url('https://user:pass@idp.example.org'));
        $this->assertFalse(connection_tester::is_valid_url('idp.example.org'));
        $this->assertFalse(connection_tester::is_valid_url(''));
        $this->assertSame('invalidurl', (new connection_tester())->test_oidc('javascript:alert(1)')['code']);
    }

    /**
     * A complete discovery document and an accepted client give a successful result with the details.
     */
    public function test_oidc_client_accepted(): void {
        \curl::mock_response(json_encode(['access_token' => 'abc', 'token_type' => 'Bearer']));
        \curl::mock_response(self::discovery());
        $result = (new connection_tester())->test_oidc(
            self::ISSUER,
            'lms',
            self::SECRET,
            ['given_name', 'family_name', 'email', 'manager']
        );
        $this->assertTrue($result['ok']);
        $this->assertSame('clientok', $result['code']);
        $this->assertSame('warning', $result['severity']);
        $labels = array_column($result['details'], 'value', 'label');
        $this->assertSame(self::ISSUER, $labels[get_string('test_detail_issuer', 'local_ltqsso')]);
        $this->assertStringStartsWith('3 ', $labels[get_string('test_detail_claims', 'local_ltqsso')]);
        $this->assertSame(get_string('yes'), $labels[get_string('test_detail_pkce', 'local_ltqsso')]);
        $this->assertStringContainsString('manager', $result['warnings'][0]['text']);
        $this->assertStringNotContainsString(self::SECRET, json_encode($result));
    }

    /**
     * Without client data the test only reads the discovery document; with all claims named the result is a success.
     */
    public function test_oidc_discovery_only(): void {
        \curl::mock_response(self::discovery());
        $result = (new connection_tester())->test_oidc(
            self::ISSUER . connection_tester::DISCOVERY_SUFFIX,
            '',
            '',
            ['email']
        );
        $this->assertSame('oidcok', $result['code']);
        $this->assertSame('success', $result['severity']);
        $this->assertFalse($result['haswarnings']);
    }

    /**
     * A wrong secret is reported as unknown client; an unsupported check is reported as not verified.
     */
    public function test_oidc_client_errors(): void {
        \curl::mock_response(json_encode(['error' => 'invalid_client', 'error_description' => '<b>x</b>']));
        \curl::mock_response(self::discovery());
        $result = (new connection_tester())->test_oidc(self::ISSUER, 'lms', 'wrong');
        $this->assertFalse($result['ok']);
        $this->assertSame('invalidclient', $result['code']);
        $this->assertSame('danger', $result['severity']);
        $this->assertStringNotContainsString('<b>', json_encode($result));

        \curl::mock_response(json_encode(['error' => 'unauthorized_client']));
        \curl::mock_response(self::discovery());
        $result = (new connection_tester())->test_oidc(self::ISSUER, 'lms', self::SECRET);
        $this->assertTrue($result['ok']);
        $this->assertSame('clientunverified', $result['code']);
        $this->assertSame('warning', $result['severity']);
    }

    /**
     * Invalid answers: no JSON, missing user information endpoint, issuer that differs from the address.
     */
    public function test_oidc_invalid_documents(): void {
        \curl::mock_response('<html>Login</html>');
        $this->assertSame('invalidjson', (new connection_tester())->test_oidc(self::ISSUER)['code']);

        \curl::mock_response(self::discovery(['userinfo_endpoint']));
        $result = (new connection_tester())->test_oidc(self::ISSUER);
        $this->assertSame('missingendpoint', $result['code']);
        $this->assertStringContainsString('userinfo_endpoint', $result['message']);

        \curl::mock_response(self::discovery());
        $result = (new connection_tester())->test_oidc('https://other.example.org');
        $this->assertSame('oidcok', $result['code']);
        $this->assertContains(get_string('test_warn_issuer', 'local_ltqsso'), array_column($result['warnings'], 'text'));
    }

    /**
     * Internal addresses are blocked by the security settings of the core before any request.
     */
    public function test_blocked_address(): void {
        set_config('curlsecurityblockedhosts', "127.0.0.0/8\nlocalhost");
        set_config('curlsecurityallowedport', "443\n80");
        // A queued answer would be returned if a request was made; it must stay unused.
        \curl::mock_response(self::discovery());
        $tester = new connection_tester();
        $this->assertSame('blocked', $tester->test_oidc('http://127.0.0.1:8099/realms/staff')['code']);
        $this->assertSame('blocked', $tester->test_saml('https://127.0.0.1/metadata')['code']);
        $this->assertSame('blocked', $tester->test_oidc('https://localhost/realms/staff')['code']);
        $this->assertSame('blocked', $tester->test_oidc('https://192.0.2.10:8443/realms/staff')['code']);
        // The queued answer is still there and is consumed now.
        $this->assertSame('oidcok', (new connection_tester())->test_oidc('https://192.0.2.10')['code']);
    }

    /**
     * SAML metadata from XML and from an address.
     */
    public function test_saml_metadata(): void {
        $tester = new connection_tester();
        $result = $tester->test_saml(self::saml_metadata());
        $this->assertSame('samlok', $result['code']);
        $this->assertSame('success', $result['severity']);
        $values = array_column($result['details'], 'value', 'label');
        $this->assertSame('https://idp.example.org/idp/shibboleth', $values[get_string('test_detail_entityid', 'local_ltqsso')]);

        \curl::mock_response(self::saml_metadata(false, '2020-01-01T00:00:00Z'));
        $result = $tester->test_saml('https://idp.example.org/metadata');
        $this->assertSame('samlok', $result['code']);
        $this->assertSame('warning', $result['severity']);
        $texts = array_column($result['warnings'], 'text');
        $this->assertContains(get_string('test_warn_certificate', 'local_ltqsso'), $texts);
        $this->assertContains(get_string('test_warn_expired', 'local_ltqsso'), $texts);
    }

    /**
     * Invalid metadata: document type declarations (entity expansion), no identity provider, no XML, no address.
     */
    public function test_saml_invalid(): void {
        $tester = new connection_tester();
        $xxe = '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><x>&e;</x>';
        $this->assertSame('invalidxml', $tester->test_saml($xxe)['code']);
        $this->assertNull(connection_tester::parse_saml_metadata($xxe));
        $this->assertSame('invalidxml', $tester->test_saml('<not xml')['code']);
        $sp = '<md:EntityDescriptor xmlns:md="urn:oasis:names:tc:SAML:2.0:metadata" entityID="x"><md:SPSSODescriptor/>'
            . '</md:EntityDescriptor>';
        $this->assertSame('noidp', $tester->test_saml($sp)['code']);
        $this->assertSame('invalidurl', $tester->test_saml('')['code']);
        $this->assertSame('invalidurl', $tester->test_saml('metadata.xml')['code']);
    }

    /**
     * A document type declaration is rejected in every encoding, also in UTF-16, where a byte search does not find it
     * (QA-S0.1.0-S-005).
     */
    public function test_saml_doctype_utf16(): void {
        $xml = '<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE x [<!ENTITY e "expanded">]>'
            . substr(self::saml_metadata(), strlen('<?xml version="1.0"?>'));
        $utf16 = "\xFF\xFE" . mb_convert_encoding($xml, 'UTF-16LE', 'UTF-8');
        $this->assertFalse(stripos($utf16, '<!DOCTYPE'));
        $this->assertNull(connection_tester::parse_saml_metadata($utf16));
        // The same metadata without the declaration are accepted in UTF-16.
        $plain = '<?xml version="1.0" encoding="UTF-16"?>' . substr(self::saml_metadata(), strlen('<?xml version="1.0"?>'));
        $parsed = connection_tester::parse_saml_metadata("\xFF\xFE" . mb_convert_encoding($plain, 'UTF-16LE', 'UTF-8'));
        $this->assertSame('https://idp.example.org/idp/shibboleth', $parsed['entityid']);
    }
}
