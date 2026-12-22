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
 * Form for reporting a barrier (US-E18-006), reachable without login from the footer of every page.
 *
 * The parameters page and pagetype come from the footer link of the concerned page. The address is only taken over
 * for pages of this site; the page never forwards to it. After the report the page shows the reference number from
 * the session (post, redirect, get), so that reloading sends nothing twice.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Feedback mechanism, required by law also without an account.
require(__DIR__ . '/../../config.php');

use local_ltqa11y\local\compat;
use local_ltqa11y\local\report;
use local_ltqa11y\local\spam_guard;
use local_ltqa11y\local\statement;

$page = optional_param('page', '', PARAM_RAW_TRIMMED);
$pagetype = optional_param('pagetype', '', PARAM_ALPHANUMEXT);
$sent = optional_param('sent', 0, PARAM_BOOL);

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/ltqa11y/report.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_cacheable(false);
$PAGE->set_title(get_string('reporttitle', 'local_ltqa11y'));
$PAGE->set_heading(get_string('reporttitle', 'local_ltqa11y'));
$PAGE->navbar->add(get_string('reporttitle', 'local_ltqa11y'));

if (!compat::feature_enabled()) {
    throw new moodle_exception('featuredisabled', 'local_ltqa11y');
}

$statementurl = get_config('local_ltqa11y', 'haspublished') ? new moodle_url('/local/ltqa11y/statement.php') : null;

if ($sent && !empty($SESSION->local_ltqa11y_receipt)) {
    $receipt = $SESSION->local_ltqa11y_receipt;
    $PAGE->set_title(get_string('receipt_title', 'local_ltqa11y'));
    $PAGE->set_heading(get_string('receipt_title', 'local_ltqa11y'));
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('local_ltqa11y/receipt', [
        'reference' => $receipt['reference'],
        'contactnote' => get_string('receipt_contact_' . $receipt['contact'], 'local_ltqa11y'),
        'pageurl' => report::clean_page_url((string) $receipt['page']),
        'statementurl' => $statementurl ? $statementurl->out(false) : '',
    ]);
    echo $OUTPUT->footer();
    die();
}

$loggedin = isloggedin() && !isguestuser();
$form = new \local_ltqa11y\form\report_form(null, [
    'loggedin' => $loggedin,
    'token' => spam_guard::issue_token(),
]);
$form->set_data([
    'page' => report::clean_page_url($page),
    'pagetype' => report::clean_pagetype($pagetype),
]);

if ($data = $form->get_data()) {
    $data->lang = current_language();
    $data->url = (string) $data->page;
    $created = report::create($data, $loggedin ? (int) $USER->id : 0);
    if (!empty($created->contactemail)) {
        // Above the site limit no confirmation is mailed; the receipt must not promise one.
        $contact = spam_guard::notification_mode($created) === 'single' ? 'email' : 'emaillater';
    } else if (!empty($created->userid)) {
        $contact = 'account';
    } else {
        $contact = 'none';
    }
    $SESSION->local_ltqa11y_receipt = [
        'reference' => $created->reference,
        'page' => (string) $created->url,
        'contact' => $contact,
    ];
    redirect(new moodle_url('/local/ltqa11y/report.php', ['sent' => 1]));
}

echo $OUTPUT->header();
$form->display();
if ($statementurl) {
    echo html_writer::tag('p', html_writer::link($statementurl, get_string('statementlink', 'local_ltqa11y')));
}
echo $OUTPUT->footer();
