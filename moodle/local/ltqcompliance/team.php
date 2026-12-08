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
 * Team compliance status for line managers (US-E11-006). Needs the feature key of the team view with a documented
 * approval (ADR-0007) and a team from the configured source of the line manager. Shows only the fields of the approval
 * (US-E19-015 AK4); reminders need the field completionstate.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\notifier;
use local_ltqcompliance\local\report;
use local_ltqcompliance\local\team;

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('Guests have no team.');
}
$context = context_system::instance();
$action = optional_param('action', '', PARAM_ALPHA);
$userid = optional_param('userid', 0, PARAM_INT);

$url = new moodle_url('/local/ltqcompliance/team.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('local-ltqcompliance-page');
$title = get_string('teamview', 'local_ltqcompliance');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$fail = function (string $message, string $type) use ($OUTPUT): void {
    echo $OUTPUT->header();
    echo $OUTPUT->notification($message, $type, false);
    echo $OUTPUT->footer();
    exit;
};

if (!compat::team_enabled()) {
    $fail(get_string('teamdisabled', 'local_ltqcompliance'), \core\output\notification::NOTIFY_INFO);
}
if (!has_capability('local/ltqcompliance:viewteam', $context) || !team::members_of((int) $USER->id)) {
    $fail(get_string('noteam', 'local_ltqcompliance'), \core\output\notification::NOTIFY_WARNING);
}

if ($action === 'remind') {
    require_sesskey();
    if (!in_array(compat::FIELD_STATE, compat::team_fields(), true)) {
        $fail(get_string('error:scopenostate', 'local_ltqcompliance'), \core\output\notification::NOTIFY_ERROR);
    }
    try {
        $count = notifier::remind_team((int) $USER->id, $userid > 0 ? $userid : null, compat::now());
        redirect(
            $url,
            get_string('remindersent', 'local_ltqcompliance', $count),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (moodle_exception $e) {
        $fail(get_string('error:notinteam', 'local_ltqcompliance'), \core\output\notification::NOTIFY_ERROR);
    }
}
if ($userid > 0 && !team::is_member((int) $USER->id, $userid)) {
    \local_ltqcompliance\event\team_access_denied::create([
        'context' => $context,
        'relateduserid' => $userid,
        'other' => ['action' => 'view'],
    ])->trigger();
    $fail(get_string('error:notinteam', 'local_ltqcompliance'), \core\output\notification::NOTIFY_ERROR);
}

$matrix = report::team_matrix((int) $USER->id, compat::now());
if ($userid > 0) {
    $matrix['rows'] = array_values(array_filter($matrix['rows'], fn($row) => $row['userid'] === $userid));
}
echo $OUTPUT->header();
// The introduction names only what the approval shows (QA-K0.1.1-006).
$intro = $matrix['nostate'] ? 'teamintronostate' : ($matrix['showdue'] ? 'teamintro' : 'teamintronodue');
echo html_writer::tag('p', get_string($intro, 'local_ltqcompliance'));
$teamview = compat::teamview_url();
if ($teamview) {
    echo html_writer::tag('p', html_writer::link($teamview, get_string('teamviewplugin', 'local_ltqcompliance')));
}
echo $OUTPUT->render_from_template('local_ltqcompliance/team', $matrix + [
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
]);
echo $OUTPUT->footer();
