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
 * Local stand-in for the internal listener of the metrics endpoint, for the built-in PHP web server.
 *
 * It sets the same server variables as the nginx server block in the README of tool_ltqmetrics: host of wwwroot,
 * no forwarded addresses, LTQMETRICS_LISTENER=1, and it serves nothing but the endpoint. Only for the QA, never for
 * production. Usage: LTQ_WWWROOT_HOST=localhost:8053 LTQ_PUBLIC=/path/to/moodle/public php -S 127.0.0.1:9180 <this file>
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$endpoint = '/admin/tool/ltqmetrics/metrics.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== $endpoint) {
    // Like "location / { return 404; }" of the listener: every other path, also variants of the endpoint.
    http_response_code(404);
    return true;
}
[$host, $port] = array_pad(explode(':', (string) getenv('LTQ_WWWROOT_HOST'), 2), 2, '');
$_SERVER['HTTP_HOST'] = getenv('LTQ_WWWROOT_HOST');
$_SERVER['SERVER_NAME'] = $host;
if ($port !== '') {
    $_SERVER['SERVER_PORT'] = $port;
}
unset($_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CLIENT_IP'], $_SERVER['PATH_INFO']);
$_SERVER['LTQMETRICS_LISTENER'] = '1';
$_SERVER['SCRIPT_NAME'] = $endpoint;
$_SERVER['PHP_SELF'] = $endpoint;
$_SERVER['SCRIPT_FILENAME'] = rtrim((string) getenv('LTQ_PUBLIC'), '/') . $endpoint;
chdir(dirname($_SERVER['SCRIPT_FILENAME']));
require($_SERVER['SCRIPT_FILENAME']);
