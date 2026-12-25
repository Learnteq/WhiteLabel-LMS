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
 * External functions and the service of local_ltqcontent (07, section 6).
 *
 * The service ltq_integration is off after installation. The administration enables it, creates the service user
 * with a token and assigns a field profile (EP-07).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The key ltqfeature is metadata of the suite for the OpenAPI document of tool_ltqapidocs.
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqcontent_get_course_structure' => [
        'classname' => \local_ltqcontent\external\get_course_structure::class,
        'description' => 'Sections and activities of a course with metadata and competency identifiers, filtered by '
            . 'the field profile of the caller.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqcontent:read',
        'loginrequired' => true,
        'ltqfeature' => 'local_ltqcontent:contentapi',
    ],
    'local_ltqcontent_get_content_text' => [
        'classname' => \local_ltqcontent\external\get_content_text::class,
        'description' => 'Plain text of the activities of a course, filtered by the field profile of the caller.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqcontent:read',
        'loginrequired' => true,
        'ltqfeature' => 'local_ltqcontent:contentapi',
    ],
    'local_ltqcontent_get_metadata' => [
        'classname' => \local_ltqcontent\external\get_metadata::class,
        'description' => 'Metadata and origin of a course or an activity.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqcontent:read',
        'loginrequired' => true,
        'ltqfeature' => 'local_ltqcontent:contentapi',
    ],
    'local_ltqcontent_set_metadata' => [
        'classname' => \local_ltqcontent\external\set_metadata::class,
        'description' => 'Change the metadata and origin of a course or an activity.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqcontent:editmetadata',
        'loginrequired' => true,
        'ltqfeature' => 'local_ltqcontent:metadata',
    ],
    'local_ltqcontent_save_fieldprofile' => [
        'classname' => \local_ltqcontent\external\save_fieldprofile::class,
        'description' => 'Create or change a field profile of the content interface.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqcontent:managefieldprofiles',
        'loginrequired' => true,
        'ltqfeature' => 'local_ltqcontent:contentapi',
    ],
];

$services = [
    'ltq_integration' => [
        'functions' => [
            'local_ltqcontent_get_course_structure',
            'local_ltqcontent_get_content_text',
            'local_ltqcontent_get_metadata',
            'local_ltqcontent_set_metadata',
        ],
        'shortname' => 'ltq_integration',
        'restrictedusers' => 1,
        'enabled' => 0,
        'downloadfiles' => 0,
        'uploadfiles' => 0,
    ],
];
