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

namespace tool_ltqmetrics\task;

use tool_ltqmetrics\local\registry;

/**
 * Renew the cached metric values before they expire, so that requests to the endpoint read the cache only.
 *
 * The task runs every minute. Its successful end is recorded by the core and therefore also shows that the cron works.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class refresh_metrics extends \core\task\scheduled_task {
    /** @var int Seconds until the next run, values expiring earlier are collected now. */
    public const MARGIN = 75;

    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_refresh', 'tool_ltqmetrics');
    }

    /**
     * Collect the values that expire before the next run.
     *
     * @return void
     */
    public function execute() {
        $result = registry::collect(false, self::MARGIN);
        foreach ($result['status'] as $name => $status) {
            if (!$status['ok']) {
                mtrace("Collector {$name} failed: {$status['error']}");
            }
        }
    }
}
