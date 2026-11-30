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
 * Documented approvals for features with personal evaluations (ADR-0007).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqconsole\api\features;

$url = new moodle_url('/local/ltqconsole/approvals.php');
admin_externalpage_setup('local_ltqconsole_approvals', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqconsole:approve', $context);

$revoke = optional_param('revoke', 0, PARAM_INT);
if ($revoke) {
    require_sesskey();
    try {
        features::revoke_approval($revoke);
        redirect($url, get_string('approvalrevokedmsg', 'local_ltqconsole'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (moodle_exception $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

$options = [];
foreach (features::get_declarations() as $declaration) {
    if ($declaration->requiresapproval) {
        $options[$declaration->key] = $declaration->get_title();
    }
}

$form = null;
if ($options) {
    $form = new \local_ltqconsole\form\approval_form($url, ['features' => $options]);
    if ($data = $form->get_data()) {
        features::record_approval(
            $data->feature,
            $context,
            $data->legalbasis,
            $data->responsible,
            (string) $data->documentref,
            (int) $data->approvedat,
            \local_ltqconsole\form\approval_form::parse_scope((string) $data->scope),
        );
        redirect($url, get_string('approvalrecordedmsg', 'local_ltqconsole'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('approvals', 'local_ltqconsole'));
echo html_writer::tag('p', get_string('approvalsintro', 'local_ltqconsole'));

$table = new html_table();
$table->caption = get_string('approvals', 'local_ltqconsole');
$table->captionhide = true;
$table->head = [
    get_string('columnfeature', 'local_ltqconsole'),
    get_string('columncontext', 'local_ltqconsole'),
    get_string('legalbasis', 'local_ltqconsole'),
    get_string('responsible', 'local_ltqconsole'),
    get_string('documentref', 'local_ltqconsole'),
    get_string('approvedat', 'local_ltqconsole'),
    get_string('scope', 'local_ltqconsole'),
    get_string('columnstate', 'local_ltqconsole'),
    get_string('actions'),
];
foreach (features::get_approvals() as $approval) {
    $declaration = features::get_declaration($approval->get('feature'));
    $title = $declaration ? $declaration->get_title() : $approval->get('feature');
    if ($approval->is_active()) {
        $state = get_string('approvalvalid', 'local_ltqconsole');
        $action = $OUTPUT->single_button(
            new moodle_url($url, ['revoke' => $approval->get('id'), 'sesskey' => sesskey()]),
            get_string('approvalrevoke', 'local_ltqconsole', $title),
            'post',
        );
    } else {
        $state = get_string('approvalrevokedat', 'local_ltqconsole', userdate($approval->get('revokedat')));
        $action = '';
    }
    $approvalcontext = context::instance_by_id($approval->get('contextid'), IGNORE_MISSING);
    if (!$approvalcontext) {
        $contextcell = get_string('contextdeleted', 'local_ltqconsole');
    } else if ($approvalcontext->contextlevel === CONTEXT_SYSTEM) {
        $contextcell = $approvalcontext->get_context_name(false);
    } else {
        $contextcell = html_writer::link(
            new moodle_url('/local/ltqconsole/index.php', ['contextid' => $approvalcontext->id]),
            $approvalcontext->get_context_name(true)
        );
    }
    $table->data[] = [
        s($title),
        $contextcell,
        s($approval->get('legalbasis')),
        s($approval->get('responsible')),
        s((string) $approval->get('documentref')),
        userdate($approval->get('approvedat'), get_string('strftimedate', 'langconfig')),
        s(implode(', ', $approval->get_visible_fields())),
        $state,
        $action,
    ];
}
if ($table->data) {
    echo html_writer::table($table);
} else {
    echo html_writer::tag('p', get_string('noapprovals', 'local_ltqconsole'));
}

if ($form) {
    $form->display();
} else {
    echo html_writer::tag('p', get_string('noapprovalfeatures', 'local_ltqconsole'));
}
echo $OUTPUT->footer();
