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
 * Report templates: create a custom report of the core from a template (US-E10-001).
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ltqreports\local\access;
use local_ltqreports\local\creator;
use local_ltqreports\local\templates;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_ltqreports_templates');

$url = new moodle_url('/local/ltqreports/index.php');
$reportsurl = new moodle_url('/reportbuilder/index.php');
$enabled = access::enabled() && !empty($CFG->enablecustomreports);

$key = optional_param('template', '', PARAM_ALPHANUMEXT);
if ($key !== '' && $enabled && data_submitted()) {
    require_sesskey();
    $reportid = creator::create($key);
    redirect(
        new moodle_url('/reportbuilder/edit.php', ['id' => $reportid]),
        get_string('created', 'local_ltqreports'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$rows = [];
if ($enabled) {
    $counts = creator::counts();
    foreach (templates::all() as $template) {
        $name = templates::name($template);
        $rows[] = [
            'key' => $template['key'],
            'name' => $name,
            'description' => templates::description($template),
            'available' => creator::available($template),
            // At the limit of custom reports the core refuses to create one.
            'canadd' => !\core_reportbuilder\manager::report_limit_reached(),
            'reports' => $counts[$template['key']] ?? 0,
            'createlabel' => get_string('createfrom', 'local_ltqreports', $name),
        ];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('templates', 'local_ltqreports'));
if ($enabled && \core_reportbuilder\manager::report_limit_reached()) {
    echo $OUTPUT->notification(get_string('limitreached', 'local_ltqreports'), \core\output\notification::NOTIFY_WARNING);
}
echo $OUTPUT->render_from_template('local_ltqreports/templates', [
    'enabled' => $enabled,
    'rows' => $rows,
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'reportsurl' => $reportsurl->out(false),
]);
echo $OUTPUT->footer();
