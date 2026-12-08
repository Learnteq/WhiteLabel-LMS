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

use local_ltqaudit\local\seclog;

/**
 * Daily deletion of security log entries older than the retention (default three years, US-E19-010 AK2) with an
 * entry per run in the deletion log (US-E25-008 AK1). Runs also when the feature key is off, because the period
 * applies to the stored entries.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class purge_security_log extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:purge', 'local_ltqaudit');
    }

    /**
     * Run the deletion.
     *
     * @return void
     */
    public function execute(): void {
        $deleted = seclog::purge();
        mtrace('local_ltqaudit: ' . $deleted . ' security log entries deleted.');
    }
}
