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
 * Confirm and revert the most recent preset run.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\output\notification;
use core\output\single_button;
use tool_ltqpresets\local\engine;
use tool_ltqpresets\output\ui;

$confirm = optional_param('confirm', 0, PARAM_BOOL);

$url = new moodle_url('/admin/tool/ltqpresets/undo.php');
admin_externalpage_setup('tool_ltqpresets', '', null, $url);
$index = new moodle_url('/admin/tool/ltqpresets/index.php');

if ($confirm) {
    require_sesskey();
    $result = (new engine())->undo(engine::ORIGIN_UI, '', (int) $USER->id);
    if ($result->is_ok()) {
        // The message names the preset; preset names are plain text and escaped.
        if ($result->runid === null) {
            redirect($index, s(implode(' ', $result->messages)), null, notification::NOTIFY_INFO);
        }
        redirect(
            new moodle_url('/admin/tool/ltqpresets/log.php', ['run' => $result->runid, 'focus' => 1]),
            s(implode(' ', $result->messages)),
            null,
            notification::NOTIFY_SUCCESS
        );
    }
    redirect($index, s(implode(' ', $result->messages)), null, notification::NOTIFY_ERROR);
}

$title = get_string('undo_title', 'tool_ltqpresets');
$PAGE->set_title($title);
$PAGE->set_heading(get_string('pluginname', 'tool_ltqpresets'));
$PAGE->navbar->add($title);

$result = (new engine())->undo(engine::ORIGIN_UI, '', (int) $USER->id, true);
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if (!$result->is_ok() || $result->changes === 0) {
    foreach ($result->messages as $message) {
        echo $OUTPUT->notification(s($message), notification::NOTIFY_WARNING, false);
    }
    if ($result->entries) {
        echo ui::plan_table($result->entries, get_string('undo_caption', 'tool_ltqpresets'));
    }
    echo $OUTPUT->single_button($index, get_string('backtopresets', 'tool_ltqpresets'), 'get');
} else {
    echo ui::plan_table($result->entries, get_string('undo_caption', 'tool_ltqpresets'));
    $continue = new single_button(
        new moodle_url($url, ['confirm' => 1, 'sesskey' => sesskey()]),
        get_string('undo', 'tool_ltqpresets'),
        'post',
        single_button::BUTTON_PRIMARY
    );
    echo $OUTPUT->confirm(
        s(implode(' ', $result->messages)),
        $continue,
        $index,
        ['confirmtitle' => get_string('undo_confirmtitle', 'tool_ltqpresets'), 'headinglevel' => 3]
    );
}
echo $OUTPUT->footer();
