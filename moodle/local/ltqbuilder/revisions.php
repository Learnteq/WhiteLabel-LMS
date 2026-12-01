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
 * Revisions of a page and their restoration (US-E13-007).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\output\admin;
use local_ltqbuilder\persistent\revision;

require_login();

$id = required_param('id', PARAM_INT);
$page = page_manager::get_page($id);
$url = new moodle_url('/local/ltqbuilder/revisions.php', ['id' => $id]);
if (!admin::setup($url, $page)) {
    exit;
}
$context = $page->get_context();
$canrestore = has_capability('local/ltqbuilder:publish', $context);

if (optional_param('action', '', PARAM_ALPHA) === 'restore') {
    require_sesskey();
    require_capability('local/ltqbuilder:publish', $context);
    $revisionid = required_param('revisionid', PARAM_INT);
    try {
        $revision = page_manager::restore($page, $revisionid, (int) $USER->id);
    } catch (moodle_exception $e) {
        if (!in_array($e->errorcode, ['locked', 'conflict', 'locktimeout'], true)) {
            throw $e;
        }
        // Notifications print their message as HTML.
        redirect($url, s($e->getMessage()), null, \core\output\notification::NOTIFY_ERROR);
    }
    redirect(
        new moodle_url('/local/ltqbuilder/view.php', ['id' => $id]),
        get_string('revisionrestored', 'local_ltqbuilder', (object) ['from' => $revisionid, 'id' => $revision->get('id')]),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$revisions = page_manager::get_revisions($page);
$userids = array_filter(array_unique(array_map(fn($r) => (int) $r->get('userid'), $revisions)), fn($u) => $u > 0);
$users = $userids ? $DB->get_records_list('user', 'id', $userids) : [];
$rows = [];
$list = array_values($revisions);
foreach ($list as $index => $revision) {
    $previous = $list[$index + 1] ?? null;
    $userid = (int) $revision->get('userid');
    $origin = '';
    if ($userid === revision::USER_SYSTEM) {
        $origin = get_string('systemrevision', 'local_ltqbuilder');
    } else if ($revision->get('restoredfrom')) {
        $origin = get_string('restoredfrom', 'local_ltqbuilder', $revision->get('restoredfrom'));
    }
    if (isset($users[$userid])) {
        $person = fullname($users[$userid]);
    } else if ($userid === revision::USER_SYSTEM) {
        $person = get_string('system', 'local_ltqbuilder');
    } else {
        $person = get_string('removedperson', 'local_ltqbuilder');
    }
    $rows[] = [
        'id' => $revision->get('id'),
        'number' => $revision->get('id'),
        'time' => userdate($revision->get('timecreated')),
        'person' => $person,
        'status' => admin::revision_status($revision),
        'origin' => $origin,
        'changes' => $previous ? admin::diff_text(page_manager::diff($previous, $revision)) : '',
        'canrestore' => $canrestore && (int) $revision->get('id') !== (int) $page->get('draftrevid'),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('revisionsof', 'local_ltqbuilder', admin::page_title_html($page)));
echo $OUTPUT->render_from_template('local_ltqbuilder/admin/revisions', [
    'revisions' => $rows,
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
]);
echo $OUTPUT->footer();
