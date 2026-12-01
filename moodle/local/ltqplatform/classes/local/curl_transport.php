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

namespace local_ltqplatform\local;

/**
 * Transport through the curl class of the core, with a time limit of five seconds (07, section 8.5).
 *
 * The address of the planner comes only from the forced settings of the operator in config.php and only as HTTPS
 * (see {@see platform::capacity_url()}); nobody inside the instance can change it. It usually is a cluster-internal
 * host, so the host check of the core for addresses entered by users is skipped for this one address. Redirects are
 * not followed, so that the token never reaches another host.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curl_transport implements transport {
    /**
     * Send a request.
     *
     * @param string $method HTTP method, POST or DELETE.
     * @param string $url Absolute URL.
     * @param string[] $headers Header lines.
     * @param string|null $body JSON body or null.
     * @return array With keys status and body.
     */
    public function send(string $method, string $url, array $headers, ?string $body): array {
        compat::require_filelib();
        // Only the forced HTTPS address of the planner reaches this point.
        $curl = new \curl(['ignoresecurity' => platform::is_forced('capacityapiurl')]);
        $curl->setHeader($headers);
        $options = [
            'CURLOPT_TIMEOUT' => capacity_client::TIMEOUT,
            'CURLOPT_CONNECTTIMEOUT' => capacity_client::TIMEOUT,
            'CURLOPT_FOLLOWLOCATION' => false,
        ];
        try {
            $response = $method === 'DELETE' ? $curl->delete($url, [], $options) : $curl->post($url, (string) $body, $options);
        } catch (\Throwable $e) {
            return ['status' => 0, 'body' => ''];
        }
        if ($curl->get_errno()) {
            return ['status' => 0, 'body' => ''];
        }
        $info = $curl->get_info();
        return ['status' => (int) ($info['http_code'] ?? 0), 'body' => is_string($response) ? $response : ''];
    }
}
