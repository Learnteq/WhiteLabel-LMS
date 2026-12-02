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
 * Callbacks of tool_ltqexport: delivery of the packages and the link in the navigation of a category.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Deliver the package of an export job (file area export, system context). Only the person who started the job, with
 * the right in its categories, while the package is available (07, section 9.3).
 *
 * @param stdClass $course Course, the front page.
 * @param stdClass|null $cm Course module, unused.
 * @param context $context Context of the file.
 * @param string $filearea File area.
 * @param array $args Item id and file name.
 * @param bool $forcedownload Whether the download is forced.
 * @param array $options Options of the file delivery.
 * @return bool False if the file is not served.
 */
function tool_ltqexport_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $USER;
    if ($context->contextlevel != CONTEXT_SYSTEM || $filearea !== \tool_ltqexport\local\job::AREA_EXPORT) {
        return false;
    }
    require_login(null, false);
    $jobid = (int) array_shift($args);
    [$job, $file] = \tool_ltqexport\local\download::find($jobid, (int) $USER->id);
    if (!$job || $file->get_filename() !== (string) end($args)) {
        send_file_not_found();
    }
    \tool_ltqexport\local\download::send($job, $file, $options);
    die;
}

/**
 * Add the export to the settings navigation of a category for people with the right there.
 *
 * @param navigation_node $navigation Settings node of the category.
 * @param context_coursecat $context Context of the category.
 * @return void
 */
function tool_ltqexport_extend_navigation_category_settings(navigation_node $navigation, context_coursecat $context) {
    if (!\tool_ltqexport\local\compat::feature_enabled() || !\tool_ltqexport\local\access::can_export($context)) {
        return;
    }
    $navigation->add(
        get_string('pluginname', 'tool_ltqexport'),
        new moodle_url('/admin/tool/ltqexport/index.php', ['categoryid' => $context->instanceid]),
        navigation_node::TYPE_SETTING,
        null,
        'tool_ltqexport',
        new pix_icon('i/export', '')
    );
}
