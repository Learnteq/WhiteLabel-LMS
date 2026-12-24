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
 * Uninstallation of local_ltqaudit.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove what the core does not remove on its own: the flag entries of the control console. Tables, configuration,
 * capabilities, the external function and the scheduled task are removed by the core afterwards. Removing the plugin
 * deletes the security log irrevocably; only lines already forwarded stay in the central logging of the platform for
 * its retention. Before that, one last line local_ltqaudit:log_uninstalled is forwarded, and the number of entries is
 * written to the PHP error log, so that the deletion of the log is itself traceable (US-E19-010 AK2).
 *
 * @return bool
 */
function xmldb_local_ltqaudit_uninstall() {
    global $DB, $USER;
    // Auditors lose their access first, so that the security log still records it. The role itself stays, without
    // capabilities, like other roles of the suite.
    role_unassign_all(['component' => 'local_ltqaudit']);
    try {
        $count = $DB->count_records(\local_ltqaudit\local\seclog::TABLE);
        $entry = (object) [
            'eventname' => \local_ltqaudit\local\catalogue::LOG_UNINSTALLED,
            'category' => \local_ltqaudit\local\catalogue::CONFIG,
            'actorid' => (int) ($USER->id ?? 0),
            'relateduserid' => 0,
            'contextid' => (int) context_system::instance()->id,
            'ip' => \local_ltqaudit\local\compat::ip() === '' ? null : \local_ltqaudit\local\compat::ip(),
            'timecreated' => \local_ltqaudit\local\compat::now(),
        ];
        \local_ltqaudit\local\forwarder::forward($entry);
        \local_ltqaudit\local\forwarder::notice('uninstallation deletes the security log with ' . $count
            . ' entries (actor ' . $entry->actorid . ')');
    } catch (\Throwable $e) {
        // The uninstallation goes on; the core removes the tables in any case.
        debugging('local_ltqaudit: last line before the uninstallation not written: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
    if (class_exists(\local_ltqconsole\api\lifecycle::class)) {
        \local_ltqconsole\api\lifecycle::purge('local_ltqaudit');
    }
    return true;
}
