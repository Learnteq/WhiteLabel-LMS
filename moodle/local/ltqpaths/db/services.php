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
 * External functions of local_ltqpaths.
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqpaths_apply_sequence' => [
        'classname' => \local_ltqpaths\external\apply_sequence::class,
        'description' => 'Make the activities of a course a linear learning path: every activity requires the completion '
            . 'of the previous activity with completion tracking.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqpaths:manage, moodle/course:manageactivities',
        'loginrequired' => true,
    ],
];
