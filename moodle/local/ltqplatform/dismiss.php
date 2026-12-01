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
 * Close the banner of a package limit for the reached warning level (form of the banner, POST only).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqplatform\local\banner;

require_login(null, false);
require_capability('local/ltqplatform:viewlimits', context_system::instance());
if (!data_submitted()) {
    throw new moodle_exception('error_postonly', 'local_ltqplatform');
}
require_sesskey();
$limit = required_param('limit', PARAM_ALPHANUM);
$returnurl = optional_param('returnurl', '/', PARAM_LOCALURL);

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/ltqplatform/dismiss.php'));
banner::dismiss($limit);
redirect(
    new moodle_url($returnurl ?: '/'),
    get_string('banner_dismissed', 'local_ltqplatform'),
    null,
    \core\output\notification::NOTIFY_INFO
);
