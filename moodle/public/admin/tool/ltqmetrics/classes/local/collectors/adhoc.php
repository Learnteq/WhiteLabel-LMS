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
use tool_ltqmetrics\local\compat;
use tool_ltqmetrics\local\family;

/**
 * Adhoc task queue, the input of the autoscaling of the adhoc workers (04, section 8.1).
 *
 * A task is queued when it is due (nextruntime reached), not running and, where the core records it, has attempts
 * left. The queries use the indexes on nextruntime and timestarted of task_adhoc.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class adhoc extends collector {
    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'adhoc';
    }

    /**
     * Short time to live, the autoscaler polls every 30 seconds.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 15;
    }

    /**
     * Collect the queue state.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        global $DB;
        $notrunning = '(timestarted IS NULL OR timestarted = 0)';
        $attempts = compat::has_adhoc_attempts() ? ' AND (attemptsavailable IS NULL OR attemptsavailable > 0)' : '';
        $due = $DB->get_records_sql(
            "SELECT component, COUNT(1) AS tasks, MIN(nextruntime) AS oldest
               FROM {task_adhoc}
              WHERE nextruntime <= :now AND {$notrunning}{$attempts}
           GROUP BY component",
            ['now' => $now]
        );
        $running = $DB->count_records_select('task_adhoc', 'timestarted > 0');
        $failed = $DB->count_records_select('task_adhoc', "faildelay > 0 AND {$notrunning}");
        $scheduled = $DB->count_records_select('task_adhoc', "nextruntime > :now AND {$notrunning}", ['now' => $now]);

        $total = 0;
        $oldest = 0;
        $bycomponent = [];
        foreach ($due as $row) {
            $total += (int) $row->tasks;
            $bycomponent[(string) $row->component] = (int) $row->tasks;
            if ($oldest === 0 || (int) $row->oldest < $oldest) {
                $oldest = (int) $row->oldest;
            }
        }

        $families = [];
        $family = new family('ltq_adhoc_queue_length', 'gauge', 'Number of adhoc tasks that are due and wait for a worker.');
        $family->add($total);
        $families[] = $family;

        $family = new family(
            'ltq_adhoc_queue_length_by_component',
            'gauge',
            'Number of adhoc tasks that are due and wait for a worker, per component.'
        );
        foreach (self::limit_components($bycomponent) as $component => $count) {
            $family->add($count, ['component' => $component]);
        }
        $families[] = $family;

        $family = new family(
            'ltq_adhoc_oldest_age_seconds',
            'gauge',
            'Seconds since the oldest waiting adhoc task became due, 0 if none waits.'
        );
        $family->add($oldest > 0 ? max(0, $now - $oldest) : 0);
        $families[] = $family;

        $family = new family(
            'ltq_adhoc_failed',
            'gauge',
            'Number of adhoc tasks that failed and wait for a retry or were stopped.'
        );
        $family->add($failed);
        $families[] = $family;

        $family = new family('ltq_adhoc_running', 'gauge', 'Number of adhoc tasks that are running.');
        $family->add($running);
        $families[] = $family;

        $family = new family('ltq_adhoc_scheduled', 'gauge', 'Number of adhoc tasks that are scheduled for a later time.');
        $family->add($scheduled);
        $families[] = $family;
        return $families;
    }
}
