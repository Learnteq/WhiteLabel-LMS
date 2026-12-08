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
 * External functions of local_ltqteamview: only for AJAX with session key (service A, 07 section 6.2), not in the
 * mobile service (QA-TV0.1.0-007).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqteamview_get_team_status' => [
        'classname' => \local_ltqteamview\external\get_team_status::class,
        'description' => 'Completion state and deadline of the duty trainings of the team members of the current line '
            . 'manager, limited to the fields of the approval.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqteamview:view',
        'loginrequired' => true,
    ],
    'local_ltqteamview_get_visibility' => [
        'classname' => \local_ltqteamview\external\get_visibility::class,
        'description' => 'Who sees which learning data of the current person: line managers, kinds of data and roles.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqteamview:viewvisibility',
        'loginrequired' => true,
    ],
];
