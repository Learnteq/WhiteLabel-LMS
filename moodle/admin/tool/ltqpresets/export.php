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
 * Download the current configuration as preset, or the file of a stored preset.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use tool_ltqpresets\event\preset_exported;
use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\repository;

$id = optional_param('id', '', PARAM_ALPHANUMEXT);
$runid = optional_param('run', 0, PARAM_INT);

admin_externalpage_setup('tool_ltqpresets', '', null, new moodle_url('/admin/tool/ltqpresets/export.php'));
require_sesskey();

if ($runid) {
    // Preset file of a run, kept for 90 days.
    $file = engine::get_preset_file($runid);
    if ($file === null) {
        throw new moodle_exception(
            'error_presetnotfound',
            'tool_ltqpresets',
            new moodle_url('/admin/tool/ltqpresets/log.php'),
            $runid
        );
    }
    $run = $DB->get_record('tool_ltqpresets_run', ['id' => $runid], '*', MUST_EXIST);
    preset_exported::create_for('preset', (string) $run->presetid, (string) $run->presetversion, engine::ORIGIN_UI)->trigger();
    send_stored_file($file, 0, 0, true, ['filename' => clean_filename($run->presetid . '-' . $run->presetversion . '.json')]);
}

if ($id !== '') {
    $preset = repository::get($id);
    if ($preset === null) {
        throw new moodle_exception(
            'error_presetnotfound',
            'tool_ltqpresets',
            new moodle_url('/admin/tool/ltqpresets/index.php'),
            s($id)
        );
    }
    preset_exported::create_for('preset', $preset->get_id(), $preset->get_version(), engine::ORIGIN_UI)->trigger();
    send_file(
        $preset->get_json(),
        $preset->get_id() . '-' . $preset->get_version() . '.json',
        0,
        0,
        true,
        true,
        'application/json'
    );
}

$date = userdate(time(), '%Y%m%d', 99, false);
preset_exported::create_for('configuration', 'export-' . $date, '1.0.0', engine::ORIGIN_UI)->trigger();
$export = (new engine())->export(
    'export-' . $date,
    get_string('export_name', 'tool_ltqpresets', userdate(time())),
    '1.0.0',
    get_string('export_description', 'tool_ltqpresets')
);
send_file($export['json'], 'ltq-preset-export-' . $date . '.json', 0, 0, true, true, 'application/json');
