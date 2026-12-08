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
 * Create a course from a template (US-E05-001).
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqtemplates\local\access;
use local_ltqtemplates\local\compat;
use local_ltqtemplates\local\creator;
use local_ltqtemplates\local\repository;

$categoryid = optional_param('category', 0, PARAM_INT);
$templateid = optional_param('template', 0, PARAM_INT);

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('Guests cannot create courses.');
}

$params = array_filter(['category' => $categoryid, 'template' => $templateid]);
$url = new moodle_url('/local/ltqtemplates/create.php', $params);
$context = context_system::instance();
if ($categoryid) {
    core_course_category::get($categoryid);
    $context = context_coursecat::instance($categoryid);
}
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('createfromtemplate', 'local_ltqtemplates'));
$PAGE->set_heading(get_string('createfromtemplate', 'local_ltqtemplates'));
$PAGE->add_body_class('local-ltqtemplates-page');

// Rights in the category of the link, or in at least one category (US-E05-002 AK4).
if ($categoryid) {
    if (!compat::feature_enabled(access::FEATURE, $context)) {
        throw new moodle_exception('featuredisabled', 'local_ltqtemplates');
    }
    require_capability(access::CAP_USE, $context);
    require_capability('moodle/course:create', $context);
}
$categories = access::target_categories();
if (!$categories) {
    if (!compat::feature_enabled(access::FEATURE, $context)) {
        throw new moodle_exception('featuredisabled', 'local_ltqtemplates');
    }
    throw new required_capability_exception($context, 'moodle/course:create', 'nopermissions', '');
}
$returnurl = $categoryid
    ? new moodle_url('/course/index.php', ['categoryid' => $categoryid])
    : new moodle_url('/my/courses.php');

$templates = access::available_templates();
if (!$templates) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('notemplates', 'local_ltqtemplates'), 'info', false);
    echo $OUTPUT->continue_button($returnurl);
    echo $OUTPUT->footer();
    exit;
}

$form = new \local_ltqtemplates\form\create_form($url, [
    'templates' => $templates,
    'categories' => $categories,
    'previews' => repository::preview_files(),
]);
$defaults = ['category' => isset($categories[$categoryid]) ? $categoryid : array_key_first($categories)];
if ($templateid && isset($templates[$templateid])) {
    $defaults['template'] = $templateid;
    if (!in_array($defaults['category'], $templates[$templateid]->targets, true)) {
        $defaults['category'] = reset($templates[$templateid]->targets);
    }
}
$form->set_data($defaults);

if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $result = creator::create(
        (int) $data->template,
        (string) $data->fullname,
        (string) ($data->shortname ?? ''),
        (int) $data->category
    );
    $message = get_string('coursecreated', 'local_ltqtemplates', (object) [
        'template' => format_string($result['template']->name, true, ['context' => context_system::instance()]),
        'sections' => $result['sections'],
        'activities' => $result['activities'],
    ]);
    redirect(
        new moodle_url('/course/view.php', ['id' => $result['course']->id]),
        $message,
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('createintro', 'local_ltqtemplates'), ['id' => 'local-ltqtemplates-createintro']);
echo html_writer::start_div('local-ltqtemplates', ['id' => 'local-ltqtemplates-create']);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
