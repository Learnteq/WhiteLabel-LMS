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
 * External functions of local_ltqassessment (07, section 6.2: AJAX function without a service).
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The key ltqfeature is metadata of the suite for the OpenAPI document of tool_ltqapidocs.
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqassessment_apply_gradescheme' => [
        'classname' => \local_ltqassessment\external\apply_gradescheme::class,
        'description' => 'Check a grade scheme of a course and show its preview; with confirm the scheme is written to the '
            . 'gradebook through the grades API of the core.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqassessment:managegradescheme, moodle/grade:manage',
        'loginrequired' => true,
        'ltqfeature' => 'local_ltqassessment:gradescheme',
    ],
];
