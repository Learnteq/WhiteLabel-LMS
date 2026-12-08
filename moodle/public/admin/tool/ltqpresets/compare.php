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
 * Compare two presets entry by entry.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use tool_ltqpresets\form\compare_form;
use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\repository;
use tool_ltqpresets\output\ui;

$url = new moodle_url('/admin/tool/ltqpresets/compare.php');
admin_externalpage_setup('tool_ltqpresets', '', null, $url);

$title = get_string('compare', 'tool_ltqpresets');
$PAGE->set_title($title);
$PAGE->set_heading(get_string('pluginname', 'tool_ltqpresets'));
$PAGE->navbar->add($title);

$presets = repository::all();
// Preset names are plain text from files; the options of the select element are written without escaping.
$options = array_map(fn($preset) => s($preset->get_name()), $presets);
$form = new compare_form($url, ['options' => $options]);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string('compare_intro', 'tool_ltqpresets'));
$form->display();

$data = $form->get_data();
if ($data && isset($presets[$data->a], $presets[$data->b])) {
    $a = $presets[$data->a];
    $b = $presets[$data->b];
    $rows = engine::compare($a, $b);
    echo ui::focus_heading(get_string('compare_result', 'tool_ltqpresets'));
    ui::require_focus();
    $counts = array_count_values(array_column($rows, 'status'));
    echo html_writer::tag('p', get_string('compare_counts', 'tool_ltqpresets', (object) [
        'different' => $counts['different'] ?? 0,
        'onlya' => $counts['onlya'] ?? 0,
        'onlyb' => $counts['onlyb'] ?? 0,
        'same' => $counts['same'] ?? 0,
    ]));
    echo ui::compare_table($rows, $a->get_name(), $b->get_name());
}
echo $OUTPUT->single_button(
    new moodle_url('/admin/tool/ltqpresets/index.php'),
    get_string('backtopresets', 'tool_ltqpresets'),
    'get'
);
echo $OUTPUT->footer();
