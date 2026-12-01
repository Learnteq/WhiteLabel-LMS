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

namespace local_ltqplatform;

use local_ltqplatform\local\reservations;

/**
 * Observers of core events (07, section 7.3).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Delete the exam registration of a deleted course module and cancel it at the planner.
     *
     * @param \core\event\course_module_deleted $event Event.
     * @return void
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        reservations::delete_for_cms([(int) $event->objectid]);
    }

    /**
     * Remove the reference to a deleted person from the exam registrations (07, section 5: set to 0).
     *
     * @param \core\event\user_deleted $event Event.
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $DB->set_field(reservations::TABLE, 'userid', 0, ['userid' => (int) $event->objectid]);
    }
}
