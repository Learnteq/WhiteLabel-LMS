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

use tool_ltqexport\local\packager;

/**
 * Ad-hoc task that packs a job after its last course: ZIP file with the course backups and the manifest.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class finalise_job extends \core\task\adhoc_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_finalisejob', 'tool_ltqexport');
    }

    /**
     * Pack the job.
     *
     * @return void
     */
    public function execute() {
        $data = $this->get_custom_data();
        $job = packager::finalise((int) ($data->jobid ?? 0));
        mtrace('Job ' . (int) ($data->jobid ?? 0) . ': ' . ($job ? $job->status : 'not found or locked'));
    }
}
