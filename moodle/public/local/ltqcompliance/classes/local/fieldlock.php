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

namespace local_ltqcompliance\local;

/**
 * Whether persons can change a field of their own account or profile.
 *
 * Fields that decide about the team of a line manager, the target group of a rule or a deadline must not be
 * changeable by the persons themselves; otherwise a person could take over a team, leave a target group or move a
 * deadline. A field of the account counts as locked when every enabled authentication method that allows a login
 * locks it (setting field_lock_FIELD of the method with the value locked). A custom profile field counts as locked
 * when its setting "Is this field locked?" is on (user_info_field.locked). Both settings exist unchanged in Moodle 5.1,
 * 5.2 and 5.3.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class fieldlock {
    /** @var string[] Authentication methods without an own login form, ignored for the lock. */
    private const NO_LOGIN = ['nologin', 'webservice'];

    /**
     * Whether a field of the account is locked for all enabled authentication methods with a login.
     *
     * @param string $field Column of the table user, for example idnumber or department.
     * @return bool
     */
    public static function user_field_locked(string $field): bool {
        foreach (get_enabled_auth_plugins() as $auth) {
            if (in_array($auth, self::NO_LOGIN, true)) {
                continue;
            }
            $value = get_config('auth_' . $auth, 'field_lock_' . $field);
            if ($value !== 'locked') {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether a custom profile field exists and is locked.
     *
     * @param string $shortname Short name of the profile field.
     * @return bool
     */
    public static function profile_field_locked(string $shortname): bool {
        global $DB;
        if ($shortname === '') {
            return false;
        }
        return $DB->record_exists('user_info_field', ['shortname' => $shortname, 'locked' => 1]);
    }

    /**
     * Whether a field of a condition is locked: a field of the account or a custom profile field with the prefix
     * profile_field_.
     *
     * @param string $field Field of the condition.
     * @return bool
     */
    public static function condition_field_locked(string $field): bool {
        if (str_starts_with($field, rule::PROFILE_PREFIX)) {
            return self::profile_field_locked(substr($field, strlen(rule::PROFILE_PREFIX)));
        }
        return self::user_field_locked($field);
    }

    /**
     * Whether rules may use fields that persons can change themselves (setting allowunlockedfields, off by default).
     *
     * @return bool
     */
    public static function unlocked_allowed(): bool {
        return (bool) get_config('local_ltqcompliance', 'allowunlockedfields');
    }
}
