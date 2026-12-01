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

namespace local_ltqplatform\tests;

/**
 * Transport for unit tests: records every request and returns queued answers.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class test_transport implements \local_ltqplatform\local\transport {
    /** @var array Recorded requests with method, url, headers and body. */
    public array $requests = [];

    /** @var array Queued answers; the last one is repeated. */
    private array $answers;

    /**
     * Create the transport.
     *
     * @param array ...$answers Answers with status and body (array, encoded as JSON, or string).
     */
    public function __construct(array ...$answers) {
        $this->answers = $answers ?: [['status' => 201, 'body' => ['reservationId' => 'res-1', 'status' => 'confirmed']]];
    }

    /**
     * Record the request and return the next answer.
     *
     * @param string $method HTTP method.
     * @param string $url URL.
     * @param string[] $headers Header lines.
     * @param string|null $body Body.
     * @return array
     */
    public function send(string $method, string $url, array $headers, ?string $body): array {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];
        $answer = count($this->answers) > 1 ? array_shift($this->answers) : $this->answers[0];
        $responsebody = $answer['body'] ?? '';
        return [
            'status' => (int) $answer['status'],
            'body' => is_array($responsebody) ? json_encode($responsebody) : (string) $responsebody,
        ];
    }

    /**
     * Answer of a confirmed reservation.
     *
     * @param string $id Reservation id.
     * @return array
     */
    public static function confirmed(string $id = 'res-1'): array {
        return ['status' => 201, 'body' => ['reservationId' => $id, 'status' => 'confirmed']];
    }

    /**
     * Answer of a refused reservation.
     *
     * @param int $max Largest reservable number.
     * @param string $earliest Earliest start in ISO 8601.
     * @param string $reason Reason.
     * @return array
     */
    public static function rejected(int $max = 300, string $earliest = '2030-03-03T08:00:00Z', string $reason = 'quota'): array {
        return ['status' => 409, 'body' => [
            'status' => 'rejected', 'maxParticipants' => $max, 'earliestStart' => $earliest, 'reason' => $reason,
        ]];
    }
}
