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

namespace tiny_ltqa11yhint\local;

/**
 * The only personal setting of the plugin: automatic hints "Do not show again" (05, P1; 07, section 4.1).
 *
 * The preference switches off the status line below the editor and the hint after saving for one person. The check
 * through the menu or the toolbar stays available. Results of a check are never stored (ADR-0007).
 *
 * @package    tiny_ltqa11yhint
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preferences {
    /** @var string Name of the user preference, 1 when automatic hints are switched off. */
    public const DISMISSED = 'tiny_ltqa11yhint_dismissed';

    /**
     * Definition for the web service of the core (core_user/repository), only for the own account.
     *
     * @return array
     */
    public static function definitions(): array {
        return [
            self::DISMISSED => [
                'type' => PARAM_INT,
                'null' => NULL_NOT_ALLOWED,
                'default' => 0,
                'choices' => [0, 1],
                'permissioncallback' => [\core_user::class, 'is_current_user'],
            ],
        ];
    }

    /**
     * Whether a person switched off the automatic hints.
     *
     * @param int|null $userid Person, the current person without one.
     * @return bool
     */
    public static function is_dismissed(?int $userid = null): bool {
        return (int) get_user_preferences(self::DISMISSED, 0, $userid) === 1;
    }

    /**
     * Switch the automatic hints off or on again for the current person.
     *
     * @param bool $dismissed True to switch them off.
     * @return void
     */
    public static function set_dismissed(bool $dismissed): void {
        set_user_preference(self::DISMISSED, $dismissed ? 1 : 0);
    }

    /**
     * The stored value of a person, null without a stored value.
     *
     * @param int $userid Person.
     * @return int|null
     */
    public static function get_stored(int $userid): ?int {
        global $DB;
        $value = $DB->get_field('user_preferences', 'value', ['userid' => $userid, 'name' => self::DISMISSED]);
        return $value === false ? null : (int) $value;
    }

    /**
     * Delete the preference of a person.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function delete_for_user(int $userid): void {
        unset_user_preference(self::DISMISSED, $userid);
    }

    /**
     * Delete the preference of all persons, used by the uninstallation.
     *
     * @return void
     */
    public static function delete_all(): void {
        global $DB;
        $DB->delete_records('user_preferences', ['name' => self::DISMISSED]);
    }
}
