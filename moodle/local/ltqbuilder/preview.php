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
 * Preview of a revision, authenticated by a short-lived token instead of the session (requirement N5).
 *
 * The page is meant for an iframe with sandbox="allow-scripts" and without allow-same-origin. It runs without
 * session cookie, renders the revision with the same renderer as the live page in the embedded layout and may
 * only be framed by the site itself.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The preview is authenticated by its token instead of the session.
define('NO_MOODLE_COOKIES', true);

// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\local\feature;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\preview_document;
use local_ltqbuilder\local\preview_fonts;
use local_ltqbuilder\local\preview_token;
use local_ltqbuilder\local\render\page_html;
use local_ltqbuilder\persistent\page;

$token = required_param('token', PARAM_RAW);
$payload = preview_token::verify($token);
$page = $payload ? page::get_record(['id' => $payload['page']]) : null;
if (!$payload || !$page || !preview_token::authorise($payload, $page) || !feature::enabled($page->get_context())) {
    throw new moodle_exception('previewexpired', 'local_ltqbuilder');
}
// An unsaved document of the editor (live preview) or a revision.
$draft = isset($payload['draft']) ? preview_document::load($payload) : null;
if (isset($payload['draft']) && $draft === null) {
    throw new moodle_exception('previewexpired', 'local_ltqbuilder');
}
$revision = $draft === null ? page_manager::get_revision($page, $payload['revision']) : null;
$viewer = preview_document::viewer($payload);

$PAGE->set_context($page->get_context());
$PAGE->set_url(new moodle_url('/local/ltqbuilder/preview.php'));
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string('previewtitle', 'local_ltqbuilder', \local_ltqbuilder\output\admin::page_title_html($page)));
$PAGE->add_body_class('ltq-preview');
$PAGE->requires->js_call_amd('local_ltqbuilder/preview_frame', 'init', [$token]);
// Fonts of the theme through the font endpoint of the plugin: the sandboxed document cannot load them from the
// font script of the core because of CORS (OP-7.B01). The style sheet follows the style sheets of the theme.
if (preview_fonts::has_fonts($PAGE->theme)) {
    $PAGE->requires->css(preview_fonts::css_url($token));
}

if (!headers_sent()) {
    foreach (preview_document::http_headers() as $line) {
        header($line);
    }
}

echo $OUTPUT->header();
echo html_writer::start_tag('main', ['class' => 'ltq-preview-main']);
if ($draft !== null) {
    echo page_html::render_document($page, $draft, $token, $viewer);
} else {
    echo page_html::render($page, $revision, $token, $viewer);
}
echo html_writer::end_tag('main');
echo $OUTPUT->footer();
