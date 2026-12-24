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
 * Calendar of a person in the iCalendar format for a subscription address (US-E09-003 AK2, AK3).
 *
 * Calendar applications retrieve this address without a session. The key in the address identifies the person. A
 * malformed, replaced or unknown key, an account that cannot log in, a missing capability and a switched off feature
 * all give the same answer without data.
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The subscription key replaces the login, as in the calendar export of the core.
// phpcs:disable moodle.Files.RequireLogin.Missing

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../config.php');

use local_ltqcalendar\local\feed;

$key = optional_param('token', '', PARAM_ALPHANUM);

$user = feed::resolve_user($key);
if (!$user) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    die('No calendar at this address.');
}

raise_memory_limit(MEMORY_HUGE);

// Set up the person without a session, as the calendar export of the core does.
\core\session\manager::set_user($user);
$PAGE->set_context(context_system::instance());

$calendar = feed::build($user);
if ($calendar === '') {
    // The library of the core refused the calendar. Never answer with an empty calendar: clients would drop all events.
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    die('No calendar at this address.');
}

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename=calendar.ics');
header('Content-Length: ' . strlen($calendar));
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex');
header('Referrer-Policy: no-referrer');

echo $calendar;
