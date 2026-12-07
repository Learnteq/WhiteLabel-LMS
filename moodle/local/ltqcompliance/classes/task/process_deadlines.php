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

use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\deadlines;
use local_ltqcompliance\local\notifier;

/**
 * Scheduled processing of deadlines: overdue, completions, renewals and expiry (US-E11-002, US-E11-003), then
 * reminders (US-E11-004) and escalations (US-E11-005, only with the feature key and its approval).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_deadlines extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:deadlines', 'local_ltqcompliance');
    }

    /**
     * Run all steps.
     *
     * @return void
     */
    public function execute() {
        $stats = deadlines::process();
        $now = compat::now();
        $stats['reminders'] = notifier::send_reminders($now);
        $stats['escalations'] = notifier::send_escalations($now);
        mtrace(get_string('task:deadlines:result', 'local_ltqcompliance', (object) $stats));
    }
}
