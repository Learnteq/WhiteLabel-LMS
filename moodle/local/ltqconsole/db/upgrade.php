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
 * Upgrade steps of local_ltqconsole.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion Installed version.
 * @return bool
 */
function xmldb_local_ltqconsole_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026113001) {
        // Visible fields of an approval (US-E19-015 AK2).
        $table = new xmldb_table('local_ltqconsole_approval');
        $field = new xmldb_field('scope', XMLDB_TYPE_TEXT, null, null, null, null, null, 'revokedat');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026113001, 'local', 'ltqconsole');
    }

    if ($oldversion < 2026122307) {
        // Settings search (US-E14-002): a new cache area, web service, page and hook callback, no change of the schema.
        upgrade_plugin_savepoint(true, 2026122307, 'local', 'ltqconsole');
    }

    if ($oldversion < 2026122308) {
        // Settings by task (US-E14-003): a new page and a user preference, no change of the schema.
        upgrade_plugin_savepoint(true, 2026122308, 'local', 'ltqconsole');
    }

    return true;
}
