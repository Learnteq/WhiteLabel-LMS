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
 * Team view for line managers (US-E10-003): completion state and deadline of the duty trainings of the own team,
 * only with the approved feature key (US-E19-015) and only the fields of the approval.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_ltqteamview\local\access;
use local_ltqteamview\local\compat;
use local_ltqteamview\local\status;

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('Guests have no team.');
}
$context = context_system::instance();
$userid = optional_param('userid', 0, PARAM_INT);
$filter = optional_param('status', '', PARAM_ALPHA);

$url = new moodle_url('/local/ltqteamview/index.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('local-ltqteamview-page');
$title = get_string('myteam', 'local_ltqteamview');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$fail = function (string $message, string $type) use ($OUTPUT): void {
    echo $OUTPUT->header();
    echo $OUTPUT->notification($message, $type, false);
    echo $OUTPUT->footer();
    exit;
};

if (!compat::feature_enabled()) {
    $fail(get_string('teamdisabled', 'local_ltqteamview'), \core\output\notification::NOTIFY_INFO);
}
require_capability('local/ltqteamview:view', $context);
$managerid = (int) $USER->id;
if ($userid > 0 && !access::is_visible_member($managerid, $userid)) {
    access::log_denied($userid, 'view');
    $fail(get_string('notinteam', 'local_ltqteamview'), \core\output\notification::NOTIFY_ERROR);
}
$team = status::team($managerid, compat::now(), $userid);
if ($team['size'] === 0) {
    $fail(get_string('noteam', 'local_ltqteamview'), \core\output\notification::NOTIFY_INFO);
}
\local_ltqteamview\event\team_status_viewed::create_for($team['size'], $userid, 'view')->trigger();

$templatecontext = status::export_for_template($team, $filter, $url);
if ($userid > 0) {
    $templatecontext['singleperson'] = true;
    $templatecontext['allurl'] = $url->out(false);
}
echo $OUTPUT->header();
echo html_writer::tag('p', get_string('teamintro', 'local_ltqteamview'));
if (compat::compliance_team_enabled()) {
    echo html_writer::tag('p', html_writer::link(
        new moodle_url('/local/ltqcompliance/team.php'),
        get_string('compliancelink', 'local_ltqteamview')
    ));
}
echo $OUTPUT->render_from_template('local_ltqteamview/team', $templatecontext);
echo $OUTPUT->footer();
