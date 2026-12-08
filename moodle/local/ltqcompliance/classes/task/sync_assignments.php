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

namespace local_ltqcompliance\task;

use local_ltqcompliance\local\sync;
use local_ltqcompliance\local\team;

/**
 * Scheduled recalculation of all enabled rules (US-E11-001 AK1 and AK2): new and changed persons are assigned and
 * enrolled, persons outside the target group are withdrawn. Idempotent; a run that reaches the time limit continues
 * with the remaining rules in the next run. Remembered values of deleted line managers that no profile field names any
 * longer are forgotten.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_assignments extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:sync', 'local_ltqcompliance');
    }

    /**
     * Run the recalculation.
     *
     * @return void
     */
    public function execute() {
        $limit = (int) get_config('local_ltqcompliance', 'synctimelimit');
        $stats = sync::sync_all($limit > 0 ? $limit : 0);
        mtrace(get_string('task:sync:result', 'local_ltqcompliance', (object) $stats));
        team::prune_retired();
    }
}
