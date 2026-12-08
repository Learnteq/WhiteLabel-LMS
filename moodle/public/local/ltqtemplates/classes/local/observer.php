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

namespace local_ltqtemplates\local;

/**
 * Observers of core events (07, section 7.3): templates stay when their source course is deleted, origins go with
 * their course, releases go with their category, persons are removed from all records when their account is deleted.
 *
 * The observers work with identifiers only and run whether the feature is on or off, because they keep the data
 * consistent (F-D02).
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * A course was deleted.
     *
     * @param \core\event\course_deleted $event Event.
     * @return void
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;
        $courseid = (int) $event->objectid;
        $DB->set_field(repository::TPL, 'sourcecourseid', null, ['sourcecourseid' => $courseid]);
        $DB->delete_records(repository::USE, ['courseid' => $courseid]);
    }

    /**
     * A course category was deleted.
     *
     * @param \core\event\course_category_deleted $event Event.
     * @return void
     */
    public static function course_category_deleted(\core\event\course_category_deleted $event): void {
        global $DB;
        $categoryid = (int) $event->objectid;
        if ($categoryid > 0) {
            $DB->delete_records(repository::CAT, ['categoryid' => $categoryid]);
        }
    }

    /**
     * An account was deleted.
     *
     * @param \core\event\user_deleted $event Event.
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $userid = (int) $event->objectid;
        $DB->set_field(repository::TPL, 'usermodified', 0, ['usermodified' => $userid]);
        $DB->set_field(repository::VER, 'userid', 0, ['userid' => $userid]);
        $DB->set_field(repository::USE, 'userid', 0, ['userid' => $userid]);
    }
}
