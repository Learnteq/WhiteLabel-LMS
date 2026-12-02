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

namespace tool_ltqexport\task;

use tool_ltqexport\local\exporter;
use tool_ltqexport\local\job;

/**
 * Ad-hoc task that exports one course of a job (US-E20-002 AK1). Every course has its own task, so that the export of
 * many courses runs in parallel on several cron processes and a failing course does not stop the others.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class export_course extends \core\task\adhoc_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_exportcourse', 'tool_ltqexport');
    }

    /**
     * Export the course. A deleted or finished job and an item that already ran end without work. The task runs in
     * the name of the person who started the job (set_userid), so that the core logs the backup for this person.
     *
     * @return void
     */
    public function execute() {
        global $DB, $USER;
        $data = $this->get_custom_data();
        $job = job::get((int) ($data->jobid ?? 0));
        $item = $DB->get_record(job::ITEMS, ['id' => (int) ($data->itemid ?? 0)]);
        if (
            !$job || !$item || (int) $item->jobid !== (int) $job->id || job::is_finished($job)
                || !in_array($item->status, [job::STATUS_QUEUED, job::STATUS_RUNNING], true)
        ) {
            mtrace('Nothing to export.');
            return;
        }
        if ((int) $USER->id !== (int) $job->userid) {
            job::finish_item($item, job::STATUS_SKIPPED, ['notes' => [['skip_nouser']]]);
            mtrace('Course ' . (int) $item->itemid . ': skipped, the task does not run in the name of the person.');
            return;
        }
        $status = exporter::export_item($job, $item);
        mtrace('Course ' . (int) $item->itemid . ': ' . $status);
    }
}
