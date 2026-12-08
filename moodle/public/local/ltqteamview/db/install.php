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
 * Installation of local_ltqteamview.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Create the role "Line manager" (short name ltqlinemanager) if it does not exist, allow it only in the user context
 * and grant it only local/ltqteamview:viewmember, and point the setting managerroleid to it. A role kept from an
 * earlier installation is reused (decision D7: uninstallation keeps the role).
 *
 * @return bool
 */
function xmldb_local_ltqteamview_install() {
    \local_ltqteamview\api\relations::install_role();
    return true;
}
