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
 * Metrics endpoint in the Prometheus text format 0.0.4 (07, section 8.4).
 *
 * The script runs without session and cookies and only answers requests with the configured Bearer token. Without a
 * configured token, or while the endpoint is switched off, it answers 404 with an empty body. It never prints a Moodle
 * page, errors are answered with an empty body. The core compares the requested host with wwwroot before this script
 * runs and redirects other hosts; in a cluster the endpoint is therefore called through an internal listener that
 * passes the host of wwwroot (README, section "Interner Listener").
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.RequireLogin.Missing -- Access is checked with a Bearer token, there is no session.

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);
// The upgrade check of the core would print an error page; the endpoint answers 503 itself.
define('NO_UPGRADE_CHECK', true);

require(__DIR__ . '/../../../config.php');

use tool_ltqmetrics\local\access;
use tool_ltqmetrics\local\endpoint;

// Output of other code (notices, contributors that print) must not end up in front of the answer.
ob_start();
$response = endpoint::handle_safely(
    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    access::authorization_header($_SERVER, function_exists('getallheaders') ? (getallheaders() ?: []) : []),
    (string) getremoteaddr(''),
    isset($CFG->upgraderunning) && $CFG->upgraderunning >= time(),
    access::via_listener($_SERVER)
);
ob_end_clean();
endpoint::send($response);
