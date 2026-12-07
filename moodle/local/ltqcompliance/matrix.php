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
 * Compliance matrix with key date and export (US-E11-008).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/csvlib.class.php');

use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\report;

$asofparam = optional_param('asof', '', PARAM_RAW_TRIMMED);
$export = optional_param('export', '', PARAM_ALPHA);

$url = new moodle_url('/local/ltqcompliance/matrix.php');
admin_externalpage_setup('local_ltqcompliance_matrix', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqcompliance:viewall', $context);
$PAGE->add_body_class('local-ltqcompliance-page');

$now = compat::now();
$asof = $now;
$asofvalue = '';
if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $asofparam, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
    // End of the chosen day in the time zone of the person: the state at the end of the key date.
    $date = new DateTime($asofparam . ' 23:59:59', core_date::get_user_timezone_object());
    $asof = min($date->getTimestamp(), $now);
    $asofvalue = $asofparam;
}
if ($asofvalue === '') {
    $asofvalue = userdate($asof, '%Y-%m-%d', 99, false, false);
}

if (!compat::feature_enabled()) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('matrix', 'local_ltqcompliance'));
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqcompliance'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

$matrix = report::matrix($asof);

if ($export === 'csv') {
    require_sesskey();
    $csv = new csv_export_writer();
    $csv->set_filename('compliance-matrix-' . $asofvalue);
    $csv->add_data([get_string('asof', 'local_ltqcompliance'), $matrix['asof']]);
    $csv->add_data([get_string('createdat', 'local_ltqcompliance'), userdate($now)]);
    $csv->add_data([get_string('createdby', 'local_ltqcompliance'), report::csv_safe(fullname($USER))]);
    $csv->add_data([get_string('mingroupsize', 'local_ltqcompliance'), $matrix['mingroupsize']]);
    $csv->add_data([]);
    $header = [get_string('orgunit', 'local_ltqcompliance')];
    foreach ($matrix['columns'] as $column) {
        // Values that persons or rule editors enter are neutralised against formulas (QA-K0.1.0-013).
        $header[] = report::csv_safe($column['name'] . ' ' . get_string('percentvalidcolumn', 'local_ltqcompliance'));
        $header[] = report::csv_safe($column['name'] . ' ' . get_string('overduecolumn', 'local_ltqcompliance'));
    }
    $csv->add_data($header);
    foreach ($matrix['rows'] as $row) {
        $line = [report::csv_safe($row['unit'])];
        foreach ($row['cells'] as $cell) {
            if (!empty($cell['suppressed'])) {
                $line[] = $cell['text'];
                $line[] = $cell['text'];
            } else if (!empty($cell['empty'])) {
                $line[] = '';
                $line[] = '';
            } else {
                $line[] = $cell['percent'];
                $line[] = $cell['overdue'];
            }
        }
        $csv->add_data($line);
    }
    $csv->download_file();
    exit;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('matrix', 'local_ltqcompliance'));
echo $OUTPUT->render_from_template('local_ltqcompliance/matrix', $matrix + [
    'actionurl' => $url->out(false),
    'asofvalue' => $asofvalue,
    'exporturl' => (new moodle_url($url, ['asof' => $asofvalue, 'export' => 'csv', 'sesskey' => sesskey()]))->out(false),
]);
echo $OUTPUT->footer();
