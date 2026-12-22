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
 * Library functions of local_ltqbuilder.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Serve the media of builder pages.
 *
 * File area media is the working area of the editor and is served to people who may edit the page only. File area
 * revisionmedia holds the immutable copies that revisions show (path /contenthash/), served to people who may edit
 * the page, to the holder of a valid preview token for the copies of the previewed revision, and to everybody who
 * may see the published page for the copies the published revision shows.
 *
 * @param stdClass $course Course.
 * @param stdClass|null $cm Course module.
 * @param context $context Context.
 * @param string $filearea File area.
 * @param array $args Remaining path: page id, for revisionmedia the content hash, and the file name.
 * @param bool $forcedownload Whether to force the download.
 * @param array $options Options.
 * @return bool False if the file is not served.
 */
function local_ltqbuilder_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    $areas = [\local_ltqbuilder\local\media::FILEAREA, \local_ltqbuilder\local\media::REVISIONAREA];
    if (!in_array($filearea, $areas, true) || count($args) < 2) {
        return false;
    }
    $pageid = (int) array_shift($args);
    $filename = (string) array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $page = \local_ltqbuilder\persistent\page::get_record(['id' => $pageid, 'contextid' => $context->id]);
    if (!$page) {
        return false;
    }
    $caneditnow = isloggedin() && !isguestuser() && has_capability('local/ltqbuilder:edit', $context);
    if ($filearea === \local_ltqbuilder\local\media::FILEAREA) {
        $allowed = $caneditnow;
    } else {
        $key = trim($filepath, '/') . '/' . $filename;
        $token = optional_param('ltqtoken', '', PARAM_RAW);
        $allowed = false;
        if ($token !== '') {
            $payload = \local_ltqbuilder\local\preview_token::verify($token);
            if (\local_ltqbuilder\local\preview_token::authorise($payload, $page)) {
                if (isset($payload['draft'])) {
                    // Live preview of an unsaved document: only copies the document references.
                    $draft = \local_ltqbuilder\local\preview_document::load($payload);
                    $allowed = $draft !== null && in_array($key, \local_ltqbuilder\local\media::references($draft), true);
                } else {
                    $revision = \local_ltqbuilder\persistent\revision::get_record(['id' => $payload['revision'],
                        'pageid' => $pageid]);
                    $allowed = $revision
                        && in_array($key, \local_ltqbuilder\local\render\page_html::referenced_files($revision), true);
                }
            }
        } else if ($caneditnow) {
            $allowed = true;
        } else if (
            \local_ltqbuilder\local\feature::enabled($context)
                && \local_ltqbuilder\local\render\page_html::can_view($page)
        ) {
            $published = \local_ltqbuilder\local\page_manager::get_published($page);
            $allowed = $published !== null
                && in_array($key, \local_ltqbuilder\local\render\page_html::referenced_files($published), true);
        }
    }
    if (!$allowed) {
        return false;
    }
    if (($token ?? '') !== '') {
        // A preview is visible for a few minutes to one person; shared caches must not keep its files (core marks
        // responses without a session as public).
        $options['cacheability'] = 'private';
    }
    $file = get_file_storage()->get_file($context->id, 'local_ltqbuilder', $filearea, $pageid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, DAYSECS, 0, false, $options);
}
