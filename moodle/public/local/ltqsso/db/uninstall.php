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
 * Uninstallation of local_ltqsso.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Undo what the assistant changed and remove what the core does not remove on its own.
 *
 * With a backup of the assistant the rollback runs as on the page "Restore previous settings": enabled authentication
 * methods, login form and login instructions of the core and the settings of auth_saml2 return to their values before
 * the assistant, and the issuer of the assistant is disabled (issuer and accounts stay). Without a backup only the
 * manual login form is shown again if the login page shows single sign-on only, because the emergency access page
 * disappears with the plugin. Then the flags of the control console are removed. The configuration of the plugin
 * (config_plugins, including the backups) is removed by the core afterwards.
 *
 * @return bool
 */
function xmldb_local_ltqsso_uninstall() {
    if (\local_ltqsso\local\login_settings::get_backup() !== null) {
        \local_ltqsso\local\login_settings::rollback();
    }
    \local_ltqsso\local\login_settings::restore_login_form();
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('local_ltqsso');
    }
    return true;
}
