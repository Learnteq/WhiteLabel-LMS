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

namespace local_ltqcalendar\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqcalendar\local\access;
use local_ltqcalendar\local\token;

/**
 * External function local_ltqcalendar_reset_token: new subscription address for the calendar of the calling person
 * (US-E09-003 AK1, AK3).
 *
 * @package    local_ltqcalendar
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reset_token extends external_api {
    /**
     * Parameters: none, the function always acts for the calling person.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Create a new subscription address for the calling person. An earlier address stops working.
     *
     * @return array
     */
    public static function execute(): array {
        global $USER;
        self::validate_parameters(self::execute_parameters(), []);
        self::validate_context(\context_system::instance());
        access::require_view();

        $key = token::reset((int) $USER->id);
        return [
            'url' => token::url($key)->out(false),
            'timecreated' => (int) token::get((int) $USER->id)->timecreated,
        ];
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'url' => new external_value(PARAM_URL, 'Subscription address in the iCalendar format; it cannot be read again later'),
            'timecreated' => new external_value(PARAM_INT, 'Time of the creation (Unix time, UTC)'),
        ]);
    }
}
