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
 * External functions of local_ltqtemplates (07, section 6.2).
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqtemplates_get_templates' => [
        'classname' => \local_ltqtemplates\external\get_templates::class,
        'description' => 'Released course templates that the current person can use in a course category.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqtemplates:use',
        'loginrequired' => true,
    ],
    'local_ltqtemplates_create_course' => [
        'classname' => \local_ltqtemplates\external\create_course::class,
        'description' => 'Create a course from a released template with the Backup and Restore API of the core, without '
            . 'user data.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqtemplates:use, moodle/course:create',
        'loginrequired' => true,
    ],
    'local_ltqtemplates_publish_template' => [
        'classname' => \local_ltqtemplates\external\publish_template::class,
        'description' => 'Publish a course as a template or as a new version of its template, without user data.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqtemplates:manage, moodle/backup:backupcourse',
        'loginrequired' => true,
    ],
    'local_ltqtemplates_get_job_status' => [
        'classname' => \local_ltqtemplates\external\get_job_status::class,
        'description' => 'State of the creation of a course from a template and the origin of the course.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqtemplates:use',
        'loginrequired' => true,
    ],
];
