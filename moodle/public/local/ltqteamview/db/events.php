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
 * Event observers of local_ltqteamview.
 *
 * New, changed and logged-in accounts queue a derivation of the line manager from the profile field (auth_oauth2
 * triggers user_updated before it saves the profile fields, so the derivation runs in an adhoc task). A suspended
 * account loses its role assignments as line manager at once. Approvals and state changes in the control console
 * queue a notice to the persons whose data line managers see (US-E10-013 AK2). All events exist unchanged in Moodle
 * 5.1, 5.2 and 5.3 (public/lib/classes/event/) and in local_ltqconsole.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_created',
        'callback' => '\local_ltqteamview\local\observer::user_changed',
    ],
    [
        'eventname' => '\core\event\user_updated',
        'callback' => '\local_ltqteamview\local\observer::user_changed',
    ],
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => '\local_ltqteamview\local\observer::user_deleted',
    ],
    [
        'eventname' => '\core\event\user_loggedin',
        'callback' => '\local_ltqteamview\local\observer::user_changed',
    ],
    [
        'eventname' => '\local_ltqconsole\event\approval_recorded',
        'callback' => '\local_ltqteamview\local\observer::console_changed',
    ],
    [
        'eventname' => '\local_ltqconsole\event\approval_revoked',
        'callback' => '\local_ltqteamview\local\observer::console_changed',
    ],
    [
        'eventname' => '\local_ltqconsole\event\feature_state_updated',
        'callback' => '\local_ltqteamview\local\observer::console_changed',
    ],
];
