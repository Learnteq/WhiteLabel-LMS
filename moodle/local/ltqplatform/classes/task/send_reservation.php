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
 * Send a registration that was changed shortly after the last request and therefore stored only (throttle of
 * {@see reservations::register()}). The custom data holds only the course module id.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_reservation extends \core\task\adhoc_task {
    /**
     * Run the task.
     *
     * @return void
     */
    public function execute() {
        $cmid = (int) ($this->get_custom_data()->cmid ?? 0);
        $record = reservations::get_for_cm($cmid);
        if (
            $record === null || $record->status !== reservations::STATUS_UNCONFIRMED
                || $record->message !== reservations::REASON_DEFERRED || (int) $record->timestart <= compat::now()
                || !platform::is_capacity_configured()
        ) {
            return;
        }
        $cm = get_coursemodule_from_id('quiz', $cmid);
        if (!$cm || !compat::feature_enabled(exam_form::FEATURE, \context_course::instance((int) $cm->course))) {
            return;
        }
        $record = reservations::request($record, $cm, '');
        mtrace("Registration {$record->id}: {$record->status}.");
    }
}
