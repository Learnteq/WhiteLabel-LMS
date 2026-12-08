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
 * Import of line managers from a CSV file (US-E16-014 AK2 and AK4), with preview and error report.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqteamview\local\access;
use local_ltqteamview\local\compat;
use local_ltqteamview\local\importer;

admin_externalpage_setup('local_ltqteamview_import');
access::require_manage_relations();
$url = new moodle_url('/local/ltqteamview/import.php');
$PAGE->set_url($url);
$PAGE->add_body_class('local-ltqteamview-page');
$title = get_string('import', 'local_ltqteamview');
$PAGE->set_title($title);
$PAGE->set_heading($title);

if (optional_param('download', 0, PARAM_BOOL)) {
    require_sesskey();
    $errors = $SESSION->local_ltqteamview_importerrors ?? [];
    importer::download_errors(is_array($errors) ? $errors : []);
    die();
}

$fail = function (string $message) use ($OUTPUT): void {
    echo $OUTPUT->header();
    echo $OUTPUT->notification($message, \core\output\notification::NOTIFY_WARNING, false);
    echo $OUTPUT->footer();
    exit;
};
if (!compat::relations_enabled()) {
    $fail(get_string('relationsdisabled', 'local_ltqteamview'));
}
$problem = importer::precondition();
if ($problem !== '') {
    $fail(get_string('error:' . $problem, 'local_ltqteamview'));
}

$form = new \local_ltqteamview\form\import_form($url);
$report = null;
$parseerror = '';
if ($data = $form->get_data()) {
    $content = (string) $form->get_file_content('csvfile');
    $parsed = importer::parse($content, (string) $data->encoding, (string) $data->delimiter);
    if ($parsed['error'] !== '') {
        $parseerror = $parsed['error'];
    } else {
        $apply = !empty($data->apply);
        $report = importer::process($parsed['rows'], $apply);
        $report['applied'] = $apply;
        unset($SESSION->local_ltqteamview_importerrors);
        if ($report['errors']) {
            // Kept only in the session for the download; nothing is stored in the database.
            $SESSION->local_ltqteamview_importerrors = $report['errors'];
        }
    }
}

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('importintro', 'local_ltqteamview'));
if ($parseerror !== '') {
    echo $OUTPUT->notification(
        get_string('error:file', 'local_ltqteamview', s($parseerror)),
        \core\output\notification::NOTIFY_ERROR,
        false
    );
}
if ($report !== null) {
    $errors = [];
    foreach ($report['errors'] as $error) {
        $errors[] = [
            'line' => $error['line'],
            'reason' => get_string('error:' . $error['reason'], 'local_ltqteamview'),
            'person' => $error['person'],
            'manager' => $error['manager'],
        ];
    }
    echo $OUTPUT->render_from_template('local_ltqteamview/importreport', [
        'applied' => $report['applied'],
        'rows' => $report['rows'],
        'valid' => $report['valid'],
        'created' => $report['created'],
        'changed' => $report['changed'],
        'removed' => $report['removed'],
        'unchanged' => $report['unchanged'],
        'errorcount' => count($errors),
        'haserrors' => $errors !== [],
        'errors' => $errors,
        'downloadurl' => (new moodle_url($url, ['download' => 1, 'sesskey' => sesskey()]))->out(false),
    ]);
}
$form->display();
echo $OUTPUT->footer();
