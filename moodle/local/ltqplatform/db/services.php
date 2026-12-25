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
 * External functions of local_ltqplatform (07, section 6.2): only for the interface of the instance (AJAX).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The key ltqfeature is metadata of the suite for the OpenAPI document of tool_ltqapidocs.
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqplatform_get_limit_status' => [
        'classname' => \local_ltqplatform\external\get_limit_status::class,
        'description' => 'Usage of the package limits and the reached warning levels.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqplatform:viewlimits',
        'loginrequired' => true,
        'ltqfeature' => 'local_ltqplatform:limits',
    ],
    'local_ltqplatform_request_exam_capacity' => [
        'classname' => \local_ltqplatform\external\request_exam_capacity::class,
        'description' => 'Register the exam date of a quiz with the capacity planner of the platform.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqplatform:reserveexam',
        'loginrequired' => true,
        'ltqfeature' => 'local_ltqplatform:examreservation',
    ],
];
