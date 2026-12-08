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
 * Uninstallation of local_ltqcompliance.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove what the core does not remove on its own: the flags of the control console (from local_ltqconsole 0.1.1 on
 * its approvals stay closed as evidence, OP-7.Z18) and the adhoc tasks of the plugin. Tables, configuration,
 * capabilities, message providers, external functions, scheduled tasks and the cache definition are removed by the
 * core. Enrolments in the courses of the rules belong to the courses and stay; they are ordinary manual enrolments.
 *
 * @return bool
 */
function xmldb_local_ltqcompliance_uninstall() {
    global $DB;
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('local_ltqcompliance');
    }
    $DB->delete_records('task_adhoc', ['component' => 'local_ltqcompliance']);
    return true;
}
