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
 * Download of the OpenAPI 3.1 document of the web services of the suite as JSON file.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');

use tool_ltqapidocs\local\catalogue;
use tool_ltqapidocs\local\compat;
use tool_ltqapidocs\local\openapi;

$context = context_system::instance();
$PAGE->set_url(new moodle_url('/admin/tool/ltqapidocs/download.php'));
$PAGE->set_context($context);
require_login(null, false);
require_capability('tool/ltqapidocs:view', $context);
if (!compat::feature_enabled()) {
    throw new moodle_exception('featuredisabled', 'tool_ltqapidocs');
}

$text = openapi::to_json(openapi::build(catalogue::functions()));
send_file($text, 'ltq-openapi.json', 0, 0, true, true, 'application/json');
