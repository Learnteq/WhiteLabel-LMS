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
 * Uninstallation of local_ltqteamview.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove what the core does not remove on its own: the derived role assignments (component local_ltqteamview), the
 * flags of the control console (from local_ltqconsole 0.1.1 on its approvals stay closed as evidence, OP-7.Z18) and
 * the adhoc tasks of the plugin. Manual assignments of the role, the role itself (decision D7) and the profile field
 * stay; configuration, capabilities, message providers, external functions, scheduled tasks and the cache definition
 * are removed by the core.
 *
 * @return bool
 */
function xmldb_local_ltqteamview_uninstall() {
    global $DB;
    role_unassign_all(['component' => 'local_ltqteamview']);
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('local_ltqteamview');
    }
    $DB->delete_records('task_adhoc', ['component' => 'local_ltqteamview']);
    return true;
}
