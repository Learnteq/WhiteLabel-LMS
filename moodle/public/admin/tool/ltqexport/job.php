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
 * Status page of an export job (US-E20-002 AK1): progress, status per course, package and expiry. Only the person who
 * started the job sees it.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');

use tool_ltqexport\local\access;
use tool_ltqexport\local\compat;
use tool_ltqexport\local\job;

$id = required_param('id', PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);

require_login();
$url = new moodle_url('/admin/tool/ltqexport/job.php', ['id' => $id]);
$record = job::get($id);
$context = $record ? job::context($record) : context_system::instance();
$PAGE->set_url($url);
$PAGE->set_context($context);
if ($context->contextlevel == CONTEXT_COURSECAT) {
    $PAGE->set_category_by_id($context->instanceid);
}
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('jobstatus', 'tool_ltqexport'));
$PAGE->set_heading(get_string('pluginname', 'tool_ltqexport'));

if (!compat::feature_enabled()) {
    throw new moodle_exception('featuredisabled', 'tool_ltqexport');
}
if (!$record || !access::can_access_job($record, (int) $USER->id)) {
    throw new moodle_exception('error_nojob', 'tool_ltqexport');
}
$PAGE->navbar->add(get_string('pluginname', 'tool_ltqexport'), \tool_ltqexport\output\job_page::start_url($record));
$PAGE->navbar->add(get_string('jobstatus', 'tool_ltqexport'), $url);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('jobstatus', 'tool_ltqexport'));
echo $OUTPUT->render_from_template(
    'tool_ltqexport/job',
    (new \tool_ltqexport\output\job_page($record, $page, $url))->export_for_template($OUTPUT)
);
echo $OUTPUT->footer();
