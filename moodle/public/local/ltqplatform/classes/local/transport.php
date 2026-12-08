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
 * Sends one HTTP request to the capacity planner. Implementations: {@see curl_transport} in production,
 * {@see simulated_transport} on the Behat test site, closures in unit tests.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface transport {
    /**
     * Send a request.
     *
     * @param string $method HTTP method, POST or DELETE.
     * @param string $url Absolute URL.
     * @param string[] $headers Header lines.
     * @param string|null $body JSON body or null.
     * @return array With keys status (HTTP status, 0 if no answer arrived) and body (string).
     */
    public function send(string $method, string $url, array $headers, ?string $body): array;
}
