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
 * Access to the calendar subscription.
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string Capability to subscribe to the own calendar. */
    public const CAPABILITY = 'local/ltqcalendar:subscribe';

    /**
     * Whether the current person may manage the own subscription: logged in, not a guest, the feature is on and the
     * capability is given in the system context.
     *
     * @return bool
     */
    public static function can_view(): bool {
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE)) {
            return false;
        }
        return has_capability(self::CAPABILITY, \context_system::instance());
    }

    /**
     * Check the access of the current person after login and throw the matching exception of the core.
     *
     * @return void
     * @throws \require_login_exception For guests.
     * @throws \moodle_exception With the feature switched off (featuredisabled of local_ltqconsole).
     * @throws \required_capability_exception Without the capability.
     */
    public static function require_view(): void {
        if (!isloggedin() || isguestuser()) {
            throw new \require_login_exception('Guests have no own calendar subscription.');
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability(self::CAPABILITY, \context_system::instance());
    }

    /**
     * Whether a person may retrieve the own calendar through a subscription address. The retrieval runs without a
     * session, so the state of the account is checked here: an account that cannot log in gets no data.
     *
     * @param \stdClass $user Record of the person.
     * @return bool
     */
    public static function can_retrieve(\stdClass $user): bool {
        if (!empty($user->deleted) || !empty($user->suspended) || empty($user->confirmed)) {
            return false;
        }
        if (isguestuser($user) || ($user->auth ?? '') === 'nologin' || !is_enabled_auth($user->auth ?? '')) {
            return false;
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE)) {
            return false;
        }
        return has_capability(self::CAPABILITY, \context_system::instance(), $user);
    }
}
