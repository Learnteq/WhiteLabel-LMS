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

namespace local_ltqaudit\task;

use local_ltqaudit\local\auditors;

/**
 * Ends the access of auditors whose date is reached (US-E25-001 AK2). The access also ends at the next request of
 * the person, so the task only cleans up for persons who do not come back. Runs also when the feature key is off.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class expire_auditor_grants extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:expireauditors', 'local_ltqaudit');
    }

    /**
     * End the expired grants.
     *
     * @return void
     */
    public function execute(): void {
        $ended = auditors::expire();
        mtrace('local_ltqaudit: ' . $ended . ' auditor grants ended.');
    }
}
