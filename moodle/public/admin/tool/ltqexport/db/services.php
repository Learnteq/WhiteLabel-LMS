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
 * External functions of tool_ltqexport (07, section 6.2).
 *
 * The key ltqfeature is metadata of the suite for the OpenAPI document of tool_ltqapidocs: both functions check this
 * feature key and answer with the error code featuredisabled when it is off. The core ignores the key.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'tool_ltqexport_start_job' => [
        'classname' => \tool_ltqexport\external\start_job::class,
        'description' => 'Start an export of courses as standard course backups (.mbz), by category or by a list of courses.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'tool/ltqexport:export',
        'loginrequired' => true,
        'ltqfeature' => 'tool_ltqexport',
    ],
    'tool_ltqexport_get_jobs' => [
        'classname' => \tool_ltqexport\external\get_jobs::class,
        'description' => 'Status, progress and package of the export jobs of the current person.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'tool/ltqexport:export',
        'loginrequired' => true,
        'ltqfeature' => 'tool_ltqexport',
    ],
];
