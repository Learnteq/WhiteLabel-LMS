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
 * External functions of local_ltqa11y (07, section 6.2).
 *
 * local_ltqa11y_submit_report needs no login (A-5.D07) and is protected like the form: signed form token with time
 * check, honeypot, optional arithmetic task and rate limit per network address and per site.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqa11y_submit_report' => [
        'classname' => \local_ltqa11y\external\submit_report::class,
        'description' => 'Report a barrier on a page of this site, also without an account. Returns the reference number.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => false,
    ],
    'local_ltqa11y_update_report' => [
        'classname' => \local_ltqa11y\external\update_report::class,
        'description' => 'Change the status of a report of a barrier and answer the reporting person.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqa11y:managereports',
        'loginrequired' => true,
    ],
];
