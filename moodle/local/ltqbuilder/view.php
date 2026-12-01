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
 * Page overview: accessibility checks, publication and preview (US-E13-008, US-E13-009).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\preview_token;
use local_ltqbuilder\output\admin;

require_login();

$id = required_param('id', PARAM_INT);
$page = page_manager::get_page($id);
$url = new moodle_url('/local/ltqbuilder/view.php', ['id' => $id]);
if (!admin::setup($url, $page)) {
    exit;
}
$context = $page->get_context();
$canpublish = has_capability('local/ltqbuilder:publish', $context);
$action = optional_param('action', '', PARAM_ALPHA);

if ($action === 'publish') {
    require_sesskey();
    require_capability('local/ltqbuilder:publish', $context);
    // The revision the person checked on this page; another revision saved in the meantime is not published.
    $revisionid = required_param('revisionid', PARAM_INT);
    try {
        $revision = page_manager::publish($page, (int) $USER->id, $revisionid);
        redirect($url, get_string('pagepublished', 'local_ltqbuilder'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (moodle_exception $e) {
        if (!in_array($e->errorcode, ['publishblocked', 'locked', 'conflict', 'locktimeout'], true)) {
            throw $e;
        }
        $message = match ($e->errorcode) {
            'publishblocked' => admin::blocked_message(page_manager::check($page)),
            'conflict' => get_string('publishconflict', 'local_ltqbuilder'),
            default => $e->getMessage(),
        };
        // Notifications print their message as HTML; the message quotes values of the document.
        redirect($url, s($message), null, \core\output\notification::NOTIFY_ERROR);
    }
} else if ($action === 'check') {
    require_sesskey();
    page_manager::check($page);
    redirect($url, get_string('checkdone', 'local_ltqbuilder'), null, \core\output\notification::NOTIFY_INFO);
}

// The check result, the preview and the publication all refer to the same revision.
$draft = page_manager::get_draft($page);
$result = page_manager::check($page, $draft);
$title = admin::page_title($page);
[$status] = admin::page_status($page);
$published = page_manager::get_published($page);
$lock = page_manager::get_lock($page);
$locked = '';
if ($lock && (int) $lock->get('userid') !== (int) $USER->id) {
    $locked = page_manager::locked_exception($lock)->getMessage();
}
$previewurl = '';
if ($draft) {
    $previewurl = preview_token::url(preview_token::create((int) $id, (int) $draft->get('id'), (int) $USER->id))->out(false);
    $PAGE->requires->js_call_amd('local_ltqbuilder/preview_host', 'init', ['[data-ltq-preview]']);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pagetitle', 'local_ltqbuilder', s($title)));
echo $OUTPUT->render_from_template('local_ltqbuilder/admin/view', [
    'title' => $title,
    'status' => $status,
    'published' => $published ? get_string('publishedrevision', 'local_ltqbuilder', (object) [
        'id' => $published->get('id'),
        'time' => userdate($published->get('timemodified')),
    ]) : '',
    'locked' => $locked,
    'checkhtml' => $OUTPUT->render_from_template('local_ltqbuilder/admin/check_result', admin::check_context($result)),
    'haserrors' => $result->has_errors(),
    'blockedmessage' => admin::blocked_message($result),
    'canpublish' => $canpublish && $draft !== null,
    'revisionid' => $draft ? (int) $draft->get('id') : 0,
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'editorurl' => (new moodle_url('/local/ltqbuilder/editor.php', ['id' => $id]))->out(false),
    'editurl' => has_capability('local/ltqbuilder:managepages', $context)
        ? (new moodle_url('/local/ltqbuilder/edit.php', ['id' => $id]))->out(false) : '',
    'revisionsurl' => (new moodle_url('/local/ltqbuilder/revisions.php', ['id' => $id]))->out(false),
    'previewurl' => $previewurl,
    'previewtitle' => get_string('previewtitle', 'local_ltqbuilder', $title),
]);
echo $OUTPUT->footer();
