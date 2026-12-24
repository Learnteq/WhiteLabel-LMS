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
 * Security log (US-E19-010): read only report with filters, pages, CSV download and the latest deletion runs.
 *
 * There is no action to change or delete an entry (AK2). Each CSV download is recorded in the log itself.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqaudit\local\auditors;
use local_ltqaudit\local\catalogue;
use local_ltqaudit\local\compat;
use local_ltqaudit\local\report;
use local_ltqaudit\local\seclog;

$filters = report::filters_from_request();
$page = max(0, optional_param('page', 0, PARAM_INT));
$download = optional_param('download', '', PARAM_ALPHA);

$url = new moodle_url('/local/ltqaudit/index.php', array_filter($filters, fn($value) => $value !== ''));
// The access of an auditor ends with the date of the grant, before the capability is checked (US-E25-001 AK2).
require_login(null, false);
auditors::expire((int) $USER->id);
admin_externalpage_setup('local_ltqaudit_seclog', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqaudit:viewsecuritylog', $context);
$PAGE->add_body_class('local-ltqaudit-page');

$enabled = compat::feature_enabled();
[$query, $notfound, $ambiguous] = report::query_filters($filters);

if ($download === 'csv' && $enabled) {
    // The download is itself recorded, with the kind of filter but without the filter values.
    seclog::record_access(catalogue::LOG_DOWNLOADED, [
        'count' => seclog::count($query),
        'category' => $filters['category'],
        'userfilter' => $filters['user'] !== '',
        'ipfilter' => $filters['ip'] !== '',
        'datefilter' => $filters['datefrom'] !== '' || $filters['dateto'] !== '',
    ]);
    $recordset = seclog::recordset($query);
    \core\dataformat::download_data(
        'ltq-seclog-' . gmdate('Ymd-His', compat::now()),
        'csv',
        report::csv_columns(),
        $recordset,
        fn($record) => report::csv_row($record)
    );
    $recordset->close();
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('securitylog', 'local_ltqaudit'));
if (!$enabled) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqaudit'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

[$total, $records] = seclog::search($query, $page * report::PERPAGE, report::PERPAGE);
if (auditors::has_active((int) $USER->id)) {
    // Every view of an auditor is recorded after the search, without the filter values (US-E25-001 AK3).
    seclog::record_access(catalogue::LOG_VIEWED, [
        'count' => count($records),
        'total' => $total,
        'category' => $filters['category'],
        'userfilter' => $filters['user'] !== '',
        'ipfilter' => $filters['ip'] !== '',
        'datefilter' => $filters['datefrom'] !== '' || $filters['dateto'] !== '',
        'page' => $page,
    ]);
}
$categories = [['value' => '', 'label' => get_string('allcategories', 'local_ltqaudit'),
    'selected' => $filters['category'] === '']];
foreach (catalogue::CATEGORIES as $category) {
    $categories[] = ['value' => $category, 'label' => catalogue::category_label($category),
        'selected' => $filters['category'] === $category];
}
$items = report::items($records);
$purges = report::purge_items();
echo $OUTPUT->render_from_template('local_ltqaudit/report', [
    'actionurl' => (new moodle_url('/local/ltqaudit/index.php'))->out(false),
    'categories' => $categories,
    'user' => $filters['user'],
    'ip' => $filters['ip'],
    'datefrom' => $filters['datefrom'],
    'dateto' => $filters['dateto'],
    'notfound' => $notfound,
    'ambiguous' => $ambiguous,
    'total' => $total,
    'hasitems' => !empty($items),
    'items' => $items,
    'downloadurl' => $total ? (new moodle_url($url, ['download' => 'csv']))->out(false) : '',
    'retentiondays' => seclog::retention_days(),
    'haspurges' => !empty($purges),
    'purges' => $purges,
    'pagingbar' => $OUTPUT->paging_bar($total, $page, report::PERPAGE, $url),
]);
echo $OUTPUT->footer();
