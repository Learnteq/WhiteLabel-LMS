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
 * Import of a page package (ZIP) as a new page or as a new draft revision of an existing page (US-E20-004).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\form\import_form;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\transfer\importer;
use local_ltqbuilder\output\admin;
use local_ltqbuilder\persistent\page;

require_login();

$url = new moodle_url('/local/ltqbuilder/import.php');
if (!admin::setup($url, null, 'local/ltqbuilder:managepages')) {
    exit;
}
$context = context_system::instance();
$PAGE->navbar->add(get_string('importpage', 'local_ltqbuilder'), $url);

$targets = [0 => get_string('importnewpage', 'local_ltqbuilder')];
foreach (page::get_records(['contextid' => $context->id], 'kind, lang') as $page) {
    $targets[(int) $page->get('id')] = get_string('importintopage', 'local_ltqbuilder', admin::page_title($page));
}
$form = new import_form($url, ['targets' => $targets]);
$index = new moodle_url('/local/ltqbuilder/index.php');
if ($form->is_cancelled()) {
    redirect($index);
}
$error = '';
if ($data = $form->get_data()) {
    $path = $form->save_temp_file('package');
    try {
        $target = (int) $data->target ? page_manager::get_page((int) $data->target) : null;
        $page = importer::import((string) $path, $target, (int) $USER->id);
        redirect(
            new moodle_url('/local/ltqbuilder/view.php', ['id' => $page->get('id')]),
            get_string('importdone', 'local_ltqbuilder'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (moodle_exception $e) {
        if (
            !in_array($e->errorcode, ['importinvalid', 'documentinvalid', 'pageexists', 'locked', 'invalidjson', 'invalidpage',
                'documenttoolarge', 'schemaversionunsupported', 'locktimeout'], true)
        ) {
            throw $e;
        }
        $error = $e->getMessage();
    } finally {
        if ($path) {
            @unlink($path);
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('importpage', 'local_ltqbuilder'));
if ($error !== '') {
    echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR);
}
echo html_writer::tag('p', get_string('importpage_intro', 'local_ltqbuilder'));
$form->display();
echo $OUTPUT->footer();
