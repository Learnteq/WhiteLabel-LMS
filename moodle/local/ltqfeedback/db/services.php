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
 * External functions of local_ltqfeedback (07, section 6.2: AJAX function without a service).
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqfeedback_get_my_feedback' => [
        'classname' => \local_ltqfeedback\external\get_my_feedback::class,
        'description' => 'Released grades and feedback of the calling person across courses, newest first, with filters for '
            . 'course and period. Returns only the data of the calling person.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqfeedback:view',
        'loginrequired' => true,
        'readonlysession' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
];
