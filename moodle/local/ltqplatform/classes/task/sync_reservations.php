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

namespace local_ltqplatform\task;

use local_ltqplatform\local\compat;
use local_ltqplatform\local\exam_form;
use local_ltqplatform\local\platform;
use local_ltqplatform\local\reservations;

/**
 * Send unconfirmed registrations of future exams to the capacity planner again (04, section 8.3).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_reservations extends \core\task\scheduled_task {
    /** @var int Largest number of requests per run. */
    public const MAX_PER_RUN = 50;

    /** @var int Age after which a registration without answer counts as lost, in seconds. */
    public const STALE_REQUEST = 10 * MINSECS;

    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_sync_reservations', 'local_ltqplatform');
    }

    /**
     * Run the task.
     *
     * @return void
     */
    public function execute() {
        global $DB;
        if (!platform::is_capacity_configured()) {
            return;
        }
        $now = compat::now();
        $select = '(status = :unconfirmed OR (status = :requested AND timemodified < :stale)) AND timestart > :now';
        $records = $DB->get_records_select(reservations::TABLE, $select, [
            'unconfirmed' => reservations::STATUS_UNCONFIRMED,
            'requested' => reservations::STATUS_REQUESTED,
            'stale' => $now - self::STALE_REQUEST,
            'now' => $now,
        ], 'timestart ASC', '*', 0, self::MAX_PER_RUN);
        $sent = 0;
        foreach ($records as $record) {
            $cm = get_coursemodule_from_id('quiz', (int) $record->cmid);
            if (!$cm) {
                continue;
            }
            $coursecontext = \context_course::instance((int) $cm->course);
            if (!compat::feature_enabled(exam_form::FEATURE, $coursecontext)) {
                continue;
            }
            $record = reservations::request($record, $cm);
            $sent++;
            mtrace("Registration {$record->id}: {$record->status}.");
        }
        mtrace("Registrations sent again: {$sent}.");
    }
}
