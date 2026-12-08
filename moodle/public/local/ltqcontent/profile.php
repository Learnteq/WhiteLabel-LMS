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
 * Create or edit a field profile with a preview of an example response (EP-07, US-E28-004 AK2).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\form\fieldprofile_form;

$id = optional_param('id', 0, PARAM_INT);

admin_externalpage_setup('local_ltqcontent_profiles', '', ['id' => $id], new moodle_url('/local/ltqcontent/profile.php'));
$context = context_system::instance();
require_capability('local/ltqcontent:managefieldprofiles', $context);
$listurl = new moodle_url('/local/ltqcontent/profiles.php');

$profile = $id ? fieldprofile::get($id) : null;
if ($id && !$profile) {
    throw new moodle_exception('error_profilenotfound', 'local_ltqcontent', $listurl);
}
$title = $profile ? get_string('profile_edit', 'local_ltqcontent', format_string($profile->name))
    : get_string('profile_add', 'local_ltqcontent');
$PAGE->set_title($title);
$PAGE->navbar->add($title);

$form = new fieldprofile_form(new moodle_url('/local/ltqcontent/profile.php', ['id' => $id]));
if ($form->is_cancelled()) {
    redirect($listurl);
}
if (!$form->is_submitted()) {
    // Stored values, or for a new profile the fields of the structure; submitted values are never replaced.
    $form->set_data($profile ? fieldprofile_form::from_profile($profile)
        : ['field_title' => 1, 'field_type' => 1, 'field_visible' => 1]);
}
if ($data = $form->get_data()) {
    $saved = fieldprofile::save(fieldprofile_form::to_profile_data($data));
    redirect(
        new moodle_url('/local/ltqcontent/profile.php', ['id' => $saved->id]),
        get_string('profile_saved', 'local_ltqcontent', format_string($saved->name)),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();

if ($profile) {
    $json = json_encode(fieldprofile::example($profile), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
        | JSON_UNESCAPED_UNICODE);
    echo html_writer::start_tag('section', ['class' => 'local-ltqcontent-preview mt-4',
        'aria-labelledby' => 'local-ltqcontent-preview-heading']);
    echo $OUTPUT->heading(get_string('preview_heading', 'local_ltqcontent'), 3, null, 'local-ltqcontent-preview-heading');
    echo html_writer::tag('p', s(get_string('preview_desc', 'local_ltqcontent')));
    echo html_writer::tag('pre', s($json), [
        'class' => 'local-ltqcontent-preview-json border p-3',
        'tabindex' => '0',
        'role' => 'region',
        'aria-label' => get_string('preview_label', 'local_ltqcontent'),
        'data-region' => 'preview',
    ]);
    echo html_writer::end_tag('section');
}
echo $OUTPUT->footer();
