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
 * Upgrade steps of local_ltqaudit.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion Version the site comes from.
 * @return bool
 */
function xmldb_local_ltqaudit_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026122304) {
        // Grants of the auditor role (US-E25-001).
        $table = new xmldb_table('local_ltqaudit_grant');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeexpires', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('grantedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeended', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('endreason', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('endedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('userid-timeended', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timeended']);
        $table->add_index('timeended-timeexpires', XMLDB_INDEX_NOTUNIQUE, ['timeended', 'timeexpires']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        \local_ltqaudit\local\auditors::install_role();
        upgrade_plugin_savepoint(true, 2026122304, 'local', 'ltqaudit');
    }

    if ($oldversion < 2026122306) {
        // Change log of the configuration (US-E25-003): a new page and a new scheduled task, no change of the schema.
        upgrade_plugin_savepoint(true, 2026122306, 'local', 'ltqaudit');
    }

    if ($oldversion < 2026122308) {
        // The auditor role also opens the data protection evidence.
        \local_ltqaudit\local\auditors::update_role_description();
        upgrade_plugin_savepoint(true, 2026122308, 'local', 'ltqaudit');
    }

    return true;
}
