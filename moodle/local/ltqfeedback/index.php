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
 * Page "My feedback": released grades and feedback of the current person across courses (US-E06-007).
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ltqfeedback\local\access;
use local_ltqfeedback\local\compat;
use local_ltqfeedback\local\listing;
use local_ltqfeedback\local\seen;

require_once(__DIR__ . '/../../config.php');

$courseid = optional_param('courseid', 0, PARAM_INT);
$period = optional_param('period', 'all', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);
if (!array_key_exists($period, listing::PERIODS)) {
    $period = 'all';
}
$courseid = max(0, $courseid);
$page = max(0, $page);

$context = context_system::instance();
$url = new moodle_url('/local/ltqfeedback/index.php', array_filter([
    'courseid' => $courseid,
    'period' => $period === 'all' ? null : $period,
    'page' => $page,
]));
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_pagetype('local-ltqfeedback-index');

require_login(null, false);
access::require_view();

$title = get_string('myfeedback', 'local_ltqfeedback');
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->navbar->add($title, new moodle_url('/local/ltqfeedback/index.php'));

$userid = (int) $USER->id;
$now = compat::now();
$perpage = listing::PERPAGE_DEFAULT;
$data = listing::get($userid, $courseid, listing::period_start($period, $now), 0, $page, $perpage);

// The visit counts as seen only on the first page without filters, so that new entries of other courses or pages
// stay marked until the person sees the complete list.
if ($courseid === 0 && $period === 'all' && $page === 0) {
    seen::set($userid, $now);
}

echo $OUTPUT->header();
echo $OUTPUT->render(new \local_ltqfeedback\output\page($data, $courseid, $period, $page, $perpage));
echo $OUTPUT->footer();
