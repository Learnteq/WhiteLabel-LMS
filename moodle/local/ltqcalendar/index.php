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
 * Page "Subscribe to calendar" (US-E09-003): a person creates or replaces the subscription address of the own calendar.
 *
 * The address is shown once, in the answer to the request that created it, because the table stores only a hash of
 * the key. Creating and replacing works without JavaScript.
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ltqcalendar\local\access;
use local_ltqcalendar\local\token;

require_once(__DIR__ . '/../../config.php');

$action = optional_param('action', '', PARAM_ALPHA);

$url = new moodle_url('/local/ltqcalendar/index.php');
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_pagetype('local-ltqcalendar-index');

require_login(null, false);
access::require_view();

$title = get_string('subscribetitle', 'local_ltqcalendar');
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->navbar->add(get_string('calendar', 'calendar'), new moodle_url('/calendar/view.php', ['view' => 'month']));
$PAGE->navbar->add($title, $url);

$userid = (int) $USER->id;
if ($action === 'reset' && data_submitted()) {
    require_sesskey();
    // Redirect after the change, so that reloading the page does not replace the address again. The address waits in
    // the session for the one page that shows it.
    $SESSION->local_ltqcalendar_newurl = token::url(token::reset($userid))->out(false);
    redirect($url);
}
$newurl = $SESSION->local_ltqcalendar_newurl ?? null;
unset($SESSION->local_ltqcalendar_newurl);

$PAGE->requires->js_call_amd('core/copy_to_clipboard');

echo $OUTPUT->header();
echo $OUTPUT->render(new \local_ltqcalendar\output\page(token::get($userid), $newurl));
echo $OUTPUT->footer();
