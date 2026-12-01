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
 * Visual editor of a builder page (ADR-0015 decision 7, Screen 07, OP-7.B03).
 *
 * The editor is a set of AMD modules on the reactive library of the core. It uses the web services of the plugin
 * only; the server validates, checks, renders and stores every document.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\local\compat;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\output\admin;

require_login();

$id = required_param('id', PARAM_INT);
$page = page_manager::get_page($id);
$url = new moodle_url('/local/ltqbuilder/editor.php', ['id' => $id]);
if (!admin::setup($url, $page)) {
    exit;
}
$context = $page->get_context();
$title = admin::page_title($page);
$PAGE->navbar->add(get_string('editor', 'local_ltqbuilder'), $url);
$PAGE->set_title(get_string('editorof', 'local_ltqbuilder', admin::page_title_html($page)));
$PAGE->add_body_class('ltq-editor-page');

// The options of the rich text editor are too long for js_call_amd(); the template passes them as data attribute.
$richtext = compat::richtext_options($context);
$PAGE->requires->js_call_amd('local_ltqbuilder/editor', 'init', ['#ltq-editor', $id, (int) $USER->id]);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ltqbuilder/editor/editor', [
    'pageid' => $id,
    'title' => $title,
    'kind' => get_string('kind:' . $page->get('kind'), 'local_ltqbuilder'),
    'overviewurl' => (new moodle_url('/local/ltqbuilder/view.php', ['id' => $id]))->out(false),
    'experturl' => has_capability('local/ltqbuilder:managepages', $context)
        ? (new moodle_url('/local/ltqbuilder/edit.php', ['id' => $id]))->out(false) : '',
    'previewtitle' => get_string('previewtitle', 'local_ltqbuilder', $title),
    'richtext' => $richtext !== null ? json_encode($richtext) : '',
]);
echo $OUTPUT->footer();
