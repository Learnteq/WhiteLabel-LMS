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
 * Overview of the configuration presets: list, import, export, comparison, log and undo.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use tool_ltqpresets\local\compat;
use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\repository;
use tool_ltqpresets\output\ui;

admin_externalpage_setup('tool_ltqpresets');

$title = get_string('pluginname', 'tool_ltqpresets');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string('intro', 'tool_ltqpresets'));
if (!compat::has_console()) {
    echo $OUTPUT->notification(
        get_string('consolemissing_notice', 'tool_ltqpresets'),
        \core\output\notification::NOTIFY_INFO,
        false
    );
}

$actions = [
    html_writer::link(
        new moodle_url('/admin/tool/ltqpresets/import.php'),
        get_string('import', 'tool_ltqpresets'),
        ['class' => 'btn btn-secondary']
    ),
    html_writer::link(
        new moodle_url('/admin/tool/ltqpresets/export.php', ['sesskey' => sesskey()]),
        get_string('exportcurrent', 'tool_ltqpresets'),
        ['class' => 'btn btn-secondary']
    ),
    html_writer::link(
        new moodle_url('/admin/tool/ltqpresets/compare.php'),
        get_string('compare', 'tool_ltqpresets'),
        ['class' => 'btn btn-secondary']
    ),
    html_writer::link(
        new moodle_url('/admin/tool/ltqpresets/log.php'),
        get_string('log', 'tool_ltqpresets'),
        ['class' => 'btn btn-secondary']
    ),
];
echo html_writer::tag(
    'nav',
    html_writer::alist($actions, ['class' => 'list-inline d-flex flex-wrap gap-2 ps-0']),
    ['aria-label' => get_string('actions_label', 'tool_ltqpresets')]
);
echo html_writer::tag('p', get_string('nosecrets', 'tool_ltqpresets'), ['class' => 'small']);

echo $OUTPUT->heading(get_string('presets_heading', 'tool_ltqpresets'), 3);
echo ui::presets_table(repository::all());

echo $OUTPUT->heading(get_string('lastrun_heading', 'tool_ltqpresets'), 3);
$run = engine::get_undoable_run();
if ($run) {
    echo html_writer::tag('p', get_string('lastrun_text', 'tool_ltqpresets', (object) [
        'name' => s($run->presetname ?: $run->presetid),
        'version' => s((string) $run->presetversion),
        'time' => userdate($run->timecreated),
        'changes' => (int) $run->changecount,
    ]));
    echo $OUTPUT->single_button(
        new moodle_url('/admin/tool/ltqpresets/undo.php'),
        get_string('undo', 'tool_ltqpresets'),
        'get'
    );
} else {
    echo html_writer::tag('p', get_string('lastrun_none', 'tool_ltqpresets'));
}

echo $OUTPUT->heading(get_string('cli_heading', 'tool_ltqpresets'), 3);
echo html_writer::tag('p', get_string('cli_text', 'tool_ltqpresets'));
echo html_writer::tag('pre', html_writer::tag(
    'code',
    'php admin/tool/ltqpresets/cli/apply.php --preset=sovereign --dry-run --json'
));

echo $OUTPUT->footer();
