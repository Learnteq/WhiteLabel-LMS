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
 * Client of the capacity API ltq-capacity v1 (07, section 8.5; ADR-0020 no. 6).
 *
 * This is the only connection that the instance opens to the control plane. A request carries the instance id in
 * the path and only reference, start, duration and number of participants in the body; course, quiz and persons
 * never leave the instance. It authenticates with the instance token from the token file. A missing answer within
 * five seconds, an unknown answer or a token problem leads to the status "unconfirmed", never to a partial
 * reservation.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class capacity_client {
    /** @var int Time limit of a request in seconds. */
    public const TIMEOUT = 5;

    /** @var string[] Reasons of a refusal known from the contract. */
    public const REASONS = ['leadtime', 'quota', 'capacity'];

    /** @var transport|null Transport for unit tests. */
    private static ?transport $testtransport = null;

    /**
     * Replace the transport in unit tests.
     *
     * @param transport|null $transport Transport, null to reset.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function set_transport_for_testing(?transport $transport): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('capacity_client::set_transport_for_testing() is only available in unit tests.');
        }
        self::$testtransport = $transport;
    }

    /**
     * Transport in use.
     *
     * @return transport
     */
    private static function transport(): transport {
        if (self::$testtransport !== null) {
            return self::$testtransport;
        }
        if (compat::is_behat_site()) {
            return new simulated_transport();
        }
        return new curl_transport();
    }

    /**
     * Body of a reservation request; only these four values leave the instance.
     *
     * @param \stdClass $record Record of local_ltqplatform_examres.
     * @return array
     */
    public static function payload(\stdClass $record): array {
        return [
            'reference' => (string) $record->uuid,
            'start' => gmdate('Y-m-d\TH:i:s\Z', (int) $record->timestart),
            'durationMinutes' => (int) $record->duration,
            'participants' => (int) $record->participants,
        ];
    }

    /**
     * Ask the planner to reserve capacity.
     *
     * @param \stdClass $record Record of local_ltqplatform_examres.
     * @return array With keys status (confirmed, rejected or unconfirmed), remoteid, maxallowed, earliest (time
     *     stamps or null) and reason (code or empty).
     */
    public static function reserve(\stdClass $record): array {
        $result = ['status' => reservations::STATUS_UNCONFIRMED, 'remoteid' => null, 'maxallowed' => null,
            'earliest' => null, 'reason' => 'unreachable'];
        $url = self::reservations_url();
        $token = platform::read_token();
        if ($url === null) {
            $result['reason'] = 'unreachable';
            return $result;
        }
        if ($token === null) {
            $result['reason'] = 'token';
            return $result;
        }
        $answer = self::transport()->send('POST', $url, self::headers($token), json_encode(self::payload($record)));
        $data = json_decode($answer['body'], true);
        $data = is_array($data) ? $data : [];
        switch ((int) $answer['status']) {
            case 200:
            case 201:
                $remoteid = $data['reservationId'] ?? null;
                if (($data['status'] ?? '') !== 'confirmed' || !is_string($remoteid) || !self::valid_remoteid($remoteid)) {
                    $result['reason'] = 'invalid';
                    return $result;
                }
                return ['status' => reservations::STATUS_CONFIRMED, 'remoteid' => $remoteid, 'maxallowed' => null,
                    'earliest' => null, 'reason' => ''];
            case 409:
                $max = $data['maxParticipants'] ?? null;
                $earliest = is_string($data['earliestStart'] ?? null) ? strtotime($data['earliestStart']) : false;
                $reason = (string) ($data['reason'] ?? '');
                return [
                    'status' => reservations::STATUS_REJECTED,
                    'remoteid' => null,
                    'maxallowed' => is_int($max) && $max >= 0 ? $max : null,
                    'earliest' => $earliest === false ? null : (int) $earliest,
                    'reason' => in_array($reason, self::REASONS, true) ? $reason : 'capacity',
                ];
            case 401:
            case 403:
                $result['reason'] = 'token';
                return $result;
            case 0:
                return $result;
            default:
                $result['reason'] = 'invalid';
                return $result;
        }
    }

    /**
     * Cancel a reservation at the planner.
     *
     * @param string $remoteid Reservation id of the planner.
     * @return bool Whether the planner confirmed the cancellation or no longer knows the reservation.
     */
    public static function cancel(string $remoteid): bool {
        $url = self::reservations_url();
        $token = platform::read_token();
        if ($url === null || $token === null || !self::valid_remoteid($remoteid)) {
            return false;
        }
        $answer = self::transport()->send('DELETE', $url . '/' . rawurlencode($remoteid), self::headers($token), null);
        return in_array((int) $answer['status'], [200, 202, 204, 404, 410], true);
    }

    /**
     * Cancel a reservation at the planner by the reference of the request, for a request that ended without a clear
     * answer (07, section 8.5, change 2026-12-01: DELETE on the path of the reservations with the parameter
     * reference).
     *
     * @param string $reference Reference (uuid) of the request.
     * @return bool Whether the planner confirmed the cancellation or knows no reservation with the reference.
     */
    public static function cancel_reference(string $reference): bool {
        $url = self::reservations_url();
        $token = platform::read_token();
        $valid = (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $reference);
        if ($url === null || $token === null || !$valid) {
            return false;
        }
        $url .= '?reference=' . rawurlencode($reference);
        $answer = self::transport()->send('DELETE', $url, self::headers($token), null);
        return in_array((int) $answer['status'], [200, 202, 204, 404, 410], true);
    }

    /**
     * Address of the reservations of this instance, null without configuration.
     *
     * @return string|null
     */
    private static function reservations_url(): ?string {
        $base = platform::capacity_url();
        $instance = platform::instance_id();
        if ($base === '' || $instance === '') {
            return null;
        }
        return $base . '/v1/instances/' . $instance . '/exam-reservations';
    }

    /**
     * Header lines of a request.
     *
     * @param string $token Instance token.
     * @return string[]
     */
    private static function headers(string $token): array {
        return ['Authorization: Bearer ' . $token, 'Content-Type: application/json', 'Accept: application/json'];
    }

    /**
     * Whether a reservation id of the planner can be stored and used in a path.
     *
     * @param string $remoteid Reservation id.
     * @return bool
     */
    private static function valid_remoteid(string $remoteid): bool {
        return (bool) preg_match('/^[A-Za-z0-9._:-]{1,255}$/D', $remoteid);
    }
}
