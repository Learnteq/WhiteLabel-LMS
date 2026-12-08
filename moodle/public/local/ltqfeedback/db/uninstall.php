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
 * Uninstallation of local_ltqfeedback.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove what the core does not remove on its own: the flags of the control console and the user preference with the
 * time of the last visit. Capabilities, hook callbacks, the external function and the app handler are removed by the
 * core.
 *
 * @return bool
 */
function xmldb_local_ltqfeedback_uninstall() {
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('local_ltqfeedback');
    }
    \local_ltqfeedback\local\seen::delete_all();
    return true;
}
