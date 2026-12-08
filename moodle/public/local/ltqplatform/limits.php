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
 * Usage of the package limits and reached warning levels (US-E22-002).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqplatform\local\banner;
use local_ltqplatform\local\compat;
use local_ltqplatform\local\limits;
use local_ltqplatform\local\platform;

admin_externalpage_setup('local_ltqplatform_limits');
$context = context_system::instance();
$url = new moodle_url('/local/ltqplatform/limits.php');
$canrefresh = has_capability('moodle/site:config', $context);

if (optional_param('action', '', PARAM_ALPHA) === 'refresh' && $canrefresh) {
    require_sesskey();
    limits::refresh();
    redirect($url, get_string('limits_refreshed', 'local_ltqplatform'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$enabled = compat::feature_enabled(banner::FEATURE);
$parsed = limits::parse();
$errors = [];
foreach ($parsed['errors'] as [$identifier, $detail]) {
    $errors[] = get_string($identifier, 'local_ltqplatform', $detail);
}
$snapshot = $enabled ? limits::snapshot() : ['limits' => [], 'time' => 0, 'complete' => true];
$rows = [];
foreach ($snapshot['limits'] as $key => $state) {
    $rows[] = [
        'name' => limits::name((string) $key),
        'value' => banner::number($state['value']),
        'max' => banner::number($state['max']),
        'percent' => format_float($state['ratio'] * 100, 0),
        'level' => $state['level'] > 0 ? get_string('limits_level_reached', 'local_ltqplatform', $state['level'])
            : get_string('limits_level_none', 'local_ltqplatform'),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('limitspage', 'local_ltqplatform'));
if (!$enabled) {
    echo $OUTPUT->notification(get_string('feature_off', 'local_ltqplatform'), \core\output\notification::NOTIFY_INFO);
}
echo $OUTPUT->render_from_template('local_ltqplatform/limits', [
    'hasrows' => $rows !== [],
    'rows' => $rows,
    'errors' => $errors,
    'calculated' => !empty($snapshot['time']) && $snapshot['complete']
        ? userdate((int) $snapshot['time'], get_string('strftimedatetime', 'langconfig')) : '',
    'pending' => $enabled && !$snapshot['complete'],
    'portalurl' => platform::portal_url(),
    'canrefresh' => $canrefresh && $enabled,
    'refreshurl' => $url->out(false),
    'sesskey' => sesskey(),
]);
echo $OUTPUT->footer();
