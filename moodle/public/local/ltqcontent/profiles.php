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
 * Field profiles of the content interface: list and deletion (EP-07, US-E28-004).
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqcontent\api\fieldprofile;

$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

admin_externalpage_setup('local_ltqcontent_profiles');
$context = context_system::instance();
require_capability('local/ltqcontent:managefieldprofiles', $context);
$baseurl = new moodle_url('/local/ltqcontent/profiles.php');

if ($delete) {
    $profile = fieldprofile::get($delete);
    if (!$profile) {
        redirect($baseurl);
    }
    if ($confirm && confirm_sesskey()) {
        fieldprofile::delete((int) $profile->id);
        redirect(
            $baseurl,
            get_string('profile_deleted', 'local_ltqcontent', format_string($profile->name)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('profile_delete', 'local_ltqcontent'));
    if (!empty($profile->isdefault)) {
        echo $OUTPUT->notification(get_string('error_deletedefault', 'local_ltqcontent'), 'error', false);
        echo $OUTPUT->continue_button($baseurl);
    } else {
        echo $OUTPUT->confirm(
            get_string('profile_deleteconfirm', 'local_ltqcontent', format_string($profile->name)),
            new moodle_url($baseurl, ['delete' => $profile->id, 'confirm' => 1, 'sesskey' => sesskey()]),
            $baseurl
        );
    }
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('profilespage', 'local_ltqcontent'));
echo html_writer::tag('p', s(get_string('profilespage_desc', 'local_ltqcontent')));
echo html_writer::div($OUTPUT->single_button(
    new moodle_url('/local/ltqcontent/profile.php'),
    get_string('profile_add', 'local_ltqcontent'),
    'get',
    ['type' => \core\output\single_button::BUTTON_PRIMARY]
), 'mb-3');

$table = new html_table();
$table->caption = get_string('profilespage', 'local_ltqcontent');
$table->captionhide = true;
$table->head = [
    get_string('profile_name', 'local_ltqcontent'),
    get_string('profile_shortname', 'local_ltqcontent'),
    get_string('profile_fields', 'local_ltqcontent'),
    get_string('profile_assignments', 'local_ltqcontent'),
    get_string('actions'),
];
$table->attributes['class'] = 'generaltable local-ltqcontent-profiles';
foreach (fieldprofile::get_all() as $profile) {
    $name = format_string($profile->name);
    if (!empty($profile->isdefault)) {
        $name .= ' ' . html_writer::span(
            get_string('profile_defaultbadge', 'local_ltqcontent'),
            'local-ltqcontent-defaultprofile'
        );
    }
    $fields = array_map([fieldprofile::class, 'field_name'], fieldprofile::get_fields($profile));
    $assignments = fieldprofile::get_assignments((int) $profile->id);
    $assigned = get_string('profile_assignmentcount', 'local_ltqcontent', (object) [
        'services' => count($assignments['services']),
        'users' => count($assignments['users']),
        'components' => count($assignments['components']),
    ]);
    // The visible word starts the accessible name, the name of the profile follows for screen readers.
    $hidden = html_writer::span(
        ' ' . get_string('profile_hiddenlabel', 'local_ltqcontent', format_string($profile->name)),
        'visually-hidden'
    );
    $actions = html_writer::link(
        new moodle_url('/local/ltqcontent/profile.php', ['id' => $profile->id]),
        get_string('edit') . $hidden
    );
    if (empty($profile->isdefault)) {
        $actions .= ' ' . html_writer::link(
            new moodle_url($baseurl, ['delete' => $profile->id]),
            get_string('delete') . $hidden,
            ['class' => 'ms-2']
        );
    }
    $cells = [
        $name,
        s($profile->shortname),
        $fields ? s(implode(', ', $fields)) : get_string('profile_nofields', 'local_ltqcontent'),
        $assigned,
        $actions,
    ];
    $row = new html_table_row();
    foreach ($cells as $index => $content) {
        // The label repeats the column heading when the table is stacked on narrow screens.
        $cell = new html_table_cell($content);
        $cell->attributes['data-label'] = $table->head[$index];
        $row->cells[] = $cell;
    }
    $table->data[] = $row;
}
echo html_writer::table($table);
echo $OUTPUT->footer();
