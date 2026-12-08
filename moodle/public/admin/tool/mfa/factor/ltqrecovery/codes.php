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
 * Page of the recovery codes: status, renewed confirmation, generation and one-time display (US-E16-006 AK2).
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../../config.php');

use factor_ltqrecovery\form\generate_form;
use factor_ltqrecovery\local\code_manager;
use factor_ltqrecovery\local\compat;
use factor_ltqrecovery\local\reauth;

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('error:isguestuser', 'tool_mfa');
}

$action = optional_param('action', '', PARAM_ALPHA);

$url = new moodle_url('/admin/tool/mfa/factor/ltqrecovery/codes.php');
$preferencesurl = new moodle_url('/admin/tool/mfa/user_preferences.php');
$context = context_user::instance($USER->id);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_cacheable(false);
$title = get_string('codespage', 'factor_ltqrecovery');
$PAGE->set_title($title);
if ($node = $PAGE->settingsnav->find('usercurrentsettings', null)) {
    $PAGE->navbar->add($node->get_content(), $node->action());
}
$PAGE->navbar->add(get_string('preferences:header', 'tool_mfa'), $preferencesurl);
$PAGE->navbar->add($title);

$factor = \tool_mfa\plugininfo\factor::get_factor(code_manager::FACTOR);
if (!$factor || !$factor->is_enabled() || !compat::mfa_enabled()) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title);
    echo $OUTPUT->notification(get_string('notavailable', 'factor_ltqrecovery'), 'info', false);
    echo $OUTPUT->continue_button($preferencesurl);
    echo $OUTPUT->footer();
    die;
}

$method = reauth::get_method($USER);

if ($action === 'relogin') {
    // Sign out and in again; afterwards the person returns to this page.
    require_sesskey();
    require_logout();
    $SESSION->wantsurl = $url->out(false);
    redirect(get_login_url());
}

$hasset = code_manager::count_total((int) $USER->id) > 0;
$cangenerate = code_manager::can_generate($USER);
$needsrelogin = ($method === reauth::METHOD_RECENTLOGIN && !reauth::is_login_recent($USER)) || reauth::is_blocked();

$form = null;
$codes = null;
if ($cangenerate && !$needsrelogin) {
    $form = new generate_form($url, ['user' => $USER, 'method' => $method, 'regenerate' => $hasset]);
    if ($form->is_cancelled()) {
        redirect($preferencesurl);
    }
    if ($form->get_data()) {
        $codes = code_manager::regenerate($USER);
        reauth::consume_token();
    } else if (reauth::is_blocked()) {
        $form = null;
        $needsrelogin = true;
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);

if ($codes !== null) {
    // The only place where the codes appear in plain text.
    $site = format_string($SITE->fullname, true, ['context' => context_system::instance()]);
    $items = [];
    foreach ($codes as $index => $code) {
        $items[] = ['number' => $index + 1, 'code' => $code, 'spelled' => code_manager::spell($code)];
    }
    $data = [
        'codes' => $items,
        'count' => count($codes),
        'doneurl' => $preferencesurl->out(false),
        'filename' => clean_filename(get_string('filename', 'factor_ltqrecovery')) . '.txt',
        'fileheading' => get_string('fileheading', 'factor_ltqrecovery', (object) [
            'site' => $site,
            'url' => $CFG->wwwroot,
            'time' => userdate(time(), get_string('strftimedatetime', 'langconfig')),
        ]),
    ];
    echo $OUTPUT->render_from_template('factor_ltqrecovery/codes', $data);
    $PAGE->requires->js_call_amd('factor_ltqrecovery/codes', 'init', ['factor-ltqrecovery-codes']);
    echo $OUTPUT->footer();
    die;
}

$remaining = code_manager::count_remaining((int) $USER->id);
$generated = code_manager::get_generated_time((int) $USER->id);
$status = [
    'intro' => get_string('intro', 'factor_ltqrecovery', code_manager::get_code_count()),
    'hasset' => $hasset,
    'remainingtext' => get_string('statusremainingvalue', 'factor_ltqrecovery', (object) [
        'remaining' => $remaining,
        'total' => code_manager::count_total((int) $USER->id),
    ]),
    'generated' => $generated ? userdate($generated, get_string('strftimedatetime', 'langconfig')) : '',
    'warn' => $hasset && $remaining <= code_manager::get_warn_threshold(),
    'warntext' => get_string(code_manager::warning_key($remaining), 'factor_ltqrecovery', $remaining),
];
echo $OUTPUT->render_from_template('factor_ltqrecovery/status', $status);

if (!$cangenerate) {
    $key = compat::is_loggedinas() ? 'error:loggedinas' : 'error:nootherfactor';
    echo $OUTPUT->notification(get_string($key, 'factor_ltqrecovery'), 'info', false);
    echo $OUTPUT->continue_button($preferencesurl);
} else if ($needsrelogin) {
    $key = reauth::is_blocked() ? 'reloginblocked' : 'reloginneeded';
    echo html_writer::tag('p', get_string($key, 'factor_ltqrecovery', format_time(reauth::get_window())));
    echo $OUTPUT->single_button(
        new moodle_url($url, ['action' => 'relogin', 'sesskey' => sesskey()]),
        get_string('relogin', 'factor_ltqrecovery'),
        'post',
        ['type' => single_button::BUTTON_PRIMARY]
    );
} else {
    if ($hasset) {
        echo html_writer::tag('p', get_string('regeneratewarning', 'factor_ltqrecovery'), ['class' => 'alert alert-warning']);
    }
    echo html_writer::tag('h3', get_string('confirmheading', 'factor_ltqrecovery'), ['class' => 'h4']);
    $form->display();
}

echo $OUTPUT->footer();
