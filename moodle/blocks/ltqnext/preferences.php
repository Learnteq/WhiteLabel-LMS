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
 * Store a preference of the block without JavaScript (forms of the block) and return to the page.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_ltqnext\local\preferences;

require_once(__DIR__ . '/../../config.php');

$action = required_param('action', PARAM_ALPHA);
$returnurl = optional_param('returnurl', '/my/', PARAM_LOCALURL);

$PAGE->set_url(new moodle_url('/blocks/ltqnext/preferences.php'));
$PAGE->set_context(context_system::instance());
require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('Guests have no preferences.');
}
require_sesskey();

if ($action === 'toggle') {
    preferences::set_collapsed(!preferences::is_collapsed());
} else if ($action === 'count') {
    preferences::set_count(required_param('count', PARAM_INT));
} else {
    throw new invalid_parameter_exception('Unknown action.');
}
redirect(new moodle_url($returnurl ?: '/my/'));
