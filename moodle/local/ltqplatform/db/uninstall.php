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

/**
 * Uninstallation of local_ltqplatform.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove what the core does not remove on its own: reservations at the capacity planner for exams that are not over,
 * flags in the control console (from local_ltqconsole 0.1.1 on its approvals stay closed as evidence, OP-7.Z18) and
 * the preferences of the persons (closed banners, read notices).
 *
 * The cancellation at the planner is tried for at most 20 reservations and stops at the first failure; it never
 * prevents the uninstallation. Reservations left over expire at the planner after the exam (README, section Bekannte Grenzen).
 *
 * @return bool
 */
function xmldb_local_ltqplatform_uninstall() {
    global $DB;
    try {
        \local_ltqplatform\local\reservations::cancel_all_remote();
    } catch (\Throwable $e) {
        // A planner that cannot be reached must not prevent the uninstallation.
        debugging('local_ltqplatform: reservations could not be cancelled at the capacity planner.', DEBUG_DEVELOPER);
    }
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('local_ltqplatform');
    }
    $DB->delete_records_select('user_preferences', $DB->sql_like('name', ':name'), [
        'name' => $DB->sql_like_escape('local_ltqplatform_') . '%',
    ]);
    return true;
}
