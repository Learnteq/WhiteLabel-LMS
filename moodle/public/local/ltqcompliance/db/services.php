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
 * External functions of local_ltqcompliance (07, section 6.2).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqcompliance_get_rules' => [
        'classname' => \local_ltqcompliance\external\get_rules::class,
        'description' => 'List the rules of mandatory trainings with conditions, deadline, cycle and reminders.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqcompliance:managerules',
        'loginrequired' => true,
    ],
    'local_ltqcompliance_save_rule' => [
        'classname' => \local_ltqcompliance\external\save_rule::class,
        'description' => 'Create or change a rule of a mandatory training.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqcompliance:managerules',
        'loginrequired' => true,
    ],
    'local_ltqcompliance_preview_rule' => [
        'classname' => \local_ltqcompliance\external\preview_rule::class,
        'description' => 'Count the persons a rule with the given conditions matches, before it is saved.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqcompliance:managerules',
        'loginrequired' => true,
    ],
    'local_ltqcompliance_get_my_assignments' => [
        'classname' => \local_ltqcompliance\external\get_my_assignments::class,
        'description' => 'Mandatory trainings of the current person with status, deadline and validity.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqcompliance:viewown',
        'loginrequired' => true,
    ],
    'local_ltqcompliance_get_assignments' => [
        'classname' => \local_ltqcompliance\external\get_assignments::class,
        'description' => 'Assignments of all persons, optionally as they were on a key date (asof).',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqcompliance:viewall',
        'loginrequired' => true,
    ],
    'local_ltqcompliance_set_completion' => [
        'classname' => \local_ltqcompliance\external\set_completion::class,
        'description' => 'Record the completion of an assignment manually or from an import.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqcompliance:manageassignments',
        'loginrequired' => true,
    ],
    'local_ltqcompliance_remind_team' => [
        'classname' => \local_ltqcompliance\external\remind_team::class,
        'description' => 'Remind the overdue and soon due members of the own team (team view, US-E11-006).',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqcompliance:viewteam',
        'loginrequired' => true,
    ],
];
