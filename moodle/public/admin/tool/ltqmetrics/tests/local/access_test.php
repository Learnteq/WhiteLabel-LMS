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

namespace tool_ltqmetrics\local;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/metrics_setup.php');

/**
 * Tests of the access rules and the answers of the endpoint.
 *
 * @package    tool_ltqmetrics
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\endpoint::class)]
final class access_test extends \advanced_testcase {
    use \tool_ltqmetrics\metrics_setup;

    /** @var string Token used in the tests. */
    private const TOKEN = 'k9VZp2QwX7mR4tLs8NbE1cYh';

    /**
     * Reset caches and overrides.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->reset_metrics();
    }

    /**
     * Reset overrides.
     */
    protected function tearDown(): void {
        $this->reset_metrics();
        parent::tearDown();
    }

    /**
     * Write a token file.
     *
     * @param string $content Content.
     * @return string Path.
     */
    private function token_file(string $content): string {
        $path = make_request_directory() . '/token';
        file_put_contents($path, $content);
        return $path;
    }

    /**
     * Switch the endpoint on with a token file.
     *
     * @return void
     */
    private function enable_with_file(): void {
        set_config('enabled', 1, 'tool_ltqmetrics');
        set_config('tokenfile', $this->token_file(self::TOKEN . "\n"), 'tool_ltqmetrics');
    }

    /**
     * Sources of the token: none, file, encrypted setting; the file wins and an unreadable file is not replaced.
     */
    public function test_token_state(): void {
        $state = access::token_state();
        $this->assertSame(access::SOURCE_NONE, $state['source']);
        $this->assertNull($state['token']);
        $this->assertSame('token_none', $state['problem']);

        set_config('token', \core\encryption::encrypt('Setting-Token-1234567890'), 'tool_ltqmetrics');
        $state = access::token_state();
        $this->assertSame(access::SOURCE_SETTING, $state['source']);
        $this->assertSame('Setting-Token-1234567890', $state['token']);

        set_config('tokenfile', $this->token_file("  " . self::TOKEN . "\n"), 'tool_ltqmetrics');
        $state = access::token_state();
        $this->assertSame(access::SOURCE_FILE, $state['source']);
        $this->assertSame(self::TOKEN, $state['token']);

        set_config('tokenfile', '/nonexistent/ltqmetrics/token', 'tool_ltqmetrics');
        $state = access::token_state();
        $this->assertSame(access::SOURCE_FILE, $state['source']);
        $this->assertNull($state['token']);
        $this->assertSame('token_fileunreadable', $state['problem']);

        set_config('tokenfile', make_request_directory(), 'tool_ltqmetrics');
        $this->assertSame('token_fileunreadable', access::token_state()['problem']);

        set_config('tokenfile', $this->token_file(str_repeat('a', access::MAX_TOKEN_FILE_SIZE + 1)), 'tool_ltqmetrics');
        $this->assertSame('token_fileunreadable', access::token_state()['problem']);

        set_config('tokenfile', $this->token_file('short'), 'tool_ltqmetrics');
        $this->assertSame('token_tooshort', access::token_state()['problem']);

        set_config('tokenfile', $this->token_file('with space inside the token'), 'tool_ltqmetrics');
        $this->assertSame('token_tooshort', access::token_state()['problem']);

        set_config('tokenfile', '', 'tool_ltqmetrics');
        set_config('token', 'not-encrypted-value', 'tool_ltqmetrics');
        $state = access::token_state();
        $this->assertNull($state['token']);
        $this->assertContains($state['problem'], ['token_undecryptable', 'token_tooshort']);
    }

    /**
     * Bearer header parsing and constant time comparison.
     */
    public function test_token_comparison(): void {
        $this->assertSame('abc', access::bearer_token('Bearer abc'));
        $this->assertSame('abc', access::bearer_token('bearer   abc '));
        $this->assertNull(access::bearer_token('Basic abc'));
        $this->assertNull(access::bearer_token('Bearer'));
        $this->assertNull(access::bearer_token('Bearer a b'));
        $this->assertNull(access::bearer_token(null));
        $this->assertTrue(access::token_matches(self::TOKEN, self::TOKEN));
        $this->assertFalse(access::token_matches(self::TOKEN . 'x', self::TOKEN));
        $this->assertFalse(access::token_matches(strtolower(self::TOKEN), self::TOKEN));
        $this->assertFalse(access::token_matches(null, self::TOKEN));
        $this->assertFalse(access::token_matches('', ''));
        $this->assertSame('Bearer x', access::authorization_header(['HTTP_AUTHORIZATION' => 'Bearer x']));
        $this->assertSame('Bearer y', access::authorization_header(['REDIRECT_HTTP_AUTHORIZATION' => 'Bearer y']));
        $this->assertNull(access::authorization_header([]));
        // Apache with mod_php passes the header only to getallheaders() (QA-M0.1.0-008).
        $this->assertSame('Bearer z', access::authorization_header([], ['Host' => 'a', 'authorization' => 'Bearer z']));
        $this->assertSame('Bearer z', access::authorization_header([], ['AUTHORIZATION' => 'Bearer z']));
        $this->assertSame(
            'Bearer x',
            access::authorization_header(['HTTP_AUTHORIZATION' => 'Bearer x'], ['Authorization' => 'Bearer z'])
        );
        $this->assertNull(access::authorization_header([], ['X-Authorization' => 'Bearer z', 'Authorization' => '']));
        $this->assertTrue(access::token_matches_any(self::TOKEN, ['other-token-0123456789', self::TOKEN]));
        $this->assertFalse(access::token_matches_any(self::TOKEN, []));
        $this->assertFalse(access::token_matches_any(null, [self::TOKEN]));
    }

    /**
     * The token file may hold the current and the next token, so that a rotation works without failed requests
     * (QA-M0.1.0-010).
     */
    public function test_token_rotation(): void {
        $next = 'Next-Token-abcdefghijklmn';
        set_config('enabled', 1, 'tool_ltqmetrics');
        set_config('tokenfile', $this->token_file(self::TOKEN . "\n\n" . $next . "\r\n"), 'tool_ltqmetrics');
        $state = access::token_state();
        $this->assertSame([self::TOKEN, $next], $state['tokens']);
        $this->assertSame(self::TOKEN, $state['token']);
        $this->assertSame(200, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1')['status']);
        $this->assertSame(200, endpoint::handle('GET', 'Bearer ' . $next, '10.0.0.1')['status']);
        $this->assertSame(401, endpoint::handle('GET', 'Bearer ' . strrev($next), '10.0.0.1')['status']);

        set_config('tokenfile', $this->token_file(self::TOKEN . "\n" . $next . "\nThird-Token-abcdefghijk"), 'tool_ltqmetrics');
        $this->assertSame('token_toomany', access::token_state()['problem']);
        $this->assertSame(404, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1')['status']);

        // One invalid line makes the file unusable instead of silently accepting the other one.
        set_config('tokenfile', $this->token_file(self::TOKEN . "\nshort"), 'tool_ltqmetrics');
        $this->assertSame('token_tooshort', access::token_state()['problem']);
        $this->assertSame([], access::token_state()['tokens']);
    }

    /**
     * A token file without read permission switches the endpoint off (QA-M0.1.0-013).
     */
    public function test_unreadable_token_file(): void {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('The superuser can read every file.');
        }
        $path = $this->token_file(self::TOKEN);
        chmod($path, 0000);
        try {
            set_config('enabled', 1, 'tool_ltqmetrics');
            set_config('tokenfile', $path, 'tool_ltqmetrics');
            $this->assertSame('token_fileunreadable', access::token_state()['problem']);
            $this->assertSame(404, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1')['status']);
        } finally {
            chmod($path, 0600);
        }
    }

    /**
     * Network allow list with addresses, CIDR networks, IPv6 and an empty list.
     */
    public function test_address_allow_list(): void {
        $this->assertTrue(access::address_allowed('198.51.100.7'));
        set_config('allowedips', "10.42.0.0/16\n192.0.2.5\nfd00::/8", 'tool_ltqmetrics');
        $this->assertTrue(access::address_allowed('10.42.3.4'));
        $this->assertTrue(access::address_allowed('192.0.2.5'));
        $this->assertTrue(access::address_allowed('fd00::1'));
        $this->assertFalse(access::address_allowed('10.43.0.1'));
        $this->assertFalse(access::address_allowed('192.0.2.6'));
        $this->assertFalse(access::address_allowed('2001:db8::1'));
        $this->assertFalse(access::address_allowed(''));
    }

    /**
     * The endpoint is off by default and without a usable token, and then answers 404 with an empty body.
     */
    public function test_endpoint_off(): void {
        $response = endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1');
        $this->assertSame(404, $response['status']);
        $this->assertSame('', $response['body']);

        set_config('enabled', 1, 'tool_ltqmetrics');
        $this->assertSame(404, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1')['status']);

        set_config('tokenfile', '/nonexistent/ltqmetrics/token', 'tool_ltqmetrics');
        set_config('token', \core\encryption::encrypt(self::TOKEN), 'tool_ltqmetrics');
        $response = endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1');
        $this->assertSame(404, $response['status']);
        $this->assertSame('', $response['body']);

        $this->enable_with_file();
        set_config('enabled', 0, 'tool_ltqmetrics');
        $this->assertSame(404, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1')['status']);
    }

    /**
     * Missing, wrong and right token; network allow list; method; headers of the answer.
     */
    public function test_endpoint_answers(): void {
        $this->enable_with_file();

        $missing = endpoint::handle('GET', null, '10.0.0.1');
        $this->assertSame(401, $missing['status']);
        $this->assertSame('', $missing['body']);
        $this->assertSame('Bearer realm="ltqmetrics"', $missing['headers']['WWW-Authenticate']);

        $wrong = endpoint::handle('GET', 'Bearer wrong-token-0123456789', '10.0.0.1');
        $this->assertSame(401, $wrong['status']);
        $this->assertSame('', $wrong['body']);

        $basic = endpoint::handle('GET', 'Basic ' . base64_encode('a:' . self::TOKEN), '10.0.0.1');
        $this->assertSame(401, $basic['status']);

        $right = endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1');
        $this->assertSame(200, $right['status']);
        $this->assertSame(format::CONTENT_TYPE, $right['headers']['Content-Type']);
        $this->assertSame('no-store', $right['headers']['Cache-Control']);
        $this->assertSame('nosniff', $right['headers']['X-Content-Type-Options']);
        $this->assertStringContainsString('# TYPE ltq_build_info gauge', $right['body']);
        $this->assertSame([], format::validate($right['body']));
        $this->assertStringNotContainsString('<html', $right['body']);

        $head = endpoint::handle('HEAD', 'Bearer ' . self::TOKEN, '10.0.0.1');
        $this->assertSame(200, $head['status']);
        $this->assertSame('', $head['body']);

        $post = endpoint::handle('POST', 'Bearer ' . self::TOKEN, '10.0.0.1');
        $this->assertSame(405, $post['status']);
        $this->assertSame('GET, HEAD', $post['headers']['Allow']);

        $upgrade = endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1', true);
        $this->assertSame(503, $upgrade['status']);
        $this->assertSame('60', $upgrade['headers']['Retry-After']);
        $this->assertSame('', $upgrade['body']);

        set_config('allowedips', '10.42.0.0/16', 'tool_ltqmetrics');
        $outside = endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1');
        $this->assertSame(403, $outside['status']);
        $this->assertSame('', $outside['body']);
        $this->assertSame(200, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.42.0.9')['status']);
        // The allow list is checked before the token, so that it does not reveal whether a token is right.
        $this->assertSame(403, endpoint::handle('GET', 'Bearer wrong-token-0123456789', '10.0.0.1')['status']);

        $error = endpoint::error();
        $this->assertSame(500, $error['status']);
        $this->assertSame('', $error['body']);
    }

    /**
     * Callers without a token learn nothing about the state of the site: switch and token first (404), then the allow
     * list (403) and the token (401), only then the method (405) and a running upgrade (503) (QA-M0.1.0-009).
     */
    public function test_order_of_the_checks(): void {
        $this->assertSame(404, endpoint::handle('POST', null, '10.0.0.1', true)['status']);
        $this->enable_with_file();
        set_config('enabled', 0, 'tool_ltqmetrics');
        $this->assertSame(404, endpoint::handle('TRACE', null, '10.0.0.1', true)['status']);
        set_config('enabled', 1, 'tool_ltqmetrics');
        set_config('allowedips', '10.42.0.0/16', 'tool_ltqmetrics');
        $this->assertSame(403, endpoint::handle('POST', null, '10.0.0.1', true)['status']);
        $this->assertSame(403, endpoint::handle('POST', 'Bearer ' . self::TOKEN, '10.0.0.1', true)['status']);
        $this->assertSame(401, endpoint::handle('POST', null, '10.42.0.1', true)['status']);
        $this->assertSame(401, endpoint::handle('OPTIONS', 'Bearer wrong-token-0123456789', '10.42.0.1')['status']);
        $this->assertSame(401, endpoint::handle('GET', null, '10.42.0.1', true)['status']);
        $this->assertSame(405, endpoint::handle('POST', 'Bearer ' . self::TOKEN, '10.42.0.1', true)['status']);
        $this->assertSame(503, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.42.0.1', true)['status']);
        $this->assertSame(200, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.42.0.1')['status']);

        // Refused requests were counted per reason.
        $this->assertSame([access::FAILURE_ADDRESS => 2, access::FAILURE_TOKEN => 3], access::failure_counts());
    }

    /**
     * With listeneronly, only requests through the internal listener are answered; the public web server gets 404
     * (QA-M0.1.0-002).
     */
    public function test_listener_only(): void {
        $this->enable_with_file();
        $this->assertSame(200, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1')['status']);
        set_config('listeneronly', 1, 'tool_ltqmetrics');
        $public = endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1', false, false);
        $this->assertSame(404, $public['status']);
        $this->assertSame('', $public['body']);
        $this->assertSame(200, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1', false, true)['status']);
        // Nothing about the token is revealed on the public way.
        $this->assertSame(404, endpoint::handle('GET', null, '10.0.0.1', false, false)['status']);

        $this->assertTrue(access::via_listener([access::LISTENER_VARIABLE => '1']));
        $this->assertFalse(access::via_listener([]));
        $this->assertFalse(access::via_listener([access::LISTENER_VARIABLE => 'yes']));
        // A client can only set request headers, which reach PHP with the prefix HTTP_.
        $this->assertFalse(access::via_listener(['HTTP_' . access::LISTENER_VARIABLE => '1']));
    }

    /**
     * An unexpected error becomes status 500 with an empty body (QA-M0.1.0-013).
     */
    public function test_unexpected_error(): void {
        $this->enable_with_file();
        // Something that is not a collector makes the registry fail outside of the error boundary of a collector.
        registry::set_collectors_for_testing(['not a collector']);
        $response = endpoint::handle_safely('GET', 'Bearer ' . self::TOKEN, '10.0.0.1', false, false);
        $this->assertSame(500, $response['status']);
        $this->assertSame('', $response['body']);
        $this->assertSame('no-store', $response['headers']['Cache-Control']);
        registry::set_collectors_for_testing(null);
        $this->assertSame(200, endpoint::handle_safely('GET', 'Bearer ' . self::TOKEN, '10.0.0.1', false, false)['status']);
    }

    /**
     * The encrypted setting works as token source when no file is configured.
     */
    public function test_endpoint_with_encrypted_setting(): void {
        set_config('enabled', 1, 'tool_ltqmetrics');
        set_config('token', \core\encryption::encrypt(self::TOKEN), 'tool_ltqmetrics');
        $this->assertSame(200, endpoint::handle('GET', 'Bearer ' . self::TOKEN, '10.0.0.1')['status']);
        $this->assertSame(401, endpoint::handle('GET', 'Bearer ' . strrev(self::TOKEN), '10.0.0.1')['status']);
    }
}
