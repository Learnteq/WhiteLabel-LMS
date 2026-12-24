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
 * Web service functions of local_ltqconsole.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqconsole_get_features' => [
        'classname' => \local_ltqconsole\external\get_features::class,
        'description' => 'List declared features with their state in a system, category or course context.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqconsole:view',
    ],
    'local_ltqconsole_search_settings' => [
        'classname' => \local_ltqconsole\external\search_settings::class,
        'description' => 'Search the settings and pages of the site administration and the feature keys.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqconsole:view',
    ],
    'local_ltqconsole_set_feature_state' => [
        'classname' => \local_ltqconsole\external\set_feature_state::class,
        'description' => 'Switch a feature on or off in a context or let it inherit.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqconsole:manageflags',
    ],
    'local_ltqconsole_record_approval' => [
        'classname' => \local_ltqconsole\external\record_approval::class,
        'description' => 'Record a documented approval for a feature with personal evaluations.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqconsole:approve',
    ],
    'local_ltqconsole_revoke_approval' => [
        'classname' => \local_ltqconsole\external\revoke_approval::class,
        'description' => 'Revoke a documented approval.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqconsole:approve',
    ],
];
