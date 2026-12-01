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

use local_ltqplatform\local\capacity_client;

/**
 * Cancel a reservation at the capacity planner. The custom data holds only the reservation id of the planner
 * (confirmed reservation) or the reference (request without a clear answer). A failed attempt is repeated by the
 * task manager of the core.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cancel_reservation extends \core\task\adhoc_task {
    /**
     * Run the task.
     *
     * @return void
     * @throws \moodle_exception If the planner did not confirm the cancellation.
     */
    public function execute() {
        $data = $this->get_custom_data();
        $remoteid = (string) ($data->remoteid ?? '');
        $reference = (string) ($data->reference ?? '');
        if ($remoteid === '' && $reference === '') {
            return;
        }
        $ok = $remoteid !== '' ? capacity_client::cancel($remoteid) : capacity_client::cancel_reference($reference);
        if (!$ok) {
            throw new \moodle_exception('error_cancel_failed', 'local_ltqplatform');
        }
        mtrace('Reservation cancelled at the capacity planner.');
    }
}
