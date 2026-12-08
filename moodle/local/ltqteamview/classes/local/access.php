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

namespace local_ltqteamview\local;

/**
 * Access checks shared by pages, entries and web services.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /**
     * Whether the current person may open the transparency page: logged in, not a guest, the capability and the
     * feature key transparency.
     *
     * @return bool
     */
    public static function can_view_visibility(): bool {
        return isloggedin() && !isguestuser() && compat::transparency_enabled()
            && has_capability('local/ltqteamview:viewvisibility', \context_system::instance());
    }

    /**
     * Whether the current person may change line managers (US-E16-014 AK4): managerelations and moodle/user:update in
     * the system context.
     *
     * @return bool
     */
    public static function can_manage_relations(): bool {
        $context = \context_system::instance();
        return has_all_capabilities(['local/ltqteamview:managerelations', 'moodle/user:update'], $context);
    }

    /**
     * Require the capabilities to change line managers.
     *
     * @return void
     * @throws \required_capability_exception Without one of them.
     */
    public static function require_manage_relations(): void {
        $context = \context_system::instance();
        require_capability('local/ltqteamview:managerelations', $context);
        require_capability('moodle/user:update', $context);
    }

    /**
     * Log the denied access of a line manager to a person outside the team (US-E10-003 AK2).
     *
     * @param int $userid Requested person.
     * @param string $action view (page) or ws (web service).
     * @return void
     */
    public static function log_denied(int $userid, string $action): void {
        \local_ltqteamview\event\member_access_denied::create([
            'context' => \context_system::instance(),
            'relateduserid' => $userid,
            'other' => ['action' => $action],
        ])->trigger();
    }

    /**
     * Whether a person is a member of the team of the current person: assigned through the role and with viewmember in
     * the user context of the member.
     *
     * @param int $managerid Line manager.
     * @param int $userid Person.
     * @return bool
     */
    public static function is_visible_member(int $managerid, int $userid): bool {
        return \local_ltqteamview\api\relations::is_member($managerid, $userid) && self::can_view_member($managerid, $userid);
    }

    /**
     * Whether a line manager holds viewmember in the user context of a person (only the role of line managers grants
     * it).
     *
     * @param int $managerid Line manager.
     * @param int $userid Person.
     * @return bool
     */
    public static function can_view_member(int $managerid, int $userid): bool {
        $context = \context_user::instance($userid, IGNORE_MISSING);
        return $context && has_capability('local/ltqteamview:viewmember', $context, $managerid);
    }
}
