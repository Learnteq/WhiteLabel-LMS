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

use local_ltqaudit\local\changelog;

/**
 * Notices plugins that were installed, updated or removed and writes them to the security log (US-E25-003 AK2).
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class detect_plugin_changes extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:detectpluginchanges', 'local_ltqaudit');
    }

    /**
     * Compare the installed plugins with the last known state.
     *
     * @return void
     */
    public function execute() {
        $written = changelog::detect_plugin_changes();
        if ($written) {
            mtrace('local_ltqaudit: ' . $written . ' plugin changes written to the security log.');
        }
    }
}
