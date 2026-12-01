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
 * List of builder pages, creation of the front page and the login page from their templates (US-E13-001,
 * US-E13-006).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\output\admin;
use local_ltqbuilder\persistent\page;

require_login();

$url = new moodle_url('/local/ltqbuilder/index.php');
if (!admin::setup($url, null)) {
    exit;
}
$context = context_system::instance();
$canmanage = has_capability('local/ltqbuilder:managepages', $context);
$action = optional_param('action', '', PARAM_ALPHA);

if ($action === 'createfrontpage') {
    require_sesskey();
    require_capability('local/ltqbuilder:managepages', $context);
    if (page_manager::find_page($context, 'frontpage', '') === null) {
        $title = format_string($SITE->fullname, true, ['context' => $context, 'escape' => false]);
        $page = page_manager::create_page(
            $context,
            'frontpage',
            '',
            document::empty_frontpage($title, current_language()),
            (int) $USER->id
        );
        redirect(
            new moodle_url('/local/ltqbuilder/view.php', ['id' => $page->get('id')]),
            get_string('pagecreated', 'local_ltqbuilder'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    redirect($url);
} else if ($action === 'createloginpage') {
    require_sesskey();
    require_capability('local/ltqbuilder:managepages', $context);
    if (page_manager::find_page($context, 'login', '') === null) {
        $page = page_manager::create_page(
            $context,
            'login',
            '',
            document::empty_loginpage(get_string('loginpage_welcome', 'local_ltqbuilder'), current_language()),
            (int) $USER->id
        );
        redirect(
            new moodle_url('/local/ltqbuilder/view.php', ['id' => $page->get('id')]),
            get_string('pagecreated', 'local_ltqbuilder'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    redirect($url);
}

$pages = [];
$hasfrontpage = false;
$hasloginpage = false;
foreach (page::get_records(['contextid' => $context->id], 'kind, lang') as $page) {
    $hasfrontpage = $hasfrontpage || $page->get('kind') === 'frontpage';
    $hasloginpage = $hasloginpage || $page->get('kind') === 'login';
    [$status, $statusclass] = admin::page_status($page);
    $id = $page->get('id');
    $pages[] = [
        'id' => $id,
        'title' => admin::page_title($page),
        'kind' => get_string('kind:' . $page->get('kind'), 'local_ltqbuilder'),
        'lang' => $page->get('lang') === '' ? get_string('alllanguages', 'local_ltqbuilder') : $page->get('lang'),
        'status' => $status,
        'statusclass' => $statusclass,
        'modified' => userdate($page->get('timemodified')),
        'viewurl' => (new moodle_url('/local/ltqbuilder/view.php', ['id' => $id]))->out(false),
        'revisionsurl' => (new moodle_url('/local/ltqbuilder/revisions.php', ['id' => $id]))->out(false),
        'editurl' => (new moodle_url('/local/ltqbuilder/edit.php', ['id' => $id]))->out(false),
        'exporturl' => (new moodle_url('/local/ltqbuilder/export.php', ['id' => $id]))->out(false),
        'canmanage' => $canmanage,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pages', 'local_ltqbuilder'));
echo $OUTPUT->render_from_template('local_ltqbuilder/admin/pages', [
    'haspages' => $pages !== [],
    'pages' => $pages,
    'cancreate' => $canmanage && !$hasfrontpage,
    'cancreatelogin' => $canmanage && !$hasloginpage,
    'importurl' => $canmanage ? (new moodle_url('/local/ltqbuilder/import.php'))->out(false) : '',
    'startersurl' => has_capability('local/ltqbuilder:managetemplates', $context)
        ? (new moodle_url('/local/ltqbuilder/starters.php'))->out(false) : '',
    'createurl' => $url->out(false),
    'sesskey' => sesskey(),
]);
echo $OUTPUT->footer();
