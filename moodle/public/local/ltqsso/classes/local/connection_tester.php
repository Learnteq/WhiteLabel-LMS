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
 * Connection test for identity providers (US-E16-001 AK1, US-E16-002 AK1).
 *
 * OpenID Connect: the test reads the discovery document of the issuer, checks the endpoints that auth_oauth2 of the
 * core needs and, with client ID and secret, asks the token endpoint whether it knows the client (grant
 * client_credentials). SAML 2.0: the test reads the metadata of the identity provider from an address or from pasted
 * XML and checks entity ID, single sign-on service and signing certificate.
 *
 * All requests use the curl class of the core with its security checks (blocked hosts and allowed ports of the site,
 * also for redirects) and short timeouts. The result contains no secret and no raw answer of the provider; error
 * codes of the provider are reduced to letters, digits and underscores.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class connection_tester {
    /** @var string Path of the discovery document below the issuer. */
    public const DISCOVERY_SUFFIX = '/.well-known/openid-configuration';

    /** @var int Seconds to wait for a connection. */
    public const CONNECT_TIMEOUT = 5;

    /** @var int Seconds to wait for a complete answer. */
    public const TIMEOUT = 15;

    /** @var int Largest accepted answer in bytes (metadata of a single provider, not of a whole federation). */
    public const MAX_SIZE = 5242880;

    /** @var \core\files\curl_security_helper_base|null Security helper, the one of the core if null. */
    private ?\core\files\curl_security_helper_base $securityhelper;

    /**
     * Create a tester.
     *
     * @param \core\files\curl_security_helper_base|null $securityhelper Security helper for tests, null for the core.
     */
    public function __construct(?\core\files\curl_security_helper_base $securityhelper = null) {
        $this->securityhelper = $securityhelper;
    }

    /**
     * Issuer address without the path of the discovery document and without a slash at the end.
     *
     * @param string $url Issuer or discovery address.
     * @return string
     */
    public static function normalise_issuer_url(string $url): string {
        $url = trim($url);
        if (\core_text::strlen($url) > strlen(self::DISCOVERY_SUFFIX) && str_ends_with($url, self::DISCOVERY_SUFFIX)) {
            $url = substr($url, 0, -strlen(self::DISCOVERY_SUFFIX));
        }
        return rtrim($url, '/');
    }

    /**
     * Whether a string is an absolute http or https address without user name or password in it.
     *
     * @param string $url Address.
     * @return bool
     */
    public static function is_valid_url(string $url): bool {
        if ($url === '' || clean_param($url, PARAM_URL) !== $url) {
            return false;
        }
        $parts = parse_url($url);
        if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true);
    }

    /**
     * Test an OpenID Connect provider.
     *
     * @param string $url Issuer or discovery address.
     * @param string $clientid Client ID, empty to skip the check of the client.
     * @param string $clientsecret Client secret, empty to skip the check of the client. Never part of the result.
     * @param array $claims Claims of the mapping, to report which of them the provider names.
     * @param string $pinnedtokenendpoint Token endpoint saved for the stored secret; the secret is then only sent to
     *     exactly this endpoint. Empty for a secret entered for this test.
     * @return array Result, see result().
     */
    public function test_oidc(
        string $url,
        string $clientid = '',
        string $clientsecret = '',
        array $claims = [],
        string $pinnedtokenendpoint = ''
    ): array {
        $issuer = self::normalise_issuer_url($url);
        if (!self::is_valid_url($issuer)) {
            return self::result('invalidurl');
        }
        $details = [];
        $warnings = [];
        if (strtolower((string) parse_url($issuer, PHP_URL_SCHEME)) !== 'https') {
            $warnings[] = get_string('test_warn_http', 'local_ltqsso');
        }
        $response = $this->fetch($issuer . self::DISCOVERY_SUFFIX);
        if ($response['error'] !== '') {
            return self::result($response['error']);
        }
        $info = json_decode($response['body'], true);
        if (!is_array($info)) {
            return self::result('invalidjson');
        }
        foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint'] as $key) {
            if (empty($info[$key]) || !is_string($info[$key]) || !self::is_valid_url($info[$key])) {
                return self::result('missingendpoint', ['endpoint' => $key]);
            }
        }
        $details[] = self::detail('test_detail_issuer', (string) ($info['issuer'] ?? ''));
        if (empty($info['issuer']) || rtrim((string) $info['issuer'], '/') !== $issuer) {
            $warnings[] = get_string('test_warn_issuer', 'local_ltqsso');
        }
        $details[] = self::detail('test_detail_endpoints', get_string('test_endpoints_ok', 'local_ltqsso'));
        $pkce = in_array('S256', (array) ($info['code_challenge_methods_supported'] ?? []), true);
        $details[] = self::detail('test_detail_pkce', get_string($pkce ? 'yes' : 'no'));
        $supported = array_values(array_filter((array) ($info['claims_supported'] ?? []), 'is_string'));
        $claims = array_values(array_unique(array_filter(array_map('trim', $claims))));
        if ($supported && $claims) {
            $found = array_values(array_intersect($claims, $supported));
            $details[] = self::detail('test_detail_claims', get_string('test_claims_count', 'local_ltqsso', (object) [
                'found' => count($found),
                'total' => count($claims),
                'names' => $found ? implode(', ', $found) : '-',
            ]));
            $missing = array_diff($claims, $supported);
            if ($missing) {
                $warnings[] = get_string('test_warn_claims', 'local_ltqsso', implode(', ', $missing));
            }
        }
        $code = 'oidcok';
        if ($clientid !== '' && $clientsecret !== '') {
            $tokenendpoint = (string) $info['token_endpoint'];
            if (strtolower((string) parse_url($tokenendpoint, PHP_URL_SCHEME)) !== 'https') {
                // The secret never travels without encryption.
                $code = 'insecureendpoint';
            } else if ($pinnedtokenendpoint !== '' && $tokenendpoint !== $pinnedtokenendpoint) {
                // The stored secret only goes to the endpoint the core saved for the provider.
                $code = 'endpointchanged';
            } else {
                $code = $this->check_client($tokenendpoint, $clientid, $clientsecret);
            }
            if ($code === 'invalidclient' || str_starts_with($code, 'blocked') || $code === 'unreachable') {
                return self::result($code, [], $details);
            }
        }
        return self::result($code, [], $details, $warnings);
    }

    /**
     * Ask the token endpoint whether it knows the client. The secret is only sent to an https token endpoint, without
     * following redirects.
     *
     * @param string $tokenendpoint Token endpoint from the discovery document.
     * @param string $clientid Client ID.
     * @param string $clientsecret Client secret.
     * @return string Result code: clientok, invalidclient, clientunverified, unreachable or blocked.
     */
    private function check_client(string $tokenendpoint, string $clientid, string $clientsecret): string {
        $response = $this->fetch($tokenendpoint, [
            'grant_type' => 'client_credentials',
            'client_id' => $clientid,
            'client_secret' => $clientsecret,
        ]);
        if ($response['error'] !== '') {
            return $response['error'];
        }
        $answer = json_decode($response['body'], true);
        if (is_array($answer) && !empty($answer['access_token'])) {
            return 'clientok';
        }
        $error = is_array($answer) ? clean_param((string) ($answer['error'] ?? ''), PARAM_ALPHANUMEXT) : '';
        if ($error === 'invalid_client') {
            return 'invalidclient';
        }
        return 'clientunverified';
    }

    /**
     * Test the metadata of a SAML 2.0 identity provider.
     *
     * @param string $source Address of the metadata or the metadata as XML.
     * @return array Result, see result().
     */
    public function test_saml(string $source): array {
        $source = trim($source);
        $details = [];
        $warnings = [];
        if ($source === '') {
            return self::result('invalidurl');
        }
        if (str_starts_with($source, '<')) {
            $xml = $source;
        } else {
            if (!self::is_valid_url($source)) {
                return self::result('invalidurl');
            }
            if (strtolower((string) parse_url($source, PHP_URL_SCHEME)) !== 'https') {
                $warnings[] = get_string('test_warn_http', 'local_ltqsso');
            }
            $response = $this->fetch($source);
            if ($response['error'] !== '') {
                return self::result($response['error']);
            }
            $xml = $response['body'];
        }
        $metadata = self::parse_saml_metadata($xml);
        if ($metadata === null) {
            return self::result('invalidxml');
        }
        if ($metadata['entityid'] === '' || !$metadata['sso']) {
            return self::result('noidp');
        }
        $details[] = self::detail('test_detail_entityid', $metadata['entityid']);
        $details[] = self::detail('test_detail_sso', get_string('test_endpoints_count', 'local_ltqsso', count($metadata['sso'])));
        $details[] = self::detail('test_detail_certificate', get_string($metadata['certificate'] ? 'yes' : 'no'));
        if (!$metadata['certificate']) {
            $warnings[] = get_string('test_warn_certificate', 'local_ltqsso');
        }
        if ($metadata['validuntil'] !== null && $metadata['validuntil'] < compat::now()) {
            $warnings[] = get_string('test_warn_expired', 'local_ltqsso');
        }
        return self::result('samlok', [], $details, $warnings);
    }

    /**
     * Read the parts of SAML metadata that the test reports. Documents with a document type declaration are rejected,
     * in any encoding, so that no entity of the document is used; external resources are never loaded.
     *
     * @param string $xml Metadata.
     * @return array|null Keys entityid, sso (list of locations), certificate (bool) and validuntil (int or null);
     *     null for invalid XML.
     */
    public static function parse_saml_metadata(string $xml): ?array {
        if (
            $xml === '' || strlen($xml) > self::MAX_SIZE || stripos($xml, '<!DOCTYPE') !== false
                || stripos($xml, '<!ENTITY') !== false
        ) {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        $loaded = $document->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        // The byte search above misses declarations in other encodings such as UTF-16; the parsed document has them.
        if (!$loaded || !$document->documentElement || $document->doctype !== null) {
            return null;
        }
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('md', 'urn:oasis:names:tc:SAML:2.0:metadata');
        $xpath->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');
        $entity = $xpath->query('//md:EntityDescriptor[md:IDPSSODescriptor]')->item(0);
        if (!$entity instanceof \DOMElement) {
            return ['entityid' => '', 'sso' => [], 'certificate' => false, 'validuntil' => null];
        }
        $sso = [];
        foreach ($xpath->query('md:IDPSSODescriptor/md:SingleSignOnService', $entity) as $service) {
            if ($service instanceof \DOMElement && $service->getAttribute('Location') !== '') {
                $sso[] = $service->getAttribute('Location');
            }
        }
        $certificates = $xpath->query(
            'md:IDPSSODescriptor/md:KeyDescriptor[not(@use) or @use="signing"]//ds:X509Certificate',
            $entity
        );
        $validuntil = null;
        $root = $document->documentElement;
        $value = $entity->getAttribute('validUntil') ?: ($root instanceof \DOMElement ? $root->getAttribute('validUntil') : '');
        if ($value !== '' && ($time = strtotime($value)) !== false) {
            $validuntil = $time;
        }
        return [
            'entityid' => clean_param($entity->getAttribute('entityID'), PARAM_RAW_TRIMMED),
            'sso' => $sso,
            'certificate' => $certificates !== false && $certificates->length > 0,
            'validuntil' => $validuntil,
        ];
    }

    /**
     * Load an address with the curl class of the core: security checks of the site, timeouts, size limit.
     *
     * @param string $url Address.
     * @param array|null $post Form fields for a POST request, null for GET. POST requests follow no redirect, so that
     *     the fields (the client secret) reach only the address given.
     * @return array Keys body and error (empty or a result code).
     */
    private function fetch(string $url, ?array $post = null): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $helper = $this->securityhelper ?? new \core\files\curl_security_helper();
        if ($helper->url_is_blocked($url)) {
            return ['body' => '', 'error' => 'blocked'];
        }
        $curl = new \curl(['securityhelper' => $helper]);
        $options = [
            'CURLOPT_CONNECTTIMEOUT' => self::CONNECT_TIMEOUT,
            'CURLOPT_TIMEOUT' => self::TIMEOUT,
            'CURLOPT_MAXFILESIZE' => self::MAX_SIZE,
            'CURLOPT_MAXREDIRS' => 3,
        ];
        $curl->setHeader(['Accept: application/json, application/samlmetadata+xml, application/xml']);
        if ($post === null) {
            $body = $curl->get($url, [], $options);
        } else {
            // Token endpoints expect a URL encoded form (RFC 6749, section 4.4.2), not multipart data.
            $curl->setHeader(['Content-Type: application/x-www-form-urlencoded']);
            $options['CURLOPT_FOLLOWLOCATION'] = 0;
            $options['CURLOPT_MAXREDIRS'] = 0;
            $body = $curl->post($url, http_build_query($post, '', '&'), $options);
        }
        $info = $curl->get_info();
        $status = (int) ($info['http_code'] ?? 0);
        if ($curl->get_errno() || !empty($curl->error)) {
            $blocked = get_string('curlsecurityurlblocked', 'admin');
            return ['body' => '', 'error' => ((string) $curl->error === $blocked) ? 'blocked' : 'unreachable'];
        }
        if ($post === null && ($status < 200 || $status >= 300)) {
            return ['body' => '', 'error' => 'httperror'];
        }
        if (!is_string($body) || strlen($body) > self::MAX_SIZE) {
            return ['body' => '', 'error' => 'unreachable'];
        }
        return ['body' => $body, 'error' => ''];
    }

    /**
     * One line of the details.
     *
     * @param string $label String key of the label.
     * @param string $value Value.
     * @return array
     */
    private static function detail(string $label, string $value): array {
        return ['label' => get_string($label, 'local_ltqsso'), 'value' => $value];
    }

    /**
     * Build a result for the page, the web service and the template local_ltqsso/test_result.
     *
     * @param string $code Result code.
     * @param array $params Placeholders of the message.
     * @param array $details Lines with label and value.
     * @param array $warnings Texts of warnings.
     * @return array Keys ok, severity, code, title, message, details, hasdetails, warnings, haswarnings.
     */
    public static function result(string $code, array $params = [], array $details = [], array $warnings = []): array {
        $partial = ['clientunverified', 'insecureendpoint', 'endpointchanged'];
        $ok = in_array($code, array_merge(['oidcok', 'clientok', 'samlok'], $partial), true);
        $severity = $ok ? ($warnings || in_array($code, $partial, true) ? 'warning' : 'success') : 'danger';
        return [
            'ok' => $ok,
            'severity' => $severity,
            'code' => $code,
            'title' => get_string($ok ? 'test_title_ok' : 'test_title_failed', 'local_ltqsso'),
            'message' => get_string('test_' . $code, 'local_ltqsso', (object) $params),
            'details' => array_values($details),
            'hasdetails' => !empty($details),
            'warnings' => array_values(array_map(fn($text) => ['text' => $text], $warnings)),
            'haswarnings' => !empty($warnings),
        ];
    }
}
