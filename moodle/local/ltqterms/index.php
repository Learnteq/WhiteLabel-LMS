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
 * Terminology of the site (US-E15-006): activate or remove a terminology set and see what it changed.
 *
 * @package    local_ltqterms
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ltqterms\event\terminology_updated;
use local_ltqterms\local\access;
use local_ltqterms\local\sets;
use local_ltqterms\local\terminology;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$url = new moodle_url('/local/ltqterms/index.php');
admin_externalpage_setup('local_ltqterms', '', null, $url);
access::require_manage();

$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '') {
    require_sesskey();
    $context = context_system::instance();
    $success = \core\output\notification::NOTIFY_SUCCESS;
    if ($action === 'apply') {
        $name = required_param('set', PARAM_ALPHANUMEXT);
        $result = terminology::apply($name);
        terminology_updated::create(['context' => $context, 'other' => ['set' => $name, 'action' => 'applied']])->trigger();
        $counts = ['applied' => $result['applied'], 'skipped' => count($result['conflicts']) + count($result['missing'])];
        redirect($url, get_string('applied', 'local_ltqterms', $counts), null, $success);
    }
    if ($action === 'remove' && ($name = terminology::active()) !== null) {
        $result = terminology::remove();
        terminology_updated::create(['context' => $context, 'other' => ['set' => $name, 'action' => 'removed']])->trigger();
        redirect($url, get_string('removed', 'local_ltqterms', $result), null, $success);
    }
    if ($action === 'reviewed') {
        terminology::mark_reviewed();
        redirect($url, get_string('reviewed', 'local_ltqterms'), null, $success);
    }
    redirect($url);
}

$active = terminology::active();
$button = static function (array $params, string $label) use ($url, $OUTPUT): string {
    return $OUTPUT->single_button(new moodle_url($url, $params), $label, 'post');
};

$setlist = [];
foreach (sets::all() as $name => $definition) {
    $installed = terminology::installed_languages($definition);
    $setlist[] = [
        'title' => get_string('set_' . $name, 'local_ltqterms'),
        'description' => get_string('set_' . $name . '_desc', 'local_ltqterms'),
        'languages' => implode(', ', array_keys($definition['strings'])),
        'installed' => implode(', ', $installed),
        'count' => sets::count($definition, 'en'),
        'isactive' => $name === $active,
        'button' => $name === $active ? '' : $button(
            ['action' => 'apply', 'set' => $name],
            get_string('activate', 'local_ltqterms', get_string('set_' . $name, 'local_ltqterms'))
        ),
    ];
}

$rows = [];
foreach (terminology::status() as $row) {
    $rows[] = $row + ['statelabel' => get_string('state_' . $row['state'], 'local_ltqterms')];
}
$skipped = [];
foreach (terminology::skipped() as $row) {
    $skipped[] = $row + ['reasonlabel' => get_string('reason_' . $row['reason'], 'local_ltqterms')];
}
$new = terminology::new_strings();
$shown = array_slice($new, 0, 100);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ltqterms/manage', [
    'sets' => $setlist,
    'hasactive' => $active !== null,
    'activetitle' => $active !== null ? get_string('set_' . $active, 'local_ltqterms') : '',
    'rows' => $rows,
    'hasrows' => (bool) $rows,
    'skipped' => $skipped,
    'hasskipped' => (bool) $skipped,
    'newstrings' => $shown,
    'hasnew' => (bool) $new,
    'newcount' => count($new),
    'newmore' => count($new) > count($shown),
    'removebutton' => $active !== null ? $button(['action' => 'remove'], get_string('remove', 'local_ltqterms')) : '',
    'reviewbutton' => $new ? $button(['action' => 'reviewed'], get_string('markreviewed', 'local_ltqterms')) : '',
    'customlangurl' => (new moodle_url('/admin/tool/customlang/index.php'))->out(false),
]);
echo $OUTPUT->footer();
