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
 * Callbacks of local_ltqtemplates for the core.
 *
 * The names and signatures of these callbacks are the same in Moodle 5.1, 5.2 and 5.3
 * (public/lib/classes/navigation/settings_navigation.php, public/lib/filelib.php). The work is done in classes of the
 * plugin.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ltqtemplates\local\access;
use local_ltqtemplates\local\repository;

/**
 * Add "Publish as template" to the course administration (US-E05-002 AK1). Persons without the capability do not see
 * the action (AK4).
 *
 * @param navigation_node $navigation Course administration node.
 * @param stdClass $course Course.
 * @param context $context Course context.
 * @return void
 */
function local_ltqtemplates_extend_navigation_course($navigation, $course, $context) {
    try {
        if (!access::can_publish($course)) {
            return;
        }
        $navigation->add(
            get_string('publishastemplate', 'local_ltqtemplates'),
            new moodle_url('/local/ltqtemplates/publish.php', ['id' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_ltqtemplates_publish',
            new pix_icon('i/backup', '')
        );
    } catch (\Throwable $e) {
        debugging('local_ltqtemplates: course navigation failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}

/**
 * Add "Create course from template" to the administration of a course category (US-E05-001 AK1), when the person can
 * create courses there and at least one template is released for the category.
 *
 * @param navigation_node $navigation Category administration node.
 * @param context_coursecat $context Category context.
 * @return void
 */
function local_ltqtemplates_extend_navigation_category_settings($navigation, $context) {
    try {
        if (!has_capability(access::CAP_USE, $context) || !has_capability('moodle/course:create', $context)) {
            return;
        }
        if (!access::available_templates((int) $context->instanceid)) {
            return;
        }
        $navigation->add(
            get_string('createfromtemplate', 'local_ltqtemplates'),
            new moodle_url('/local/ltqtemplates/create.php', ['category' => $context->instanceid]),
            navigation_node::TYPE_SETTING,
            null,
            'local_ltqtemplates_create',
            new pix_icon('i/course', '')
        );
    } catch (\Throwable $e) {
        debugging('local_ltqtemplates: category navigation failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}

/**
 * Serve the preview images of templates to the persons who can use the template (released for one of their target
 * categories) or maintain it (QA-T0.1.0-005). Guests, drafts and templates of other categories get no image. The backup
 * files of the versions are never served.
 *
 * @param stdClass $course Course (site).
 * @param stdClass|null $cm Course module (unused).
 * @param context $context Context of the file.
 * @param string $filearea File area.
 * @param array $args Item id, path and file name.
 * @param bool $forcedownload Whether to force the download.
 * @param array $options Further options.
 * @return bool False if the file was not found.
 */
function local_ltqtemplates_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_SYSTEM || $filearea !== repository::AREA_PREVIEW) {
        return false;
    }
    require_login(null, false);
    $itemid = (int) array_shift($args);
    if (!access::can_view_preview($itemid)) {
        return false;
    }
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file(
        $context->id,
        repository::COMPONENT,
        repository::AREA_PREVIEW,
        $itemid,
        $filepath,
        $filename
    );
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, DAYSECS, 0, $forcedownload, $options);
}
