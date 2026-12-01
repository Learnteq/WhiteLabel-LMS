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
 * Web service functions of local_ltqbuilder (AJAX only, Phase 5 data model, section 6.2).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ltqbuilder_get_block_types' => [
        'classname' => \local_ltqbuilder\external\get_block_types::class,
        'description' => 'List the registered block types with name, category and properties schema.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_get_page' => [
        'classname' => \local_ltqbuilder\external\get_page::class,
        'description' => 'Load a builder page with its latest document, status and lock.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_acquire_lock' => [
        'classname' => \local_ltqbuilder\external\acquire_lock::class,
        'description' => 'Acquire or extend the edit lock of a page, or take it over with local/ltqbuilder:managepages.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_release_lock' => [
        'classname' => \local_ltqbuilder\external\release_lock::class,
        'description' => 'Release the edit lock of a page.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_save_draft' => [
        'classname' => \local_ltqbuilder\external\save_draft::class,
        'description' => 'Validate a page document and save it as a new draft revision. Requires the edit lock.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_check_page' => [
        'classname' => \local_ltqbuilder\external\check_page::class,
        'description' => 'Run the accessibility checks on the latest revision or on an unsaved document of the editor.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_publish_page' => [
        'classname' => \local_ltqbuilder\external\publish_page::class,
        'description' => 'Publish the latest revision of a page if the accessibility checks pass.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:publish',
    ],
    'local_ltqbuilder_restore_revision' => [
        'classname' => \local_ltqbuilder\external\restore_revision::class,
        'description' => 'Restore a revision as a new draft revision.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:publish',
    ],
    'local_ltqbuilder_get_preview_url' => [
        'classname' => \local_ltqbuilder\external\get_preview_url::class,
        'description' => 'Create a short-lived preview address for a revision or an unsaved document, bound to page and user.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_get_revisions' => [
        'classname' => \local_ltqbuilder\external\get_revisions::class,
        'description' => 'List the revisions of a page with time, person and status.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_compare_revisions' => [
        'classname' => \local_ltqbuilder\external\compare_revisions::class,
        'description' => 'Compare two revisions of a page on block level.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
    'local_ltqbuilder_get_media' => [
        'classname' => \local_ltqbuilder\external\get_media::class,
        'description' => 'List the files of the working area of a page for the media selection.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/ltqbuilder:edit',
    ],
];
