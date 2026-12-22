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


namespace local_ltqreports\local;

/**
 * Event observers of local_ltqreports.
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Forget the origin of a report that was deleted.
     *
     * @param \core_reportbuilder\event\report_deleted $event Event.
     * @return void
     */
    public static function report_deleted(\core_reportbuilder\event\report_deleted $event): void {
        global $DB;
        $DB->delete_records(creator::TABLE, ['reportid' => $event->objectid]);
    }
}
