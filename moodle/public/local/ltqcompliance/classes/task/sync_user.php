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

use local_ltqcompliance\local\sync;

/**
 * Recalculation of one person after a change of account, profile, cohort, role or enrolment.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_user extends \core\task\adhoc_task {
    /**
     * Recalculate the person of the custom data.
     *
     * @return void
     */
    public function execute() {
        $data = $this->get_custom_data();
        $userid = (int) ($data->userid ?? 0);
        if ($userid > 0 && \core_user::get_user($userid)) {
            $stats = sync::sync_user($userid);
            if ($stats['skipped'] > 0) {
                // A rule was locked by a parallel run; try again in a minute.
                sync::queue_user($userid, MINSECS);
            }
        }
    }
}
