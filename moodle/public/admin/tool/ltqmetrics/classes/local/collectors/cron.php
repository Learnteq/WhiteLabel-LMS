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

namespace tool_ltqmetrics\local\collectors;

use tool_ltqmetrics\local\collector;
use tool_ltqmetrics\local\family;

/**
 * State of the cron and of the scheduled tasks (US-E23-001 AK2).
 *
 * The core records the end of a successful run of a scheduled task in task_scheduled.lastruntime (failed runs only
 * set faildelay). The latest of these times is the last successful cron activity. The task of this plugin runs every
 * minute, so on a working site the value is never older than a few minutes. The start of the last cron run comes from
 * the setting tool_task/lastcronstart that the core writes at every start.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class cron extends collector {
    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'cron';
    }

    /**
     * Short time to live, alerts on a stopped cron must not wait for the cache.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 30;
    }

    /**
     * Collect the cron state.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        global $DB;
        $start = (int) get_config('tool_task', 'lastcronstart');
        // Uses the index lastruntime_nextruntime.
        $success = (int) $DB->get_field_sql('SELECT MAX(lastruntime) FROM {task_scheduled}');
        $failures = $DB->get_records_sql_menu(
            'SELECT component, COUNT(1) FROM {task_scheduled} WHERE faildelay > 0 AND disabled = 0 GROUP BY component'
        );

        $families = [];
        $family = new family(
            'ltq_cron_last_start_timestamp_seconds',
            'gauge',
            'Unix time of the start of the last cron run, 0 if the cron never ran.'
        );
        $family->add($start);
        $families[] = $family;

        $family = new family(
            'ltq_cron_last_success_timestamp_seconds',
            'gauge',
            'Unix time at which a scheduled task last completed successfully, 0 if none did.'
        );
        $family->add($success);
        $families[] = $family;

        $family = new family(
            'ltq_cron_last_success_age_seconds',
            'gauge',
            'Seconds since a scheduled task last completed successfully, -1 if none did.'
        );
        $family->add($success > 0 ? max(0, $now - $success) : -1);
        $families[] = $family;

        $family = new family(
            'ltq_scheduled_task_failures',
            'gauge',
            'Number of enabled scheduled tasks whose last run failed.'
        );
        $family->add(array_sum(array_map('intval', $failures)));
        $families[] = $family;

        $family = new family(
            'ltq_task_failures',
            'gauge',
            'Number of enabled scheduled tasks whose last run failed, per component.'
        );
        foreach (self::limit_components($failures) as $component => $count) {
            $family->add($count, ['component' => $component]);
        }
        $families[] = $family;
        return $families;
    }
}
