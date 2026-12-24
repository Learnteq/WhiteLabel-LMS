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
 * Auditors of the security log (US-E25-001): grant read access until a date, see who has it, revoke it.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqaudit\local\auditors;
use local_ltqaudit\local\compat;

$url = new moodle_url('/local/ltqaudit/auditors.php');
admin_externalpage_setup('local_ltqaudit_auditors');
$context = context_system::instance();
require_capability(auditors::CAPABILITY, $context);
$PAGE->add_body_class('local-ltqaudit-page');

$enabled = compat::feature_enabled();
auditors::expire();

$revoke = optional_param('revoke', 0, PARAM_INT);
if ($revoke && confirm_sesskey()) {
    auditors::revoke($revoke);
    redirect($url, get_string('auditor:revoked', 'local_ltqaudit'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$form = new \local_ltqaudit\form\auditor_form($url);
if ($enabled && ($data = $form->get_data())) {
    $userid = auditors::find_user($data->username);
    $grant = auditors::grant($userid, (int) $data->timeexpires);
    $message = get_string('auditor:granted', 'local_ltqaudit', [
        'name' => s(fullname(core_user::get_user($userid))),
        'date' => userdate($grant->timeexpires),
    ]);
    redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$names = [];
$name = static function (int $userid) use (&$names): string {
    if (!isset($names[$userid])) {
        $user = $userid > 0 ? core_user::get_user($userid) : false;
        $names[$userid] = $user && !$user->deleted ? fullname($user) : get_string('auditor:unknown', 'local_ltqaudit');
    }
    return $names[$userid];
};

$active = [];
foreach (auditors::active() as $grant) {
    $person = $name((int) $grant->userid);
    $button = new single_button(
        new moodle_url($url, ['revoke' => $grant->id]),
        get_string('auditor:revoke', 'local_ltqaudit', $person),
        'post'
    );
    $active[] = [
        'person' => $person,
        'expires' => userdate($grant->timeexpires),
        'grantedby' => $name((int) $grant->grantedby),
        'grantedon' => userdate($grant->timecreated),
        'button' => $OUTPUT->render($button),
    ];
}
$ended = [];
foreach (auditors::ended() as $grant) {
    $ended[] = [
        'person' => $name((int) $grant->userid),
        'grantedon' => userdate($grant->timecreated),
        'expires' => userdate($grant->timeexpires),
        'ended' => userdate($grant->timeended),
        'reason' => get_string('auditor:reason:' . $grant->endreason, 'local_ltqaudit'),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('auditors', 'local_ltqaudit'));
if (!$enabled) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqaudit'), \core\output\notification::NOTIFY_INFO);
}
echo $OUTPUT->render_from_template('local_ltqaudit/auditors', [
    'active' => $active,
    'hasactive' => (bool) $active,
    'ended' => $ended,
    'hasended' => (bool) $ended,
]);
if ($enabled) {
    echo $OUTPUT->heading(get_string('auditor:add', 'local_ltqaudit'), 3);
    $form->display();
}
echo $OUTPUT->footer();
