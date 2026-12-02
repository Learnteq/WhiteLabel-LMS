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
 * Editor of the accessibility statement per language with suggestion, preview, publication and history (US-E18-005).
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqa11y\form\statement_form;
use local_ltqa11y\local\compat;
use local_ltqa11y\local\statement;

$languages = compat::languages();
$lang = optional_param('edlang', current_language(), PARAM_LANG);
if (!array_key_exists($lang, $languages)) {
    $lang = array_key_first($languages);
}
$suggest = optional_param('suggest', 0, PARAM_BOOL);
$action = optional_param('action', '', PARAM_ALPHA);

$url = new moodle_url('/local/ltqa11y/edit.php', ['edlang' => $lang]);
admin_externalpage_setup('local_ltqa11y_statement', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqa11y:managestatement', $context);

if ($action === 'discard' && confirm_sesskey()) {
    statement::discard_draft($lang);
    redirect($url, get_string('draftdiscarded', 'local_ltqa11y'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$doc = statement::get_working_document($lang);
$added = null;
if ($suggest) {
    $doc = statement::suggest($doc, $lang);
    $added = (int) $doc['added'];
    unset($doc['added']);
}
$submittedcount = optional_param('limitationrepeats', 0, PARAM_INT);
$form = new statement_form($url, ['limitationcount' => max($submittedcount, count($doc['limitations']) + 1)]);

if ($form->is_cancelled()) {
    redirect($url);
} else if ($data = $form->get_data()) {
    $document = statement_form::data_to_document($data, $lang);
    statement::save_draft($lang, $document, (int) $USER->id);
    if (!empty($data->publish)) {
        $published = statement::publish($lang, (int) $USER->id);
        redirect(
            $url,
            get_string('published', 'local_ltqa11y', (int) $published->version),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    redirect($url, get_string('draftsaved', 'local_ltqa11y'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$form->set_data(statement_form::document_to_data($doc));

$current = statement::get_current($lang, false);
$draft = statement::get_draft($lang);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editstatement', 'local_ltqa11y'));
if (!compat::feature_enabled()) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqa11y'), \core\output\notification::NOTIFY_WARNING);
}
echo $OUTPUT->single_select(
    new moodle_url('/local/ltqa11y/edit.php'),
    'edlang',
    $languages,
    $lang,
    null,
    'local-ltqa11y-lang',
    ['label' => get_string('statementlanguage', 'local_ltqa11y')]
);

$state = [];
$dateformat = get_string('strftimedatetime', 'langconfig');
$state[] = $current
    ? get_string('statecurrent', 'local_ltqa11y', (object) [
        'version' => (int) $current->version,
        'date' => userdate((int) $current->timepublished, $dateformat),
    ])
    : get_string('statenone', 'local_ltqa11y');
if ($draft) {
    $state[] = get_string('statedraft', 'local_ltqa11y', (int) $draft->version);
}
echo html_writer::tag('p', implode(' ', $state), ['id' => 'local-ltqa11y-state']);

$actions = [];
$actions[] = $OUTPUT->single_button(new moodle_url($url, ['suggest' => 1]), get_string('suggest', 'local_ltqa11y'), 'get');
if ($draft) {
    $actions[] = html_writer::link(new moodle_url('/local/ltqa11y/statement.php', ['edlang' => $lang,
        'version' => $draft->version]), get_string('previewdraft', 'local_ltqa11y'), ['class' => 'btn btn-secondary']);
    $actions[] = $OUTPUT->single_button(new moodle_url($url, ['action' => 'discard']), get_string(
        'discarddraft',
        'local_ltqa11y'
    ), 'post');
}
if ($current) {
    $actions[] = html_writer::link(new moodle_url('/local/ltqa11y/statement.php'), get_string(
        'viewpublished',
        'local_ltqa11y'
    ), ['class' => 'btn btn-secondary']);
}
echo html_writer::div(implode(' ', $actions), 'local-ltqa11y-actions');
echo html_writer::tag('p', get_string('suggest_help', 'local_ltqa11y'), ['class' => 'local-ltqa11y-hint']);

if ($added !== null) {
    echo $OUTPUT->notification(get_string('suggestionadded', 'local_ltqa11y', $added), \core\output\notification::NOTIFY_INFO);
}

$form->display();

$versions = statement::get_versions($lang);
if ($versions) {
    echo $OUTPUT->heading(get_string('history', 'local_ltqa11y'), 3);
    $table = new html_table();
    $table->caption = get_string('historycaption', 'local_ltqa11y', $languages[$lang]);
    $table->head = [get_string('version'), get_string('status', 'local_ltqa11y'), get_string('publishedon', 'local_ltqa11y'),
        get_string('actions')];
    foreach ($versions as $version) {
        $table->data[] = [
            (int) $version->version,
            get_string('statementstatus:' . $version->status, 'local_ltqa11y'),
            $version->timepublished ? userdate((int) $version->timepublished, $dateformat) : '',
            html_writer::link(new moodle_url('/local/ltqa11y/statement.php', ['edlang' => $lang,
                'version' => $version->version]), get_string('viewversion', 'local_ltqa11y', (int) $version->version)),
        ];
    }
    echo html_writer::div(html_writer::table($table), 'local-ltqa11y-tablewrap', ['tabindex' => 0, 'role' => 'region',
        'aria-label' => get_string('history', 'local_ltqa11y')]);
}
echo $OUTPUT->footer();
