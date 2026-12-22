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
 * Change log of the configuration: settings, feature flags, roles and plugins with old and new value (US-E25-003).
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqaudit\local\auditors;
use local_ltqaudit\local\catalogue;
use local_ltqaudit\local\changelog;
use local_ltqaudit\local\compat;
use local_ltqaudit\local\seclog;

$kind = optional_param('kind', '', PARAM_ALPHA);
if (!in_array($kind, changelog::KINDS, true)) {
    $kind = '';
}
$page = max(0, optional_param('page', 0, PARAM_INT));
$url = new moodle_url('/local/ltqaudit/changes.php', $kind === '' ? [] : ['kind' => $kind]);

require_login(null, false);
// An access as auditor that has run out ends before the page checks the capability (US-E25-001 AK2).
auditors::expire((int) $USER->id);
admin_externalpage_setup('local_ltqaudit_changes', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqaudit:viewsecuritylog', $context);
$PAGE->add_body_class('local-ltqaudit-page');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('changes', 'local_ltqaudit'));

if (!compat::feature_enabled()) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqaudit'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

// Plugins that were installed, updated or removed since the last look enter the log before it is read.
changelog::detect_plugin_changes();

[$total, $records] = changelog::search($kind, $page * changelog::PERPAGE, changelog::PERPAGE);
if (auditors::has_active((int) $USER->id)) {
    // Every view of an auditor is recorded (US-E25-001 AK3).
    seclog::record_access(catalogue::LOG_VIEWED, [
        'view' => 'changes',
        'count' => count($records),
        'total' => $total,
        'kind' => $kind,
        'page' => $page,
    ]);
}

$kinds = [['value' => '', 'label' => get_string('change:kind:all', 'local_ltqaudit'), 'selected' => $kind === '']];
foreach (changelog::KINDS as $value) {
    $kinds[] = ['value' => $value, 'label' => get_string('change:kind:' . $value, 'local_ltqaudit'),
        'selected' => $kind === $value];
}
$items = changelog::items($records);
echo $OUTPUT->render_from_template('local_ltqaudit/changes', [
    'actionurl' => (new moodle_url('/local/ltqaudit/changes.php'))->out(false),
    'kinds' => $kinds,
    'total' => $total,
    'hasitems' => !empty($items),
    'items' => $items,
    'pagingbar' => $OUTPUT->paging_bar($total, $page, changelog::PERPAGE, $url),
]);
echo $OUTPUT->footer();
