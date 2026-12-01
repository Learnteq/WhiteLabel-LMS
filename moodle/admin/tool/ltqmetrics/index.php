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
 * Diagnostics of the metrics endpoint for site administrators.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use tool_ltqmetrics\local\compat;
use tool_ltqmetrics\local\registry;

// The external page requires moodle/site:config (settings.php).
admin_externalpage_setup('tool_ltqmetrics_diagnostics');

$url = new moodle_url('/admin/tool/ltqmetrics/index.php');
$PAGE->set_url($url);

if (optional_param('action', '', PARAM_ALPHA) === 'refresh') {
    require_sesskey();
    registry::purge();
    redirect($url, get_string('diag_refreshed', 'tool_ltqmetrics'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$result = registry::collect();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('diagnostics', 'tool_ltqmetrics'));
echo $OUTPUT->render_from_template(
    'tool_ltqmetrics/diagnostics',
    (new \tool_ltqmetrics\output\diagnostics($result, compat::now()))->export_for_template($OUTPUT)
);
echo $OUTPUT->footer();
