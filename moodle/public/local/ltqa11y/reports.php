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
 * List of the reports of barriers for the persons responsible (US-E18-006).
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqa11y\local\report;

$status = optional_param('status', 'open', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;

$url = new moodle_url('/local/ltqa11y/reports.php', ['status' => $status]);
admin_externalpage_setup('local_ltqa11y_reports', '', null, $url);
require_capability('local/ltqa11y:managereports', context_system::instance());

if ($status !== 'open' && $status !== 'all' && !in_array($status, report::STATES, true)) {
    $status = 'open';
}
$result = report::search($status === 'all' ? '' : $status, $page, $perpage);
$format = get_string('strftimedatetimeshort', 'langconfig');

$filters = [];
foreach (array_merge(['open'], report::STATES, ['all']) as $value) {
    $filters[] = [
        'value' => $value,
        'label' => get_string(
            $value === 'open' || $value === 'all' ? 'filter:' . $value : 'status:' . $value,
            'local_ltqa11y'
        ),
        'selected' => $value === $status,
    ];
}
$items = [];
foreach ($result['items'] as $item) {
    $items[] = [
        'reference' => $item->reference,
        'url' => (new moodle_url('/local/ltqa11y/manage.php', ['id' => $item->id]))->out(false),
        'created' => userdate((int) $item->timecreated, $format),
        'page' => $item->url ?: get_string('pageunknown', 'local_ltqa11y'),
        'status' => get_string('status:' . $item->status, 'local_ltqa11y'),
        'statuskey' => $item->status,
        'contact' => get_string(!empty($item->contactemail) || !empty($item->userid) ? 'yes' : 'no'),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reports', 'local_ltqa11y'));
if (!\local_ltqa11y\local\compat::feature_enabled()) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqa11y'), \core\output\notification::NOTIFY_WARNING);
}
echo $OUTPUT->render_from_template('local_ltqa11y/reports', [
    'actionurl' => (new moodle_url('/local/ltqa11y/reports.php'))->out(false),
    'filters' => $filters,
    'hasreports' => !empty($items),
    'reports' => $items,
    'total' => $result['total'],
]);
echo $OUTPUT->paging_bar($result['total'], $page, $perpage, $url);
echo $OUTPUT->footer();
