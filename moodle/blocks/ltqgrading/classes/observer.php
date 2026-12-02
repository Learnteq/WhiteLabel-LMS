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

namespace block_ltqgrading;

use block_ltqgrading\local\store;

/**
 * Event observers: mark the open grading of the course of an event as changed.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Submission, attempt, post or grade in a course: new stamp for the course.
     *
     * @param \core\event\base $event Event.
     * @return void
     */
    public static function course_changed(\core\event\base $event): void {
        store::course_changed((int) $event->courseid);
    }

    /**
     * Enrolment, role or group of a person in a course: new stamp for the course, and the entry of the person is
     * removed, because the courses in which the person grades may have changed.
     *
     * @param \core\event\base $event Event.
     * @return void
     */
    public static function participant_changed(\core\event\base $event): void {
        store::course_changed((int) $event->courseid);
        store::invalidate((int) $event->relateduserid);
    }

    /**
     * Rights or groups changed without naming a single person (capability override, role definition, deleted group,
     * grouping changed): new stamp for the course of the event, all entries for changes above the course level.
     *
     * @param \core\event\base $event Event.
     * @return void
     */
    public static function access_changed(\core\event\base $event): void {
        $courseid = (int) $event->courseid;
        if ($courseid > 0 && $courseid != SITEID) {
            store::course_changed($courseid);
        } else {
            store::purge();
        }
    }

    /**
     * Account of a person changed, for example suspended: new stamps for all courses of the person, because the person
     * may have open submissions there; the entry of the person is removed. One query for the courses.
     *
     * @param \core\event\user_updated $event Event.
     * @return void
     */
    public static function user_updated(\core\event\user_updated $event): void {
        $userid = (int) $event->objectid;
        foreach (array_keys(enrol_get_all_users_courses($userid, false, 'id')) as $courseid) {
            store::course_changed((int) $courseid);
        }
        store::invalidate($userid);
    }

    /**
     * Deleted person: the cached entry.
     *
     * @param \core\event\user_deleted $event Event.
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        store::invalidate((int) $event->objectid);
    }
}
