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

/**
 * Answer of the metrics endpoint, independent of the global request so that it can be tested.
 *
 * Order of the checks: switch, internal listener if required, and token configured (otherwise 404, the endpoint does
 * not exist), network allow list
 * (403), token (401). Only after a successful authorisation does the answer depend on the method (405) or on a
 * running upgrade (503), so that callers without a token learn nothing about the state of the site. Only a fully
 * authorised request reaches the collectors. Error answers have an empty body.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class endpoint {
    /**
     * Handle a request.
     *
     * @param string $method HTTP method.
     * @param string|null $authorization Value of the Authorization header.
     * @param string $address Remote address.
     * @param bool $upgrading Whether an upgrade is running.
     * @param bool $vialistener Whether the request arrived through the internal listener of the web server.
     * @return array With keys status (int), headers (name to value) and body (string).
     */
    public static function handle(
        string $method,
        ?string $authorization,
        string $address,
        bool $upgrading = false,
        bool $vialistener = false
    ): array {
        $headers = [
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => 'text/plain; charset=utf-8',
        ];
        if (!access::is_enabled() || (access::listener_only() && !$vialistener)) {
            return ['status' => 404, 'headers' => $headers, 'body' => ''];
        }
        $state = access::token_state();
        if ($state['token'] === null) {
            return ['status' => 404, 'headers' => $headers, 'body' => ''];
        }
        if (!access::address_allowed($address)) {
            access::record_failure(access::FAILURE_ADDRESS);
            return ['status' => 403, 'headers' => $headers, 'body' => ''];
        }
        if (!access::token_matches_any(access::bearer_token($authorization), $state['tokens'])) {
            access::record_failure(access::FAILURE_TOKEN);
            return [
                'status' => 401,
                'headers' => $headers + ['WWW-Authenticate' => 'Bearer realm="ltqmetrics"'],
                'body' => '',
            ];
        }
        $method = strtoupper($method);
        if ($method !== 'GET' && $method !== 'HEAD') {
            return ['status' => 405, 'headers' => $headers + ['Allow' => 'GET, HEAD'], 'body' => ''];
        }
        if ($upgrading) {
            return ['status' => 503, 'headers' => $headers + ['Retry-After' => '60'], 'body' => ''];
        }
        $result = registry::render();
        $headers['Content-Type'] = format::CONTENT_TYPE;
        return ['status' => 200, 'headers' => $headers, 'body' => $method === 'HEAD' ? '' : $result['text']];
    }

    /**
     * Handle a request; an unexpected error becomes an answer with status 500 and an empty body.
     *
     * @param string $method HTTP method.
     * @param string|null $authorization Value of the Authorization header.
     * @param string $address Remote address.
     * @param bool $upgrading Whether an upgrade is running.
     * @param bool $vialistener Whether the request arrived through the internal listener of the web server.
     * @return array Answer as returned by {@see self::handle()}.
     */
    public static function handle_safely(
        string $method,
        ?string $authorization,
        string $address,
        bool $upgrading,
        bool $vialistener
    ): array {
        try {
            return self::handle($method, $authorization, $address, $upgrading, $vialistener);
        } catch (\Throwable $e) {
            // Details go to the server log only, never to the scraper.
            if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
                // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative
                error_log('tool_ltqmetrics: ' . get_class($e) . ': ' . $e->getMessage());
            }
            return self::error();
        }
    }

    /**
     * Answer for an unexpected error: no details, they would reach the scraper.
     *
     * @return array
     */
    public static function error(): array {
        return [
            'status' => 500,
            'headers' => ['Cache-Control' => 'no-store', 'Content-Type' => 'text/plain; charset=utf-8'],
            'body' => '',
        ];
    }

    /**
     * Send an answer to the client.
     *
     * @param array $response Answer with the keys status, headers and body.
     * @return void
     */
    public static function send(array $response): void {
        http_response_code($response['status']);
        foreach ($response['headers'] as $name => $value) {
            header($name . ': ' . $value);
        }
        header('Content-Length: ' . strlen($response['body']));
        echo $response['body'];
    }
}
