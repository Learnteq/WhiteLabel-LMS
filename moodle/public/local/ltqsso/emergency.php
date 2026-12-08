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
 * Emergency access for admins when the login page shows single sign-on only (US-E01-002 AK2).
 *
 * The page shows the manual login form of the core and posts to /login/index.php. It works independently of the
 * feature flag, so that switching the flag off never locks admins out; the switch "Emergency access" of the assistant
 * removes the page. Without the page the core way remains: php admin/cli/cfg.php --name=showloginform --set=1.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Login page, works without a session like /login/index.php.
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/authlib.php');
require_once($CFG->dirroot . '/login/lib.php');

use local_ltqsso\local\login_settings;

$context = context_system::instance();
$PAGE->set_url(login_settings::emergency_url());
$PAGE->set_context($context);
$PAGE->set_pagelayout('login');
$PAGE->set_cacheable(false);
$PAGE->set_title(get_string('emergencytitle', 'local_ltqsso'));

if (isloggedin() && !isguestuser()) {
    redirect(new moodle_url('/'));
}
if (login_settings::get_mode() !== login_settings::MODE_SSOONLY) {
    redirect(new moodle_url('/login/index.php'));
}
if (!login_settings::emergency_enabled()) {
    throw new moodle_exception('emergencydisabled', 'local_ltqsso');
}

echo $OUTPUT->header();

// The core login renderable needs the initialised page renderer, so it is built after the header (as in login/index.php).
$form = new \local_ltqsso\output\emergency_login(get_enabled_auth_plugins(), '');
$form->set_info(get_string('emergencyinfo', 'local_ltqsso'));
echo $OUTPUT->render($form);
echo $OUTPUT->footer();
