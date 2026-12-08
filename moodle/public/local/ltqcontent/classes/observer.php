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

namespace local_ltqcontent;

use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\api\metadata;

/**
 * Observers of core events (07, section 7.3).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Delete the metadata of a deleted course module.
     *
     * @param \core\event\course_module_deleted $event Event.
     * @return void
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        metadata::delete_for_cm((int) $event->objectid);
    }

    /**
     * Remove the reference to a deleted person: last changer of metadata and profiles, and profile assignments.
     *
     * @param \core\event\user_deleted $event Event.
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $userid = (int) $event->objectid;
        $DB->set_field(metadata::TABLE, 'usermodified', 0, ['usermodified' => $userid]);
        $DB->set_field(fieldprofile::TABLE, 'usermodified', 0, ['usermodified' => $userid]);
        fieldprofile::remove_user($userid);
    }

    /**
     * Remove the profile assignments of a deleted external service.
     *
     * @param \core\event\webservice_service_deleted $event Event.
     * @return void
     */
    public static function service_deleted(\core\event\webservice_service_deleted $event): void {
        fieldprofile::remove_service((int) $event->objectid);
    }
}
