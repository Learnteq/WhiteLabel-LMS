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
 * Edit the description, preview image, categories and status of a template without creating a version (US-E05-002).
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqtemplates\local\access;
use local_ltqtemplates\local\compat;
use local_ltqtemplates\local\publisher;
use local_ltqtemplates\local\repository;

$id = required_param('id', PARAM_INT);

require_login(null, false);
$system = context_system::instance();
$url = new moodle_url('/local/ltqtemplates/edit.php', ['id' => $id]);
$libraryurl = new moodle_url('/local/ltqtemplates/index.php');
$PAGE->set_url($url);
$PAGE->set_context($system);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('edittemplate', 'local_ltqtemplates', ''));
$PAGE->set_heading(get_string('library', 'local_ltqtemplates'));
$PAGE->add_body_class('local-ltqtemplates-page');

access::require_library();
$template = repository::get($id);
if (!access::can_manage_template($template)) {
    throw new required_capability_exception($system, access::CAP_MANAGE, 'nopermissions', '');
}
$PAGE->navbar->add(get_string('library', 'local_ltqtemplates'), $libraryurl);
$PAGE->navbar->add(format_string($template->name, true, ['context' => $system]));

$releases = repository::categories((int) $template->id);
$form = new \local_ltqtemplates\form\template_form($url, [
    'mode' => 'edit',
    'template' => $template,
    'currentcategories' => array_keys($releases),
]);
$draftid = file_get_submitted_draft_itemid('preview');
file_prepare_draft_area(
    $draftid,
    $system->id,
    repository::COMPONENT,
    repository::AREA_PREVIEW,
    $template->id,
    publisher::preview_options()
);
$form->set_data([
    'id' => $template->id,
    'name' => $template->name,
    'description' => $template->description,
    'previewalt' => $template->previewalt,
    'previewdecorative' => $template->previewalt === null ? 1 : 0,
    'categoryids' => array_keys($releases),
    'includesub' => $releases ? (int) reset($releases)->includesub : 1,
    'status' => $template->status,
    'preview' => $draftid,
]);

if ($form->is_cancelled()) {
    redirect($libraryurl);
}
if ($data = $form->get_data()) {
    $status = (string) $data->status;
    if ($status === repository::PUBLISHED && empty($template->currentversion)) {
        throw new moodle_exception('noversion', 'local_ltqtemplates');
    }
    $categoryids = array_map('intval', (array) ($data->categoryids ?? []));
    access::require_change($template);
    // Releasing needs the right in every added, removed or released category (QA-T0.1.0-001).
    access::require_release_change(array_keys($releases), $categoryids, $status);
    $template->name = core_text::substr(trim($data->name), 0, 255);
    $template->description = (string) $data->description;
    $template->descriptionformat = FORMAT_PLAIN;
    $template->previewalt = !empty($data->previewdecorative) || trim((string) $data->previewalt) === ''
        ? null : core_text::substr(trim($data->previewalt), 0, 255);
    $template->usermodified = (int) $USER->id;
    $template->timemodified = compat::now();
    $DB->update_record(repository::TPL, $template);
    repository::set_categories((int) $template->id, $categoryids, !empty($data->includesub));
    publisher::save_preview((int) $data->preview, (int) $template->id);
    repository::set_status($template, $status);
    redirect($libraryurl, get_string('saved', 'local_ltqtemplates', format_string(
        $template->name,
        true,
        ['context' => $system]
    )), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('edittemplate', 'local_ltqtemplates', format_string(
    $template->name,
    true,
    ['context' => $system]
)), 2);
echo html_writer::start_div('local-ltqtemplates', ['id' => 'local-ltqtemplates-edit']);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
