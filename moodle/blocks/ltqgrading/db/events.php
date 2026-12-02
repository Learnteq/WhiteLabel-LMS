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
 * Event observers of block_ltqgrading: they mark the open grading of a course as changed.
 *
 * Observers of the abstract parent classes (assessable_submitted, assessable_uploaded) receive the events of all
 * activity modules, because the event manager of the core also notifies the observers of parent classes. All events
 * exist in Moodle 5.1, 5.2 and 5.3.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    // Submissions, attempts and posts.
    ['eventname' => '\core\event\assessable_submitted', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\core\event\assessable_uploaded', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_assign\event\submission_status_updated', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_assign\event\submission_removed', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_quiz\event\attempt_submitted', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_quiz\event\attempt_deleted', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_forum\event\post_deleted', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_forum\event\discussion_deleted', 'callback' => '\block_ltqgrading\observer::course_changed'],
    // Grades.
    ['eventname' => '\core\event\user_graded', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_assign\event\submission_graded', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_quiz\event\question_manually_graded', 'callback' => '\block_ltqgrading\observer::course_changed'],
    ['eventname' => '\mod_quiz\event\attempt_regraded', 'callback' => '\block_ltqgrading\observer::course_changed'],
    // Participants and groups: the course and, for the person concerned, the list of courses.
    ['eventname' => '\core\event\user_enrolment_created', 'callback' => '\block_ltqgrading\observer::participant_changed'],
    ['eventname' => '\core\event\user_enrolment_updated', 'callback' => '\block_ltqgrading\observer::participant_changed'],
    ['eventname' => '\core\event\user_enrolment_deleted', 'callback' => '\block_ltqgrading\observer::participant_changed'],
    ['eventname' => '\core\event\role_assigned', 'callback' => '\block_ltqgrading\observer::participant_changed'],
    ['eventname' => '\core\event\role_unassigned', 'callback' => '\block_ltqgrading\observer::participant_changed'],
    ['eventname' => '\core\event\group_member_added', 'callback' => '\block_ltqgrading\observer::participant_changed'],
    ['eventname' => '\core\event\group_member_removed', 'callback' => '\block_ltqgrading\observer::participant_changed'],
    ['eventname' => '\core\event\user_deleted', 'callback' => '\block_ltqgrading\observer::user_deleted'],
    ['eventname' => '\core\event\user_updated', 'callback' => '\block_ltqgrading\observer::user_updated'],
    // Rights and groups without a single person concerned: the course, or all entries above the course level.
    ['eventname' => '\core\event\capability_assigned', 'callback' => '\block_ltqgrading\observer::access_changed'],
    ['eventname' => '\core\event\capability_unassigned', 'callback' => '\block_ltqgrading\observer::access_changed'],
    ['eventname' => '\core\event\group_deleted', 'callback' => '\block_ltqgrading\observer::access_changed'],
    ['eventname' => '\core\event\grouping_group_assigned', 'callback' => '\block_ltqgrading\observer::access_changed'],
    ['eventname' => '\core\event\grouping_group_unassigned', 'callback' => '\block_ltqgrading\observer::access_changed'],
];
