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

namespace local_ltqfeedback\local;

/**
 * Time of the last visit of "My feedback" per person (US-E06-007 AK2), kept in a user preference of the core.
 *
 * Entries that were released after this time are marked as new. Only the time is stored, no entries.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class seen {
    /** @var string Name of the user preference. */
    public const PREFERENCE = 'local_ltqfeedback_lastseen';

    /**
     * Time of the last visit, null if the person has never opened the page.
     *
     * @param int $userid Person.
     * @return int|null
     */
    public static function get(int $userid): ?int {
        $value = get_user_preferences(self::PREFERENCE, null, $userid);
        if ($value === null || $value === '' || !ctype_digit((string) $value)) {
            return null;
        }
        return (int) $value;
    }

    /**
     * Store the time of a visit.
     *
     * @param int $userid Person.
     * @param int $time Time of the visit.
     * @return void
     */
    public static function set(int $userid, int $time): void {
        set_user_preference(self::PREFERENCE, (string) $time, $userid);
    }

    /**
     * Whether an entry is new for a person: released after the last visit, or the person has never opened the page.
     *
     * @param int $time Time of the entry.
     * @param int|null $lastseen Time of the last visit.
     * @return bool
     */
    public static function is_new(int $time, ?int $lastseen): bool {
        return $lastseen === null || $time > $lastseen;
    }

    /**
     * Remove the preference of a person.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function delete(int $userid): void {
        unset_user_preference(self::PREFERENCE, $userid);
    }

    /**
     * Remove the preference of all persons (uninstallation).
     *
     * @return void
     */
    public static function delete_all(): void {
        global $DB;
        $DB->delete_records('user_preferences', ['name' => self::PREFERENCE]);
    }
}
