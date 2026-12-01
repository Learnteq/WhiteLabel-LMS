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
 * Fonts of the theme for the sandboxed preview (OP-7.B01).
 *
 * With css=1 the script returns a style sheet with the font faces of the theme; otherwise it returns one font file
 * that a font face of the theme declares. Both need a valid preview token. Font files carry
 * Access-Control-Allow-Origin: null, so the preview document with its opaque origin may use them.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The fonts are authenticated by the preview token instead of the session.
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');

use local_ltqbuilder\local\preview_fonts;

$response = preview_fonts::handle(
    required_param('token', PARAM_RAW),
    optional_param('css', false, PARAM_BOOL),
    optional_param('font', '', PARAM_RAW),
    isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : null
);
http_response_code($response['status']);
foreach ($response['headers'] as $name => $value) {
    header($name . ': ' . $value);
}
if ($response['body'] !== null) {
    echo $response['body'];
} else if ($response['file'] !== null) {
    readfile($response['file']);
}
