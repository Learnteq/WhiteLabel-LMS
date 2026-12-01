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
 * Simulated capacity planner for the Behat test site, which has no platform.
 *
 * The answer is chosen by the setting behatplanneranswer: "confirm", "reject" or "unreachable". It is only used
 * when the constant BEHAT_SITE_RUNNING is defined, never in production.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class simulated_transport implements transport {
    /** @var int Largest number of participants the simulated planner reserves. */
    public const MAX_PARTICIPANTS = 300;

    /**
     * Answer like the capacity planner would.
     *
     * @param string $method HTTP method, POST or DELETE.
     * @param string $url Absolute URL.
     * @param string[] $headers Header lines.
     * @param string|null $body JSON body or null.
     * @return array With keys status and body.
     */
    public function send(string $method, string $url, array $headers, ?string $body): array {
        $answer = platform::get('behatplanneranswer');
        if ($answer === 'unreachable') {
            return ['status' => 0, 'body' => ''];
        }
        if ($method === 'DELETE') {
            return ['status' => 204, 'body' => ''];
        }
        $request = json_decode((string) $body, true);
        if ($answer === 'reject') {
            $start = strtotime((string) ($request['start'] ?? '')) ?: compat::now();
            return ['status' => 409, 'body' => json_encode([
                'status' => 'rejected',
                'maxParticipants' => self::MAX_PARTICIPANTS,
                'earliestStart' => gmdate('Y-m-d\TH:i:s\Z', max($start, compat::now() + 2 * DAYSECS)),
                'reason' => 'quota',
            ])];
        }
        return ['status' => 201, 'body' => json_encode([
            'reservationId' => 'sim-' . substr(sha1((string) ($request['reference'] ?? '')), 0, 12),
            'status' => 'confirmed',
        ])];
    }
}
