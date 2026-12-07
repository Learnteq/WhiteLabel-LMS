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
 * Overview of the assignments for the education management, with the report "Escalation without recipient".
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\report;
use local_ltqcompliance\local\rule;

$ruleid = optional_param('ruleid', 0, PARAM_INT);
$status = optional_param('status', '', PARAM_ALPHA);
$userid = optional_param('userid', 0, PARAM_INT);
$norecipient = optional_param('norecipient', 0, PARAM_BOOL);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;
if ($status !== '' && !in_array($status, assignment::STATUSES, true)) {
    $status = '';
}

$params = array_filter(['ruleid' => $ruleid, 'status' => $status, 'userid' => $userid, 'norecipient' => (int) $norecipient]);
$url = new moodle_url('/local/ltqcompliance/assignments.php', $params);
admin_externalpage_setup('local_ltqcompliance_assignments', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqcompliance:viewall', $context);
$PAGE->add_body_class('local-ltqcompliance-page');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('assignments', 'local_ltqcompliance'));
if (!compat::feature_enabled()) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqcompliance'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

[$total, $records] = report::assignments(
    ['ruleid' => $ruleid, 'status' => $status, 'userid' => $userid, 'norecipient' => $norecipient],
    null,
    $page * $perpage,
    $perpage
);
$users = [];
if ($records) {
    $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
    [$in, $inparams] = $DB->get_in_or_equal(array_unique(array_column($records, 'userid')), SQL_PARAMS_NAMED);
    $users = $DB->get_records_sql("SELECT u.id, {$fields} FROM {user} u WHERE u.id {$in}", $inparams);
}
// Withdrawals after a change of a field of the person are marked (QA-K0.1.0-002).
$profilechanges = [];
$withdrawnids = array_column(array_filter($records, fn($record) => $record->status === assignment::WITHDRAWN), 'id');
if ($withdrawnids) {
    [$in, $inparams] = $DB->get_in_or_equal($withdrawnids, SQL_PARAMS_NAMED);
    $profilechanges = array_flip($DB->get_fieldset_select(
        assignment::HIST_TABLE,
        'asgid',
        "asgid {$in} AND cause = :cause AND validto IS NULL",
        $inparams + ['cause' => 'profile']
    ));
}
$canmanage = has_capability('local/ltqcompliance:manageassignments', $context);
$now = compat::now();
$items = [];
foreach ($records as $record) {
    $effective = assignment::effective_status($record, $now);
    $items[] = [
        'name' => isset($users[$record->userid]) ? fullname($users[$record->userid]) : '',
        'training' => format_string($record->rulename, true, ['context' => $context]),
        'cycle' => (int) $record->cycle,
        'status' => $effective,
        'statuslabel' => assignment::status_label($effective, (int) $record->cycle),
        'icon' => assignment::status_icon($effective),
        'profilechange' => isset($profilechanges[$record->id]),
        'due' => report::date((int) $record->timedue),
        'validuntil' => report::date((int) $record->timeexpires),
        'canextend' => $canmanage && in_array($record->status, assignment::OPEN, true),
        'extendurl' => (new moodle_url('/local/ltqcompliance/extend.php', ['id' => $record->id]))->out(false),
    ];
}
$rules = [['value' => 0, 'label' => get_string('all'), 'selected' => $ruleid === 0]];
foreach (rule::get_all() as $rule) {
    $rules[] = ['value' => (int) $rule->id, 'label' => format_string($rule->name, true, ['context' => $context]),
        'selected' => $ruleid === (int) $rule->id];
}
$statuses = [['value' => '', 'label' => get_string('all'), 'selected' => $status === '']];
foreach (assignment::STATUSES as $value) {
    $statuses[] = ['value' => $value, 'label' => get_string('status:' . $value, 'local_ltqcompliance'),
        'selected' => $status === $value];
}
echo $OUTPUT->render_from_template('local_ltqcompliance/assignments', [
    'actionurl' => (new moodle_url('/local/ltqcompliance/assignments.php'))->out(false),
    'rules' => $rules,
    'statuses' => $statuses,
    'norecipient' => (bool) $norecipient,
    'total' => $total,
    'hasitems' => !empty($items),
    'items' => $items,
]);
echo $OUTPUT->paging_bar($total, $page, $perpage, $url);
echo $OUTPUT->footer();
