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

/**
 * Event observers of local_ltqcompliance.
 *
 * Course completion finishes an assignment; changes of the account, the profile, cohorts and roles in the system
 * context queue a recalculation of the person, so that changes from a synchronisation take effect before the next
 * scheduled recalculation.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\course_completed',
        'callback' => '\local_ltqcompliance\local\observer::course_completed',
    ],
    [
        'eventname' => '\core\event\user_created',
        'callback' => '\local_ltqcompliance\local\observer::user_changed',
    ],
    [
        'eventname' => '\core\event\user_updated',
        'callback' => '\local_ltqcompliance\local\observer::user_changed',
    ],
    [
        'eventname' => '\core\event\cohort_member_added',
        'callback' => '\local_ltqcompliance\local\observer::user_changed',
    ],
    [
        'eventname' => '\core\event\cohort_member_removed',
        'callback' => '\local_ltqcompliance\local\observer::user_changed',
    ],
    [
        'eventname' => '\core\event\role_assigned',
        'callback' => '\local_ltqcompliance\local\observer::role_changed',
    ],
    [
        'eventname' => '\core\event\role_unassigned',
        'callback' => '\local_ltqcompliance\local\observer::role_changed',
    ],
];
