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
 * Event observers of block_ltqnext: they remove the cached entries of the person concerned, or mark a course as
 * changed when rights or groups change without a single person concerned. All events exist in Moodle 5.1 to 5.3.
 *
 * Observers of abstract parent classes (course_module_viewed, assessable_submitted) receive the events of all
 * activity modules, because the event manager of the core also notifies the observers of the parent classes.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    ['eventname' => '\core\event\user_enrolment_created', 'callback' => '\block_ltqnext\observer::related_user'],
    ['eventname' => '\core\event\user_enrolment_updated', 'callback' => '\block_ltqnext\observer::related_user'],
    ['eventname' => '\core\event\user_enrolment_deleted', 'callback' => '\block_ltqnext\observer::related_user'],
    ['eventname' => '\core\event\role_assigned', 'callback' => '\block_ltqnext\observer::related_user'],
    ['eventname' => '\core\event\role_unassigned', 'callback' => '\block_ltqnext\observer::related_user'],
    ['eventname' => '\core\event\group_member_added', 'callback' => '\block_ltqnext\observer::related_user'],
    ['eventname' => '\core\event\group_member_removed', 'callback' => '\block_ltqnext\observer::related_user'],
    ['eventname' => '\core\event\user_graded', 'callback' => '\block_ltqnext\observer::related_user'],
    ['eventname' => '\core\event\course_module_viewed', 'callback' => '\block_ltqnext\observer::activity_viewed'],
    ['eventname' => '\core\event\assessable_submitted', 'callback' => '\block_ltqnext\observer::acting_user'],
    ['eventname' => '\core\event\user_deleted', 'callback' => '\block_ltqnext\observer::deleted_user'],
    // Rights and groups without a single person concerned: the course, or all entries above the course level.
    ['eventname' => '\core\event\capability_assigned', 'callback' => '\block_ltqnext\observer::access_changed'],
    ['eventname' => '\core\event\capability_unassigned', 'callback' => '\block_ltqnext\observer::access_changed'],
    ['eventname' => '\core\event\group_deleted', 'callback' => '\block_ltqnext\observer::access_changed'],
    ['eventname' => '\core\event\grouping_group_assigned', 'callback' => '\block_ltqnext\observer::access_changed'],
    ['eventname' => '\core\event\grouping_group_unassigned', 'callback' => '\block_ltqnext\observer::access_changed'],
];
