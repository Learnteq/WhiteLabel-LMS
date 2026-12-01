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
 * Preview of a starter site package before installation (US-E12-011 AK1).
 *
 * Renders the pages of the package with its media and example data. Nothing is written: no category, course, page,
 * file or setting is created. The page is shown inside the preview dialog of starters.php.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\render\page_html;
use local_ltqbuilder\local\starter\package;
use local_ltqbuilder\local\starter\package_media;
use local_ltqbuilder\local\starter\sample;

require_login();
$context = context_system::instance();
require_capability('local/ltqbuilder:managetemplates', $context);
\local_ltqbuilder\local\feature::require_enabled($context);

$package = package::get(required_param('key', PARAM_ALPHANUMEXT));
$pagekey = optional_param('page', 'frontpage', PARAM_ALPHANUMEXT);
$title = package::text($package->manifest->title);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/ltqbuilder/starterpreview.php', ['key' => $package->get_key(), 'page' => $pagekey]));
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string('starterpreviewof', 'local_ltqbuilder', $title));

$sample = new sample($package);
if ($pagekey === 'course') {
    $courses = [];
    foreach ($sample->all_courses() as $i => $course) {
        $courses[] = (array) $course + ['id' => 'ltq-starter-course-' . $i];
    }
    $html = $OUTPUT->render_from_template('local_ltqbuilder/admin/starter_course', ['title' => $title, 'courses' => $courses]);
} else {
    $doc = page_manager::prepare($package->get_document($pagekey, $package->preview_ids()), $context);
    $html = page_html::render_package($doc, new package_media($package), $sample);
}

echo $OUTPUT->header();
echo html_writer::tag('h1', get_string('starterpreviewof', 'local_ltqbuilder', $title), ['class' => 'visually-hidden']);
echo $html;
echo $OUTPUT->footer();
