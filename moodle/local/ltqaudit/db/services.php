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
 * External functions of local_ltqaudit (07, section 6.2). The security log has no writing function (US-E19-010 AK2).
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqaudit_get_security_log' => [
        'classname' => \local_ltqaudit\external\get_security_log::class,
        'description' => 'Read the security log with filters, pages and an incremental download from an id.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqaudit:viewsecuritylog',
        'loginrequired' => true,
    ],
];
