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

namespace local_ltqexam\task;

/**
 * Daily cleanup of local_ltqexam (storage limitation, Art. 5 (1) e GDPR; 05 section 9.3; 07 section 5).
 *
 * Log entries of the session protection are deleted after the retention period (setting retentiondays, default 365
 * days) and together with their attempt. Settings of quizzes that no longer exist are removed (consistency task,
 * for example after the deletion of a whole course).
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_cleanup', 'local_ltqexam');
    }

    /**
     * Delete expired log entries and orphaned settings.
     *
     * @return void
     */
    public function execute() {
        $entries = \local_ltqexam\local\log::purge_expired();
        $settings = \local_ltqexam\local\quiz_settings::delete_orphans();
        mtrace("local_ltqexam: {$entries} log entries and {$settings} quiz settings deleted.");
    }
}
