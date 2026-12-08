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
 * Own mandatory trainings of the learner with deadlines and states (US-E11-002 AK1).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\report;

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('Guests have no mandatory trainings.');
}
$context = context_system::instance();
require_capability('local/ltqcompliance:viewown', $context);

$url = new moodle_url('/local/ltqcompliance/my.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('local-ltqcompliance-page');
$title = get_string('mytrainings', 'local_ltqcompliance');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
if (!compat::feature_enabled()) {
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqcompliance'), \core\output\notification::NOTIFY_INFO);
} else {
    $items = report::my_assignments((int) $USER->id, compat::now());
    echo $OUTPUT->render_from_template('local_ltqcompliance/my', [
        'hasitems' => !empty($items),
        'items' => $items,
    ]);
}
echo $OUTPUT->footer();
