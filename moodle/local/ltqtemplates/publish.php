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
 * Publish a course as a template or as a new version of its template (US-E05-002).
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqtemplates\local\access;
use local_ltqtemplates\local\publisher;
use local_ltqtemplates\local\repository;

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course, false);
$context = context_course::instance($course->id);

$url = new moodle_url('/local/ltqtemplates/publish.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('publishastemplate', 'local_ltqtemplates'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
$PAGE->add_body_class('local-ltqtemplates-page');

// Rights (US-E05-002 AK4): persons without the capability get the permission message of the core.
access::require_publish($course);

$template = repository::get_by_course((int) $course->id);
if ($template && !access::can_manage_template($template)) {
    $template = null;
}
if ($template) {
    // Refuse before the form is filled in: a released template is changed by those responsible for its categories.
    access::require_change($template);
}
$releases = $template ? repository::categories((int) $template->id) : [];
$form = new \local_ltqtemplates\form\template_form($url, [
    'mode' => 'publish',
    'template' => $template,
    'currentcategories' => array_keys($releases),
    'lockedcontent' => publisher::locked_content_settings(),
]);

$draftid = file_get_submitted_draft_itemid('preview');
file_prepare_draft_area(
    $draftid,
    context_system::instance()->id,
    repository::COMPONENT,
    repository::AREA_PREVIEW,
    $template->id ?? null,
    publisher::preview_options()
);
if ($template) {
    $form->set_data([
        'id' => $course->id,
        'name' => $template->name,
        'description' => $template->description,
        'previewalt' => $template->previewalt,
        'previewdecorative' => $template->previewalt === null ? 1 : 0,
        'categoryids' => array_keys($releases),
        'includesub' => $releases ? (int) reset($releases)->includesub : 1,
        'status' => $template->status === repository::PUBLISHED && access::can_release_all(array_keys($releases))
            ? repository::PUBLISHED : repository::DRAFT,
        'preview' => $draftid,
    ]);
} else {
    $form->set_data([
        'id' => $course->id,
        'name' => $course->fullname,
        'description' => html_to_text(
            format_text($course->summary, $course->summaryformat, ['context' => $context]),
            0,
            false
        ),
        // The category of the course is preselected when the person may release for it; otherwise a draft.
        'categoryids' => access::can_release_to((int) $course->category) ? [(int) $course->category] : [],
        'status' => access::can_release_to((int) $course->category) ? repository::PUBLISHED : repository::DRAFT,
        'preview' => $draftid,
    ]);
}

$courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
if ($form->is_cancelled()) {
    redirect($courseurl);
}
if ($data = $form->get_data()) {
    $data->templateid = $template->id ?? 0;
    $saved = publisher::publish($course, $data, (int) $data->preview);
    $message = get_string('published', 'local_ltqtemplates', (object) [
        'name' => format_string($saved->name, true, ['context' => context_system::instance()]),
        'version' => (int) $saved->currentversion,
    ]);
    redirect($courseurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('publishastemplate', 'local_ltqtemplates'), 2);
echo html_writer::tag('p', get_string('publishintro', 'local_ltqtemplates'));
echo html_writer::start_div('local-ltqtemplates', ['id' => 'local-ltqtemplates-publish']);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
