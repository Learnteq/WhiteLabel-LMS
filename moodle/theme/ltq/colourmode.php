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
 * Appearance page of the user preferences: choose light, dark or follow the system setting (US-E12-003 AK6).
 *
 * Called with mode and sesskey (from the user menu) it stores the choice and returns to the previous page.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use theme_ltq\local\colour_mode;

require_login(null, false);
if (isguestuser()) {
    throw new \moodle_exception('noguest');
}

$mode = optional_param('mode', '', PARAM_ALPHA);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

$url = new moodle_url('/theme/ltq/colourmode.php');
$context = context_user::instance($USER->id);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('appearance', 'theme_ltq'));
$PAGE->set_heading(fullname($USER));

if (!colour_mode::is_enabled()) {
    throw new \moodle_exception('colourmodesdisabled', 'theme_ltq');
}

$preferencesurl = new moodle_url('/user/preferences.php');

// Choice from the user menu: one click, protected by the session key.
if ($mode !== '') {
    colour_mode::store_choice($mode);
    redirect(colour_mode::return_url($returnurl, $url));
}

$PAGE->navbar->add(get_string('preferences'), $preferencesurl);
$PAGE->navbar->add(get_string('appearance', 'theme_ltq'), $url);

$form = new \theme_ltq\form\colourmode_form($url);
$form->set_data(['colourmode' => colour_mode::get_user_mode() ?? \theme_ltq\local\compat::colour_site_default()]);

if ($form->is_cancelled()) {
    redirect($preferencesurl);
} else if ($data = $form->get_data()) {
    colour_mode::set_user_mode($data->colourmode);
    redirect($url, get_string('colourmodesaved', 'theme_ltq'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('appearance', 'theme_ltq'));
$form->display();
echo $OUTPUT->footer();
