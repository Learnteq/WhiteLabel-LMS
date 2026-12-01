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
 * Edit the JSON document of a page, only for local/ltqbuilder:managepages (transition until the editor).
 *
 * Opening the page acquires the edit lock. If another person holds it, the page shows the name and opens read
 * only (US-E13-008 AK3).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\form\document_form;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\output\admin;

require_login();

$id = required_param('id', PARAM_INT);
$page = page_manager::get_page($id);
$url = new moodle_url('/local/ltqbuilder/edit.php', ['id' => $id]);
if (!admin::setup($url, $page, 'local/ltqbuilder:managepages')) {
    exit;
}
$context = $page->get_context();
$viewurl = new moodle_url('/local/ltqbuilder/view.php', ['id' => $id]);

$lockmessage = '';
try {
    page_manager::acquire_lock($page, (int) $USER->id);
    $readonly = false;
} catch (moodle_exception $e) {
    if ($e->errorcode !== 'locked') {
        throw $e;
    }
    $lockmessage = $e->getMessage();
    $readonly = true;
}

$form = new document_form($url, ['context' => $context, 'readonly' => $readonly]);
if ($form->is_cancelled()) {
    if (!$readonly) {
        page_manager::release_lock($page, (int) $USER->id);
    }
    redirect($viewurl);
}
if (!$readonly && ($data = $form->get_data())) {
    try {
        // Refuse early, before the working area of the media changes (QA-B0.1.0-011). The uploaded files reach a
        // revision only as immutable copies made by save_draft().
        page_manager::require_saveable($page, (int) $USER->id, (int) $data->baserevision);
        $data = file_postupdate_standard_filemanager(
            $data,
            'media',
            document_form::media_options(),
            $context,
            'local_ltqbuilder',
            media::FILEAREA,
            $id
        );
        $revision = page_manager::save_draft($page, $data->document, (int) $USER->id, (int) $data->baserevision);
    } catch (moodle_exception $e) {
        if (!in_array($e->errorcode, ['conflict', 'locked', 'locktimeout'], true)) {
            throw $e;
        }
        // Notifications print their message as HTML.
        redirect($url, s($e->getMessage()), null, \core\output\notification::NOTIFY_ERROR);
    }
    page_manager::release_lock($page, (int) $USER->id);
    redirect(
        $viewurl,
        get_string('draftsaved', 'local_ltqbuilder', $revision->get('id')),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

if (!$form->is_submitted()) {
    $draft = page_manager::get_draft($page);
    $doc = $draft ? page_manager::load_document($draft) : document::empty_frontpage(admin::page_title($page), current_language());
    $defaults = (object) [
        'id' => $id,
        'baserevision' => $draft ? $draft->get('id') : 0,
        'document' => document::encode($doc, true),
    ];
    $defaults = file_prepare_standard_filemanager(
        $defaults,
        'media',
        document_form::media_options(),
        $context,
        'local_ltqbuilder',
        media::FILEAREA,
        $id
    );
    $form->set_data($defaults);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editdocumentof', 'local_ltqbuilder', admin::page_title_html($page)));
if ($lockmessage !== '') {
    echo html_writer::div(s($lockmessage), 'alert alert-info', ['id' => 'ltq-lock-notice']);
}
if ($form->documenterrors) {
    echo $OUTPUT->render_from_template('local_ltqbuilder/admin/document_errors', [
        'heading' => get_string('documentinvalidheading', 'local_ltqbuilder', count($form->documenterrors)),
        'errors' => array_slice($form->documenterrors, 0, 50),
    ]);
}
echo html_writer::tag('p', get_string('document_intro', 'local_ltqbuilder'));
$form->display();
echo $OUTPUT->footer();
