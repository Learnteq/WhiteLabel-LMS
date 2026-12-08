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
 * Status of the assignment of line managers for administrators: source, numbers, unresolved values and the setting of
 * local_ltqcompliance.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqteamview\api\relations;
use local_ltqteamview\local\compat;

admin_externalpage_setup('local_ltqteamview_status');
require_capability('local/ltqteamview:managerelations', context_system::instance());
$PAGE->add_body_class('local-ltqteamview-page');
$title = get_string('statuspage', 'local_ltqteamview');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$yes = get_string('yes');
$problem = relations::source_problem();
$targets = relations::targets();
$table = new html_table();
$table->attributes['class'] = 'generaltable local-ltqteamview-statustable';
$table->caption = get_string('statuscaption', 'local_ltqteamview');
// The own wrapper below is the focusable scroll region; the inner wrapper of the core would be a second one.
$table->responsive = false;
$table->head = [get_string('statuscheck', 'local_ltqteamview'), get_string('statusvalue', 'local_ltqteamview')];
$rows = [
    ['statusrelations', compat::relations_enabled() ? $yes : get_string('no')],
    ['statussource', $problem === '' ? $yes : get_string('error:' . $problem, 'local_ltqteamview')],
    ['statusderived', (string) relations::count_assignments(true)],
    ['statusmanual', (string) relations::count_assignments(false)],
    ['statusunresolved', (string) count($targets['unresolved'])],
    ['statusretired', (string) count(relations::retired_values())],
];
if (compat::component_installed(compat::COMPLIANCE)) {
    $same = compat::compliance_source() === 'teamview' || (get_config(compat::COMPLIANCE, 'managersource') === 'role'
        && (int) get_config(compat::COMPLIANCE, 'managerroleid') === relations::role_id() && relations::role_id() > 0);
    $rows[] = ['statuscompliance', $same ? $yes : get_string('statuscompliancewarning', 'local_ltqteamview')];
}
foreach ($rows as [$key, $value]) {
    $cell = new html_table_cell(get_string($key, 'local_ltqteamview'));
    $cell->header = true;
    $cell->scope = 'row';
    $table->data[] = new html_table_row([$cell, s($value)]);
}

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('statusintro', 'local_ltqteamview'));
echo html_writer::div(html_writer::table($table), 'local-ltqteamview-tablewrap', [
    'tabindex' => 0,
    'role' => 'region',
    'aria-label' => get_string('statuscaption', 'local_ltqteamview'),
]);
echo html_writer::tag('p', html_writer::link(
    new moodle_url('/local/ltqteamview/import.php'),
    get_string('import', 'local_ltqteamview')
));
echo $OUTPUT->footer();
