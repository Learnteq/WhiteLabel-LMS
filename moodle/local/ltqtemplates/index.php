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
 * Template library: list, release, take back and delete templates (US-E05-002).
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqtemplates\local\access;
use local_ltqtemplates\local\compat;
use local_ltqtemplates\local\repository;
use local_ltqtemplates\local\starter\installer;

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

require_login(null, false);
$system = context_system::instance();
$url = new moodle_url('/local/ltqtemplates/index.php');
$PAGE->set_url($url);
$PAGE->set_context($system);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('library', 'local_ltqtemplates'));
$PAGE->set_heading(get_string('library', 'local_ltqtemplates'));
$PAGE->add_body_class('local-ltqtemplates-page');
if (has_capability(access::CAP_MANAGE, $system) && compat::feature_enabled(access::FEATURE, $system)) {
    require_once($CFG->libdir . '/adminlib.php');
    admin_externalpage_setup('local_ltqtemplates_library');
    $PAGE->set_heading(get_string('library', 'local_ltqtemplates'));
}

// Rights (US-E05-002 AK4): the core shows its permission message.
access::require_library();

$canmanagesite = has_capability(access::CAP_MANAGE, $system);
if ($action === 'installstarters' && $canmanagesite) {
    require_sesskey();
    \core_php_time_limit::raise();
    $templates = installer::install();
    redirect(
        $url,
        get_string('startersinstalled', 'local_ltqtemplates', count($templates)),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

if ($action !== '' && $id) {
    $template = repository::get($id);
    if (!access::can_manage_template($template)) {
        throw new required_capability_exception($system, access::CAP_MANAGE, 'nopermissions', '');
    }
    access::require_change($template);
    $name = format_string($template->name, true, ['context' => $system]);
    if ($action === 'delete' && !optional_param('confirm', 0, PARAM_BOOL)) {
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('deleteconfirm', 'local_ltqtemplates', $name),
            new moodle_url($url, ['action' => 'delete', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
            $url
        );
        echo $OUTPUT->footer();
        exit;
    }
    require_sesskey();
    if ($action === 'delete') {
        repository::delete($id);
        redirect($url, get_string('deleted', 'local_ltqtemplates', $name), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $statuses = ['release' => repository::PUBLISHED, 'retire' => repository::RETIRED];
    if (!isset($statuses[$action])) {
        throw new moodle_exception('invalidaction', 'local_ltqtemplates');
    }
    if ($action === 'release') {
        // Releasing needs the right in every category of the template (QA-T0.1.0-001).
        access::require_release(array_keys(repository::categories((int) $template->id)));
    }
    repository::set_status($template, $statuses[$action]);
    redirect($url, get_string('statuschanged', 'local_ltqtemplates', (object) [
        'name' => $name,
        'status' => get_string('status_' . $statuses[$action], 'local_ltqtemplates'),
    ]), null, \core\output\notification::NOTIFY_SUCCESS);
}

$templates = array_filter(repository::all_with_versions(), [access::class, 'can_manage_template']);
$categorynames = core_course_category::make_categories_list();
$rows = [];
foreach ($templates as $template) {
    $categories = [];
    foreach ($template->categories as $categoryid => $release) {
        $categories[] = $categoryid === 0
            ? get_string('allcategories', 'local_ltqtemplates')
            : ($categorynames[$categoryid] ?? get_string('unknowncategory', 'local_ltqtemplates', $categoryid));
    }
    $actions = [];
    if (access::can_change($template)) {
        $actions[] = ['url' => (new moodle_url('/local/ltqtemplates/edit.php', ['id' => $template->id]))->out(false),
            'label' => get_string('edittemplate', 'local_ltqtemplates', format_string(
                $template->name,
                true,
                ['context' => $system]
            )), 'text' => get_string('edit'), 'link' => true];
        if (
            $template->status !== repository::PUBLISHED && $template->currentversion
            && access::can_release_all(array_keys($template->categories))
        ) {
            $actions[] = ['url' => (new moodle_url($url, ['action' => 'release', 'id' => $template->id]))->out(false),
                'text' => get_string('release', 'local_ltqtemplates'), 'sesskey' => sesskey(), 'action' => 'release',
                'label' => get_string('releasetemplate', 'local_ltqtemplates', format_string(
                    $template->name,
                    true,
                    ['context' => $system]
                )),
                'id' => $template->id, 'button' => true];
        }
        if ($template->status === repository::PUBLISHED) {
            $actions[] = ['url' => (new moodle_url($url, ['action' => 'retire', 'id' => $template->id]))->out(false),
                'text' => get_string('retire', 'local_ltqtemplates'), 'sesskey' => sesskey(), 'action' => 'retire',
                'label' => get_string('retiretemplate', 'local_ltqtemplates', format_string(
                    $template->name,
                    true,
                    ['context' => $system]
                )),
                'id' => $template->id, 'button' => true];
        }
        $actions[] = ['url' => (new moodle_url($url, ['action' => 'delete', 'id' => $template->id]))->out(false),
            'label' => get_string('deletetemplate', 'local_ltqtemplates', format_string(
                $template->name,
                true,
                ['context' => $system]
            )), 'text' => get_string('delete'), 'link' => true];
    }
    $source = null;
    if (!empty($template->sourcecourseid)) {
        $source = [
            'url' => (new moodle_url('/course/view.php', ['id' => $template->sourcecourseid]))->out(false),
            'publishurl' => (new moodle_url('/local/ltqtemplates/publish.php', ['id' => $template->sourcecourseid]))
                ->out(false),
        ];
    }
    $rows[] = [
        'id' => $template->id,
        'name' => format_string($template->name, true, ['context' => $system]),
        'status' => get_string('status_' . $template->status, 'local_ltqtemplates'),
        'statuskey' => $template->status,
        'version' => (int) $template->currentversion,
        'size' => get_string('templatesizeshort', 'local_ltqtemplates', (object) [
            'sections' => (int) $template->sectioncount,
            'activities' => (int) $template->activitycount,
        ]),
        'categories' => implode(', ', $categories) ?: get_string('nocategories', 'local_ltqtemplates'),
        'timemodified' => userdate((int) $template->timemodified, get_string('strftimedatetimeshort', 'langconfig')),
        'source' => $source,
        'actions' => $actions,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ltqtemplates/library', [
    'rows' => $rows,
    'hasrows' => !empty($rows),
    'actionurl' => $url->out(false),
    'starterspending' => $canmanagesite && installer::is_pending(),
    'sesskey' => sesskey(),
]);
echo $OUTPUT->footer();
