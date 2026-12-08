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
 * Preview of a preset as dry run: current value, new value and result per entry.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\repository;
use tool_ltqpresets\output\ui;

$id = required_param('id', PARAM_ALPHANUMEXT);
$focus = optional_param('focus', 0, PARAM_BOOL);

admin_externalpage_setup('tool_ltqpresets', '', null, new moodle_url('/admin/tool/ltqpresets/preview.php', ['id' => $id]));

$preset = repository::get($id);
if ($preset === null) {
    throw new moodle_exception(
        'error_presetnotfound',
        'tool_ltqpresets',
        new moodle_url('/admin/tool/ltqpresets/index.php'),
        s($id)
    );
}
// Preset names are plain text from a file: escaped for every HTML output. The page title is cleaned by set_title().
$name = $preset->get_name();
$title = get_string('preview_title', 'tool_ltqpresets', s($name));
$PAGE->set_title(get_string('preview_title', 'tool_ltqpresets', $name));
$PAGE->set_heading(get_string('pluginname', 'tool_ltqpresets'));
$PAGE->navbar->add($title);

$result = (new engine())->dry_run($preset);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if ($preset->get_description() !== '') {
    echo html_writer::tag('p', s($preset->get_description()));
}
echo html_writer::tag('p', get_string('preview_meta', 'tool_ltqpresets', (object) [
    'id' => s($preset->get_id()),
    'version' => s($preset->get_version()),
    'origin' => get_string('origin_' . $preset->origin, 'tool_ltqpresets'),
]), ['class' => 'small']);

echo ui::focus_heading(get_string('preview_result', 'tool_ltqpresets'));
if ($focus) {
    ui::require_focus();
}
$warnings = engine::warnings($result->entries);
foreach ($result->messages as $message) {
    $type = $result->is_ok() ? \core\output\notification::NOTIFY_INFO : \core\output\notification::NOTIFY_ERROR;
    if ($result->is_ok() && in_array($message, $warnings, true)) {
        $type = \core\output\notification::NOTIFY_WARNING;
    }
    echo $OUTPUT->notification(s($message), $type, false);
}
if ($result->entries) {
    echo html_writer::tag('p', ui::counts_text($result->entries));
}
echo ui::issues($result->issues);
if ($result->entries) {
    echo ui::plan_table($result->entries, get_string('plan_caption', 'tool_ltqpresets', $name));
}

$buttons = '';
if ($result->is_ok() && $result->changes > 0) {
    $buttons .= $OUTPUT->single_button(
        new moodle_url('/admin/tool/ltqpresets/apply.php', ['id' => $preset->get_id(), 'hash' => $preset->get_sha256()]),
        get_string('apply', 'tool_ltqpresets'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
} else if ($result->is_ok()) {
    echo html_writer::tag('p', get_string('preview_nothing', 'tool_ltqpresets'));
}
$buttons .= $OUTPUT->single_button(
    new moodle_url('/admin/tool/ltqpresets/index.php'),
    get_string('backtopresets', 'tool_ltqpresets'),
    'get'
);
echo html_writer::div($buttons, 'd-flex flex-wrap gap-2');

echo $OUTPUT->footer();
