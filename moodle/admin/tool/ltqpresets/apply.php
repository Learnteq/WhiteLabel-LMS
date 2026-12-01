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
 * Confirm and apply a preset.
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
use tool_ltqpresets\local\repository;

$id = required_param('id', PARAM_ALPHANUMEXT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
// Checksum of the preset that the preview showed; the confirmation applies only exactly this content.
$hash = optional_param('hash', '', PARAM_ALPHANUM);
$expected = optional_param('changes', -1, PARAM_INT);

$url = new moodle_url('/admin/tool/ltqpresets/apply.php', ['id' => $id]);
admin_externalpage_setup('tool_ltqpresets', '', null, $url);

$preview = new moodle_url('/admin/tool/ltqpresets/preview.php', ['id' => $id]);
$preset = repository::get($id);
if ($preset === null) {
    throw new moodle_exception(
        'error_presetnotfound',
        'tool_ltqpresets',
        new moodle_url('/admin/tool/ltqpresets/index.php'),
        s($id)
    );
}

$changed = $hash !== '' && $hash !== $preset->get_sha256();
if ($confirm) {
    require_sesskey();
    // The preset or the site may have changed since the confirmation page: apply only what was confirmed.
    $current = (new engine())->dry_run($preset);
    if ($hash !== $preset->get_sha256() || $current->changes !== $expected) {
        redirect(
            new moodle_url($preview, ['focus' => 1]),
            get_string('apply_changed', 'tool_ltqpresets'),
            null,
            notification::NOTIFY_WARNING
        );
    }
    $result = (new engine())->apply($preset, engine::ORIGIN_UI, '', (int) $USER->id);
    // Messages can name entries of the preset; they are plain text and escaped.
    if ($result->is_ok()) {
        redirect(
            new moodle_url('/admin/tool/ltqpresets/log.php', ['run' => $result->runid, 'focus' => 1]),
            s(implode(' ', $result->messages)),
            null,
            notification::NOTIFY_SUCCESS
        );
    }
    redirect(new moodle_url($preview, ['focus' => 1]), s(implode(' ', $result->messages)), null, notification::NOTIFY_ERROR);
}
if ($changed) {
    redirect(
        new moodle_url($preview, ['focus' => 1]),
        get_string('apply_changed', 'tool_ltqpresets'),
        null,
        notification::NOTIFY_WARNING
    );
}

$name = $preset->get_name();
$title = get_string('apply_title', 'tool_ltqpresets', s($name));
$PAGE->set_title(get_string('apply_title', 'tool_ltqpresets', $name));
$PAGE->set_heading(get_string('pluginname', 'tool_ltqpresets'));
$PAGE->navbar->add($title);

$result = (new engine())->dry_run($preset);
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if (!$result->is_ok() || $result->changes === 0) {
    echo $OUTPUT->notification(s(implode(' ', $result->messages)), notification::NOTIFY_WARNING, false);
    echo $OUTPUT->single_button($preview, get_string('backtopreview', 'tool_ltqpresets'), 'get');
} else {
    $continue = new single_button(
        new moodle_url($url, [
            'confirm' => 1,
            'hash' => $preset->get_sha256(),
            'changes' => $result->changes,
            'sesskey' => sesskey(),
        ]),
        get_string('apply', 'tool_ltqpresets'),
        'post',
        single_button::BUTTON_PRIMARY
    );
    // Entries whose effect an undo cannot revert are named, and the text does not promise a full undo.
    $warnings = engine::warnings($result->entries);
    $params = (object) [
        'name' => s($name),
        'changes' => $result->changes,
        'skipped' => $result->skipped,
        'warnings' => s(implode(' ', $warnings)),
    ];
    $message = get_string($warnings ? 'apply_confirm_warnings' : 'apply_confirm', 'tool_ltqpresets', $params);
    echo $OUTPUT->confirm($message, $continue, $preview, ['confirmtitle' => $title, 'headinglevel' => 3]);
}
echo $OUTPUT->footer();
