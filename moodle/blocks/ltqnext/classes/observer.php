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

namespace block_ltqnext;

use block_ltqnext\local\preferences;
use block_ltqnext\local\store;

/**
 * Event observers: remove the cached entries of the person an event concerns.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Events about another person (enrolment, role, group, grade): the related user.
     *
     * @param \core\event\base $event Event.
     * @return void
     */
    public static function related_user(\core\event\base $event): void {
        store::invalidate((int) $event->relateduserid);
    }

    /**
     * Events of the acting person that may change deadlines (activity submitted): the user of the event.
     *
     * @param \core\event\base $event Event.
     * @return void
     */
    public static function acting_user(\core\event\base $event): void {
        store::invalidate((int) $event->userid);
    }

    /**
     * Activity viewed: the point where the person continues moves, the deadlines stay.
     *
     * @param \core\event\base $event Event.
     * @return void
     */
    public static function activity_viewed(\core\event\base $event): void {
        store::invalidate_visits((int) $event->userid);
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
     * Deleted person: cached entries and preferences.
     *
     * @param \core\event\user_deleted $event Event.
     * @return void
     */
    public static function deleted_user(\core\event\user_deleted $event): void {
        store::invalidate((int) $event->objectid);
        preferences::delete_for_user((int) $event->objectid);
    }
}
