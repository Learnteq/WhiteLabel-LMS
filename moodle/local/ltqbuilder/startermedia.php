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
 * Media of a starter site package for its preview. Serves only files the manifest lists.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

use local_ltqbuilder\local\starter\package;

require_login();
require_capability('local/ltqbuilder:managetemplates', context_system::instance());
\core\session\manager::write_close();

$package = package::get(required_param('key', PARAM_ALPHANUMEXT));
$filename = required_param('file', PARAM_FILE);
$path = $package->media_path($filename);
if ($path === null) {
    send_file_not_found();
}
send_file($path, $filename, DAYSECS, 0, false, false, mimeinfo('type', $filename));
