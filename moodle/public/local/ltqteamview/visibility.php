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
 * Transparency page "Who sees my learning data" (US-E10-013, US-E19-015 AK3).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_ltqteamview\local\compat;
use local_ltqteamview\local\visibility;

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('Guests have no learning data.');
}
$context = context_system::instance();
$url = new moodle_url('/local/ltqteamview/visibility.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('local-ltqteamview-page');
$title = get_string('whoseesmydata', 'local_ltqteamview');
$PAGE->set_title($title);
$PAGE->set_heading($title);

if (!compat::transparency_enabled()) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(
        get_string('transparencydisabled', 'local_ltqteamview'),
        \core\output\notification::NOTIFY_INFO,
        false
    );
    echo $OUTPUT->footer();
    exit;
}
require_capability('local/ltqteamview:viewvisibility', $context);

$data = visibility::for_user((int) $USER->id);
echo $OUTPUT->header();
echo html_writer::tag('p', get_string('visibilityintro', 'local_ltqteamview'));
echo $OUTPUT->render_from_template('local_ltqteamview/visibility', visibility::export_for_template($data));
echo $OUTPUT->footer();
