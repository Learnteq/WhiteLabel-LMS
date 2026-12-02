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
 * Documentation of the web services of the suite (US-E17-011): navigation per component, search and download of the
 * OpenAPI 3.1 document.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use tool_ltqapidocs\local\catalogue;
use tool_ltqapidocs\local\compat;

$query = optional_param('q', '', PARAM_TEXT);

$url = new moodle_url('/admin/tool/ltqapidocs/index.php');
admin_externalpage_setup('tool_ltqapidocs', '', null, $url);

if (!compat::feature_enabled()) {
    throw new moodle_exception('featuredisabled', 'tool_ltqapidocs');
}

$page = new \tool_ltqapidocs\output\docs_page(catalogue::functions(null, true), $query, $url);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'tool_ltqapidocs'));
echo $OUTPUT->render_from_template('tool_ltqapidocs/page', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
