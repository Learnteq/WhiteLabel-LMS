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
 * Log of the preset runs and details of one run.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\settings_index;
use tool_ltqpresets\output\ui;

$runid = optional_param('run', 0, PARAM_INT);
$focus = optional_param('focus', 0, PARAM_BOOL);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;

$url = new moodle_url('/admin/tool/ltqpresets/log.php', $runid ? ['run' => $runid] : []);
admin_externalpage_setup('tool_ltqpresets', '', null, $url);

$title = get_string('log', 'tool_ltqpresets');
$PAGE->set_title($title);
$PAGE->set_heading(get_string('pluginname', 'tool_ltqpresets'));
$PAGE->navbar->add($title, new moodle_url('/admin/tool/ltqpresets/log.php'));

if ($runid) {
    $run = $DB->get_record('tool_ltqpresets_run', ['id' => $runid], '*', MUST_EXIST);
    $runtitle = get_string('run_title', 'tool_ltqpresets', userdate($run->timecreated));
    $PAGE->navbar->add($runtitle);
    $changes = $DB->get_records('tool_ltqpresets_change', ['runid' => $run->id], 'sortorder');

    echo $OUTPUT->header();
    echo $OUTPUT->heading($runtitle);
    echo ui::focus_heading(get_string('run_summary', 'tool_ltqpresets'));
    if ($focus) {
        ui::require_focus();
    }
    $summary = json_decode((string) $run->summary);
    $details = [
        get_string('col_action', 'tool_ltqpresets') => get_string('action_' . $run->action, 'tool_ltqpresets'),
        get_string('col_preset', 'tool_ltqpresets') => s(($run->presetname ?: $run->presetid) . ' (' . $run->presetid . ')'),
        get_string('col_version', 'tool_ltqpresets') => s((string) $run->presetversion),
        get_string('col_status', 'tool_ltqpresets') => get_string('runstatus_' . $run->status, 'tool_ltqpresets'),
        get_string('col_startedby', 'tool_ltqpresets') => s(ui::started_by($run)),
        get_string('col_changes', 'tool_ltqpresets') => (int) $run->changecount,
        get_string('col_skipped', 'tool_ltqpresets') => (int) $run->skippedcount,
        get_string('col_uuid', 'tool_ltqpresets') => html_writer::tag('code', s($run->uuid)),
        get_string('col_sha256', 'tool_ltqpresets') => html_writer::tag(
            'code',
            s((string) $run->sha256),
            ['class' => 'text-break']
        ),
    ];
    if ($summary instanceof stdClass && isset($summary->error) && is_string($summary->error)) {
        $details[get_string('col_error', 'tool_ltqpresets')] = s($summary->error);
    }
    $list = '';
    foreach ($details as $term => $value) {
        $list .= html_writer::tag('dt', $term, ['class' => 'col-sm-3']) . html_writer::tag(
            'dd',
            (string) $value,
            ['class' => 'col-sm-9']
        );
    }
    echo html_writer::tag('dl', $list, ['class' => 'row']);
    if ($changes) {
        echo ui::changes_table($changes, new settings_index());
    } else {
        echo html_writer::tag('p', get_string('run_nochanges', 'tool_ltqpresets'));
    }
    $buttons = '';
    if (engine::get_preset_file((int) $run->id) !== null) {
        $buttons .= $OUTPUT->single_button(
            new moodle_url('/admin/tool/ltqpresets/export.php', ['run' => $run->id, 'sesskey' => sesskey()]),
            get_string('run_presetfile', 'tool_ltqpresets'),
            'get'
        );
    }
    $undoable = engine::get_undoable_run();
    if ($undoable && (int) $undoable->id === (int) $run->id) {
        $buttons .= $OUTPUT->single_button(
            new moodle_url('/admin/tool/ltqpresets/undo.php'),
            get_string('undo', 'tool_ltqpresets'),
            'get'
        );
    }
    $buttons .= $OUTPUT->single_button(
        new moodle_url('/admin/tool/ltqpresets/log.php'),
        get_string('backtolog', 'tool_ltqpresets'),
        'get'
    );
    echo html_writer::div($buttons, 'd-flex flex-wrap gap-2');
    echo $OUTPUT->footer();
    exit;
}

$total = $DB->count_records('tool_ltqpresets_run');
$runs = $DB->get_records('tool_ltqpresets_run', null, 'timecreated DESC, id DESC', '*', $page * $perpage, $perpage);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string('log_intro', 'tool_ltqpresets'));
if ($runs) {
    echo ui::runs_table($runs);
    echo $OUTPUT->paging_bar($total, $page, $perpage, new moodle_url('/admin/tool/ltqpresets/log.php'));
} else {
    echo html_writer::tag('p', get_string('log_empty', 'tool_ltqpresets'));
}
echo $OUTPUT->single_button(
    new moodle_url('/admin/tool/ltqpresets/index.php'),
    get_string('backtopresets', 'tool_ltqpresets'),
    'get'
);
echo $OUTPUT->footer();
