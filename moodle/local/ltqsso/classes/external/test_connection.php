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
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqsso\local\compat;
use local_ltqsso\local\connection_tester;
use local_ltqsso\local\oidc;
use local_ltqsso\local\providers;

/**
 * Web service local_ltqsso_test_connection (US-E16-001, US-E16-002; 07, section 6.2).
 *
 * The function tests the connection to an identity provider without saving anything. A client secret can be sent
 * with the request for a new provider. An empty secret means the stored one only when address and client ID are those
 * of the saved provider; the stored secret then goes only to the token endpoint saved by the core. The answer never
 * contains a secret, and the function writes nothing to logs or events.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class test_connection extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'protocol' => new external_value(PARAM_ALPHA, 'Protocol: oidc or saml'),
            'source' => new external_value(PARAM_RAW, 'Issuer or discovery address (oidc), metadata address or XML (saml)'),
            'clientid' => new external_value(
                PARAM_RAW_TRIMMED,
                'Client ID (oidc), empty to skip the check of the client',
                VALUE_DEFAULT,
                ''
            ),
            'clientsecret' => new external_value(
                PARAM_RAW,
                'Client secret (oidc), empty for the stored secret',
                VALUE_DEFAULT,
                ''
            ),
            'claims' => new external_multiple_structure(
                new external_value(PARAM_RAW_TRIMMED, 'Claim of the mapping'),
                'Claims of the mapping, to report which the provider names',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Test the connection.
     *
     * @param string $protocol Protocol.
     * @param string $source Address or metadata.
     * @param string $clientid Client ID.
     * @param string $clientsecret Client secret.
     * @param array $claims Claims of the mapping.
     * @return array
     */
    public static function execute(
        string $protocol,
        string $source,
        string $clientid = '',
        string $clientsecret = '',
        array $claims = []
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'protocol' => $protocol,
            'source' => $source,
            'clientid' => $clientid,
            'clientsecret' => $clientsecret,
            'claims' => $claims,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqsso');
        }
        if (!in_array($params['protocol'], [providers::OIDC, providers::SAML], true)) {
            throw new \invalid_parameter_exception('Unknown protocol.');
        }
        if (\core_text::strlen($params['source']) > connection_tester::MAX_SIZE || count($params['claims']) > 20) {
            throw new \invalid_parameter_exception('Input too large.');
        }
        $tester = new connection_tester();
        if ($params['protocol'] === providers::SAML) {
            return self::clean($tester->test_saml($params['source']));
        }
        $secret = $params['clientsecret'];
        $pinned = '';
        if ($secret === '') {
            // The stored secret only for the saved address and client, and only to the saved token endpoint.
            $stored = oidc::stored_secret_for($params['source'], $params['clientid']);
            $secret = $stored['secret'];
            $pinned = $stored['tokenendpoint'];
        }
        return self::clean($tester->test_oidc($params['source'], $params['clientid'], $secret, $params['claims'], $pinned));
    }

    /**
     * Keep only the keys of the return structure.
     *
     * @param array $result Result of the tester.
     * @return array
     */
    private static function clean(array $result): array {
        return [
            'ok' => (bool) $result['ok'],
            'severity' => $result['severity'],
            'code' => $result['code'],
            'title' => $result['title'],
            'message' => $result['message'],
            'details' => $result['details'],
            'hasdetails' => (bool) $result['hasdetails'],
            'warnings' => $result['warnings'],
            'haswarnings' => (bool) $result['haswarnings'],
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Whether the provider answered as expected'),
            'severity' => new external_value(PARAM_ALPHA, 'success, warning or danger'),
            'code' => new external_value(PARAM_ALPHANUMEXT, 'Result code'),
            'title' => new external_value(PARAM_TEXT, 'Title of the result'),
            'message' => new external_value(PARAM_TEXT, 'Explanation of the result'),
            'details' => new external_multiple_structure(new external_single_structure([
                'label' => new external_value(PARAM_TEXT, 'Label'),
                'value' => new external_value(PARAM_TEXT, 'Value'),
            ]), 'Details of the answer'),
            'hasdetails' => new external_value(PARAM_BOOL, 'Whether there are details'),
            'warnings' => new external_multiple_structure(new external_single_structure([
                'text' => new external_value(PARAM_TEXT, 'Warning'),
            ]), 'Warnings'),
            'haswarnings' => new external_value(PARAM_BOOL, 'Whether there are warnings'),
        ]);
    }
}
