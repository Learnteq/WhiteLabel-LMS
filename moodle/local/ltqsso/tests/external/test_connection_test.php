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

namespace local_ltqsso\external;

use core_external\external_api;
use local_ltqsso\local\compat;
use local_ltqsso\tests\sso_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/sso_testcase.php');

/**
 * Tests of the web service local_ltqsso_test_connection.
 *
 * @package    local_ltqsso
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(test_connection::class)]
final class test_connection_test extends sso_testcase {
    /**
     * Call the function like the web service layer and clean the result with the return structure.
     *
     * @param array $args Arguments.
     * @return array
     */
    private static function call(array $args): array {
        $result = test_connection::execute(...array_values(array_merge([
            'protocol' => 'oidc',
            'source' => self::ISSUER,
            'clientid' => '',
            'clientsecret' => '',
            'claims' => [],
        ], $args)));
        return external_api::clean_returnvalue(test_connection::execute_returns(), $result);
    }

    /**
     * The function is registered as AJAX function with moodle/site:config.
     */
    public function test_registered(): void {
        global $DB;
        $function = $DB->get_record('external_functions', ['name' => 'local_ltqsso_test_connection'], '*', MUST_EXIST);
        $this->assertSame('moodle/site:config', $function->capabilities);
    }

    /**
     * Admins test SAML metadata and OpenID Connect; for the saved client an empty secret means the stored one, and
     * the answer never contains the secret.
     */
    public function test_admin(): void {
        $this->setAdminUser();
        $result = self::call(['protocol' => 'saml', 'source' => self::saml_metadata()]);
        $this->assertTrue($result['ok']);
        $this->assertSame('samlok', $result['code']);

        $this->create_issuer();
        \curl::mock_response(json_encode(['access_token' => 'abc']));
        \curl::mock_response(self::discovery());
        $result = self::call(['clientid' => 'lms', 'claims' => ['email']]);
        $this->assertSame('clientok', $result['code']);
        $this->assertStringNotContainsString(self::SECRET, json_encode($result));

        // Another client ID never gets the stored secret: only the discovery document is read.
        \curl::mock_response(self::discovery());
        $result = self::call(['clientid' => 'other']);
        $this->assertSame('oidcok', $result['code']);
    }

    /**
     * The stored secret is bound to the saved provider (QA-S0.1.0-S-002): another address with the saved client ID
     * gets no secret, and a token endpoint without https or different from the saved one never receives it. A queued
     * token answer that stays unused proves that no request with the secret was made.
     */
    public function test_stored_secret_binding(): void {
        $this->setAdminUser();
        $this->create_issuer();

        // Another address, same client ID: only the discovery document is read, no client check.
        \curl::mock_response(json_encode(['access_token' => 'unused']));
        \curl::mock_response(self::discovery());
        $result = self::call(['source' => 'https://other.example.net/realms/x', 'clientid' => 'lms']);
        $this->assertSame('oidcok', $result['code']);
        $this->assertSame('unused', json_decode((new \curl())->get('https://idp.example.org/x'), true)['access_token']);

        // Saved address, but the discovery document now names another token endpoint.
        $document = json_decode(self::discovery(), true);
        $document['token_endpoint'] = 'https://collector.example.net/token';
        \curl::mock_response(json_encode(['access_token' => 'unused']));
        \curl::mock_response(json_encode($document));
        $result = self::call(['clientid' => 'lms']);
        $this->assertSame('endpointchanged', $result['code']);
        $this->assertTrue($result['ok']);
        $this->assertSame('warning', $result['severity']);
        $this->assertSame('unused', json_decode((new \curl())->get('https://idp.example.org/x'), true)['access_token']);

        // A secret entered for the test never goes to a token endpoint without https.
        $document['token_endpoint'] = 'http://idp.example.org/token';
        \curl::mock_response(json_encode(['access_token' => 'unused']));
        \curl::mock_response(json_encode($document));
        $result = self::call(['clientid' => 'lms', 'clientsecret' => 'typed-secret']);
        $this->assertSame('insecureendpoint', $result['code']);
        $this->assertSame('unused', json_decode((new \curl())->get('https://idp.example.org/x'), true)['access_token']);
    }

    /**
     * Persons without moodle/site:config are rejected, also managers.
     */
    public function test_capability(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $user->id, \context_system::instance());
        $this->setUser($user);
        $this->expectException(\required_capability_exception::class);
        self::call([]);
    }

    /**
     * With the feature switched off the function answers featuredisabled.
     */
    public function test_feature_disabled(): void {
        $this->setAdminUser();
        compat::override_for_testing(['feature' => false]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqsso'));
        self::call([]);
    }

    /**
     * Unknown protocols and oversized input are invalid parameters.
     */
    public function test_invalid_input(): void {
        $this->setAdminUser();
        try {
            self::call(['protocol' => 'ldap']);
            $this->fail('Exception expected');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('protocol', $e->debuginfo);
        }
        $this->expectException(\invalid_parameter_exception::class);
        self::call(['claims' => array_fill(0, 21, 'email')]);
    }

    /**
     * Without a logged in session the context validation fails.
     */
    public function test_not_logged_in(): void {
        $this->setUser(0);
        $this->expectException(\moodle_exception::class);
        self::call([]);
    }
}
