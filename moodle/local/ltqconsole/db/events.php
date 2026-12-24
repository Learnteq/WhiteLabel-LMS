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
 * Event observers of local_ltqconsole.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        // A switched feature key changes which pages the administration has: the index of the search starts anew.
        'eventname' => '\local_ltqconsole\event\feature_state_updated',
        'callback' => '\local_ltqconsole\observer::feature_state_updated',
    ],
    [
        'eventname' => '\core\event\course_deleted',
        'callback' => '\local_ltqconsole\observer::context_deleted',
    ],
    [
        'eventname' => '\core\event\course_category_deleted',
        'callback' => '\local_ltqconsole\observer::context_deleted',
    ],
];
