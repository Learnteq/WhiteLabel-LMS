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
 * Test data for the performance measurement of tool_ltqmetrics (QA only, never on a production site).
 *
 * Usage: php perf-data.php <moodle-root> create <accounts> <adhoctasks> | remove | purge | explain
 * Accounts are named qaperf_<n> and get a last access spread over the last 60 days; adhoc tasks belong to the
 * component tool_ltqmetrics with the class \tool_ltqmetrics\task\qaperf. "remove" deletes exactly these rows.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

$root = $argv[1] ?? '';
require($root . '/config.php');

global $DB, $CFG;
$action = $argv[2] ?? '';
$now = time();
switch ($action) {
    case 'create':
        $accounts = (int) ($argv[3] ?? 0);
        $tasks = (int) ($argv[4] ?? 0);
        $DB->execute("INSERT INTO {user} (auth, confirmed, mnethostid, username, password, firstname, lastname, email,
                             lastaccess, timecreated, timemodified)
                      SELECT 'manual', 1, :host, 'qaperf_' || n, 'x', 'Qa', 'Perf', 'qaperf_' || n || '@example.invalid',
                             :now - (n % (60 * 24)) * 3600, :now2, :now3
                        FROM generate_series(1, {$accounts}) AS n", [
            'host' => $CFG->mnet_localhost_id, 'now' => $now, 'now2' => $now, 'now3' => $now,
        ]);
        $DB->execute("INSERT INTO {task_adhoc} (component, classname, nextruntime, faildelay, customdata, timecreated)
                      SELECT 'tool_ltqmetrics', '\\tool_ltqmetrics\\task\\qaperf', :now - (n % 7200), 0, '', :now2
                        FROM generate_series(1, {$tasks}) AS n", ['now' => $now, 'now2' => $now]);
        $DB->execute('ANALYZE {user}');
        $DB->execute('ANALYZE {task_adhoc}');
        break;
    case 'remove':
        $DB->delete_records_select('user', $DB->sql_like('username', ':name'), ['name' => 'qaperf\_%']);
        $DB->delete_records('task_adhoc', ['classname' => '\\tool_ltqmetrics\\task\\qaperf']);
        // Without this, later measurements scan the dead rows of the deleted test data.
        $DB->execute('VACUUM ANALYZE {user}');
        $DB->execute('VACUUM ANALYZE {task_adhoc}');
        break;
    case 'purge':
        \tool_ltqmetrics\local\registry::purge();
        break;
    case 'explain':
        $hour = $now - ($now % HOURSECS);
        $sql = 'EXPLAIN ANALYZE SELECT SUM(CASE WHEN lastaccess >= ' . ($hour - DAYSECS) . ' THEN 1 ELSE 0 END)
                  FROM {user} WHERE lastaccess >= ' . ($hour - 30 * DAYSECS) . ' AND deleted = 0 AND suspended = 0';
        foreach ($DB->get_records_sql($sql) as $line => $unused) {
            echo $line, "\n";
        }
        break;
    default:
        fwrite(STDERR, "Usage: php perf-data.php <moodle-root> create <accounts> <adhoctasks> | remove | purge | explain\n");
        exit(4);
}
printf("users %d, adhoc %d\n", $DB->count_records('user'), $DB->count_records('task_adhoc'));
