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
 * Uninstallation of factor_ltqrecovery.
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove the hashed recovery codes and the flags of the control console.
 *
 * The plugin information of tool_mfa removes the rows of the factor in tool_mfa and tool_mfa_secrets and the factor
 * from the order of factors as well; the rows are removed here too, so that no hash remains if the order of the two
 * steps changes. The configuration of the plugin (config_plugins) is removed by the core afterwards.
 *
 * @return bool
 */
function xmldb_factor_ltqrecovery_uninstall() {
    global $DB;
    $DB->delete_records('tool_mfa', ['factor' => 'ltqrecovery']);
    $DB->delete_records('tool_mfa_secrets', ['factor' => 'ltqrecovery']);
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('factor_ltqrecovery');
    }
    return true;
}
