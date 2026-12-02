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
 * Access rules of the page "My feedback" on the instance level.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string Capability to open the page. */
    public const CAPABILITY = 'local/ltqfeedback:view';

    /**
     * Whether the current person may open "My feedback": logged in, not a guest, the feature on the instance level is on
     * and the capability is given in the system context.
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
            throw new \require_login_exception('Guests have no own feedback.');
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability(self::CAPABILITY, \context_system::instance());
    }
}
