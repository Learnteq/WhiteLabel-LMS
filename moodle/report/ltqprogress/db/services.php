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
 * External functions of report_ltqprogress.
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'report_ltqprogress_get_course_progress' => [
        'classname' => \report_ltqprogress\external\get_course_progress::class,
        'description' => 'Progress of the participants of a course: completion rate, number of open submissions, last '
            . 'access to the course and whether a participant counts as inactive.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'report/ltqprogress:view, moodle/course:viewparticipants',
        'loginrequired' => true,
    ],
];
