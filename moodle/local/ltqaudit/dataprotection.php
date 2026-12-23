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
 * Data protection evidence (US-E25-004): data requests, policy versions and privacy providers, read only.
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
use local_ltqaudit\local\dataprotection;
use local_ltqaudit\local\seclog;

$view = optional_param('view', 'requests', PARAM_ALPHA);
if (!in_array($view, dataprotection::VIEWS, true)) {
    $view = 'requests';
}
$page = max(0, optional_param('page', 0, PARAM_INT));
$url = new moodle_url('/local/ltqaudit/dataprotection.php', ['view' => $view]);

require_login(null, false);
// An access as auditor that has run out ends before the page checks the capability (US-E25-001 AK2).
auditors::expire((int) $USER->id);
admin_externalpage_setup('local_ltqaudit_dataprotection', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqaudit:viewsecuritylog', $context);
$PAGE->add_body_class('local-ltqaudit-page');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('dataprotection', 'local_ltqaudit'));

if (!compat::feature_enabled()) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqaudit'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

$date = fn(?int $time): string => $time === null ? get_string('dataprotection:none', 'local_ltqaudit')
    : userdate($time, get_string('strftimedatetimeshort', 'core_langconfig'));
$views = [];
foreach (dataprotection::VIEWS as $value) {
    $views[] = [
        'url' => (new moodle_url('/local/ltqaudit/dataprotection.php', ['view' => $value]))->out(false),
        'label' => get_string('dataprotection:' . $value, 'local_ltqaudit'),
        'current' => $value === $view,
    ];
}

$items = [];
$pagingbar = '';
if ($view === 'requests') {
    [$total, $requests] = dataprotection::requests($page * dataprotection::PERPAGE);
    $types = \tool_dataprivacy\local\helper::get_request_types();
    $statuses = \tool_dataprivacy\local\helper::get_request_statuses();
    $unknown = get_string('dataprotection:unknown', 'local_ltqaudit');
    foreach ($requests as $request) {
        if ($request->timecompleted !== null) {
            $completed = $date($request->timecompleted);
        } else {
            $completed = $request->open ? get_string('dataprotection:open', 'local_ltqaudit') : $unknown;
        }
        $items[] = [
            'id' => $request->id,
            'type' => $types[$request->type] ?? $request->type,
            'status' => $statuses[$request->status] ?? $request->status,
            'created' => $date($request->timecreated),
            'completed' => $completed,
            'days' => $request->days ?? $unknown,
            'overdue' => $request->overdue === null ? $unknown : get_string($request->overdue ? 'yes' : 'no'),
            'marked' => $request->overdue === true,
        ];
    }
    $pagingbar = $OUTPUT->paging_bar($total, $page, dataprotection::PERPAGE, $url);
} else if ($view === 'policies') {
    foreach (dataprotection::policy_versions() as $version) {
        $items[] = [
            // Plain text: the template escapes it.
            'name' => format_string($version->name, true, ['context' => $context, 'escape' => false]),
            'revision' => $version->revision !== '' ? $version->revision : $date($version->timecreated),
            'status' => get_string('dataprotection:state:' . $version->state, 'local_ltqaudit'),
            'created' => $date($version->timecreated),
            'firstaccepted' => $date($version->firstaccepted),
            'lastaccepted' => $date($version->lastaccepted),
            'acceptances' => $version->acceptances,
        ];
    }
    $total = count($items);
} else {
    $strings = get_string_manager();
    foreach (dataprotection::privacy_providers() as $component => $present) {
        $items[] = [
            'name' => $strings->string_exists('pluginname', $component) ? get_string('pluginname', $component)
                : $component,
            'component' => $component,
            'status' => get_string('dataprotection:provider:' . ($present ? 'present' : 'missing'), 'local_ltqaudit'),
            'marked' => !$present,
        ];
    }
    $total = count($items);
}

if (auditors::has_active((int) $USER->id)) {
    // Every view of an auditor is recorded (US-E25-001 AK3).
    seclog::record_access(catalogue::LOG_VIEWED, [
        'view' => 'dataprotection',
        'kind' => $view,
        'count' => count($items),
        'total' => $total,
        'page' => $page,
    ]);
}

echo $OUTPUT->render_from_template('local_ltqaudit/dataprotection', [
    'views' => $views,
    'isrequests' => $view === 'requests',
    'ispolicies' => $view === 'policies',
    'isproviders' => $view === 'providers',
    'total' => $total,
    'hasitems' => !empty($items),
    'items' => $items,
    'pagingbar' => $pagingbar,
]);
echo $OUTPUT->footer();
