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
 * Start page of the course export: form to start an export and the list of the own exports (US-E20-002).
 *
 * Without the parameter categoryid the page is part of the site administration (right in the system context); with
 * it, the page belongs to the category, for people with the right only there.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use tool_ltqexport\local\access;
use tool_ltqexport\local\compat;

$categoryid = optional_param('categoryid', 0, PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);

$params = $categoryid ? ['categoryid' => $categoryid] : [];
$url = new moodle_url('/admin/tool/ltqexport/index.php', $params);
if ($categoryid) {
    require_login();
    $category = core_course_category::get($categoryid, MUST_EXIST, true);
    $context = context_coursecat::instance($categoryid);
    $PAGE->set_url($url);
    $PAGE->set_context($context);
    $PAGE->set_category_by_id($categoryid);
    $PAGE->set_pagelayout('admin');
    $PAGE->set_title(get_string('pluginname', 'tool_ltqexport'));
    $PAGE->set_heading($category->get_formatted_name());
    require_capability(access::CAP_EXPORT, $context);
} else {
    $context = context_system::instance();
    admin_externalpage_setup('tool_ltqexport', '', null, $url);
}

if (!compat::feature_enabled()) {
    throw new moodle_exception('featuredisabled', 'tool_ltqexport');
}

$categories = access::categories();
if (access::can_export(context_system::instance())) {
    $categories = [0 => get_string('allcourses', 'tool_ltqexport')] + $categories;
}
$form = new \tool_ltqexport\form\start_form($url, [
    'categories' => $categories,
    'categoryid' => $categoryid,
    'contextcategory' => $categoryid,
    'userdata' => access::can_export_userdata($context),
]);

if ($data = $form->get_data()) {
    $job = access::start(\tool_ltqexport\form\start_form::to_request($data), (int) $USER->id);
    redirect(
        new moodle_url('/admin/tool/ltqexport/job.php', ['id' => $job->id]),
        get_string('jobstarted', 'tool_ltqexport', (int) $job->itemcount),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'tool_ltqexport'));
echo html_writer::tag('p', get_string('intro', 'tool_ltqexport'), ['class' => 'tool-ltqexport-intro']);
echo html_writer::start_tag('section', ['class' => 'tool-ltqexport-start', 'aria-labelledby' => 'tool-ltqexport-start-heading']);
echo $OUTPUT->heading(get_string('newexport', 'tool_ltqexport'), 3, null, 'tool-ltqexport-start-heading');
$form->display();
echo html_writer::end_tag('section');
echo $OUTPUT->render_from_template(
    'tool_ltqexport/jobs',
    (new \tool_ltqexport\output\jobs_list((int) $USER->id, $page, $url))->export_for_template($OUTPUT)
);
echo $OUTPUT->footer();
