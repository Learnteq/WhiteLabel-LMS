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

namespace local_ltqcalendar\local;

/**
 * Subscription keys of the calendar (US-E09-003, F-D16).
 *
 * The export key of the core is derived from the password hash and changes only with the password. This class keeps
 * an own random key per person that the person can replace at any time. The table stores only the SHA-256 of the key;
 * the key itself is shown once and is then only part of the subscription address.
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class token {
    /** @var string Table with the hashes of the keys. */
    public const TABLE = 'local_ltqcalendar_token';

    /** @var string Form of a key: 32 random bytes as 64 hexadecimal characters. */
    private const PATTERN = '/^[0-9a-f]{64}$/';

    /** @var int The time of the last retrieval is stored at most once in this number of seconds. */
    public const USED_INTERVAL = HOURSECS;

    /**
     * Create a new key for a person. An earlier key of the person stops working at once (AK3).
     *
     * @param int $userid Person.
     * @return string The new key. It cannot be read again later.
     */
    public static function reset(int $userid): string {
        global $DB;
        $key = bin2hex(random_bytes(32));
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records(self::TABLE, ['userid' => $userid]);
        $id = $DB->insert_record(self::TABLE, (object) [
            'userid' => $userid,
            'tokenhash' => self::hash($key),
            'timecreated' => compat::now(),
            'timelastused' => 0,
        ]);
        $transaction->allow_commit();

        \local_ltqcalendar\event\token_reset::create([
            'context' => \context_user::instance($userid),
            'objectid' => $id,
            'relateduserid' => $userid,
        ])->trigger();
        return $key;
    }

    /**
     * Hash of a key as the table stores it.
     *
     * @param string $key Key.
     * @return string
     */
    public static function hash(string $key): string {
        return hash('sha256', $key);
    }

    /**
     * Record of the subscription that belongs to a key.
     *
     * @param string $key Key from a subscription address.
     * @return \stdClass|null Record, null for a malformed, replaced or unknown key.
     */
    public static function find(string $key): ?\stdClass {
        global $DB;
        if (!preg_match(self::PATTERN, $key)) {
            return null;
        }
        return $DB->get_record(self::TABLE, ['tokenhash' => self::hash($key)]) ?: null;
    }

    /**
     * Record of the subscription of a person.
     *
     * @param int $userid Person.
     * @return \stdClass|null
     */
    public static function get(int $userid): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['userid' => $userid]) ?: null;
    }

    /**
     * Store the time of a retrieval. To keep the load and the stored detail low, the time is written at most once
     * per hour.
     *
     * @param \stdClass $record Record of the subscription.
     * @return void
     */
    public static function mark_used(\stdClass $record): void {
        global $DB;
        $now = compat::now();
        if ($now - (int) $record->timelastused < self::USED_INTERVAL) {
            return;
        }
        $DB->set_field(self::TABLE, 'timelastused', $now, ['id' => $record->id]);
    }

    /**
     * Subscription address for a key.
     *
     * @param string $key Key.
     * @return \moodle_url
     */
    public static function url(string $key): \moodle_url {
        return new \moodle_url('/local/ltqcalendar/export.php', ['token' => $key]);
    }

    /**
     * Remove the subscription of a person.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function delete(int $userid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['userid' => $userid]);
    }

    /**
     * Number of stored subscriptions.
     *
     * @return int
     */
    public static function count(): int {
        global $DB;
        return $DB->count_records(self::TABLE);
    }

    /**
     * Remove the subscription when the account is deleted.
     *
     * @param \core\event\user_deleted $event Event.
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        self::delete((int) $event->objectid);
    }

    /**
     * A new password ends the subscription, as it ends the export address of the core: whoever got the address with
     * the old password must not keep reading the calendar.
     *
     * @param \core\event\user_password_updated $event Event.
     * @return void
     */
    public static function password_updated(\core\event\user_password_updated $event): void {
        self::delete((int) $event->relateduserid);
    }
}
