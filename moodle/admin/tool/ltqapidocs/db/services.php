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
 * External functions of tool_ltqapidocs (07, section 6.2).
 *
 * The keys ltqsince, ltqfeature and ltqpersonaldata are metadata of the suite for the OpenAPI extensions; the core
 * ignores them (see the README).
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'tool_ltqapidocs_get_openapi' => [
        'classname' => \tool_ltqapidocs\external\get_openapi::class,
        'description' => 'OpenAPI 3.1 description of the web services of the suite, generated from the definitions of the core.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'tool/ltqapidocs:view',
        'loginrequired' => true,
        'ltqsince' => '0.1.0',
        'ltqfeature' => 'tool_ltqapidocs',
        'ltqpersonaldata' => false,
    ],
];
