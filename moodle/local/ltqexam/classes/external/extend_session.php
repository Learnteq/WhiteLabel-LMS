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

namespace local_ltqexam\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqexam\local\session_guard;

/**
 * Web service local_ltqexam_extend_session (US-E06-016 AK2; 07, section 6.2).
 *
 * As an AJAX function it is protected by the session key of the core. It checks the module context, the ownership and
 * the state of the attempt, the capability of the core and the exam mode, and for extensions the end of the attempt
 * plus the configured minutes and the remaining time of the session (session_guard). The browser calls it with
 * nosessionupdate, so that only a successful check keeps the session alive.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class extend_session extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'attemptid' => new external_value(PARAM_INT, 'Id of the own running quiz attempt'),
            'reason' => new external_value(
                PARAM_ALPHA,
                'auto (extension by the page), manual (button "Extend session") or warning (record the shown warning)',
                VALUE_DEFAULT,
                session_guard::MANUAL
            ),
        ]);
    }

    /**
     * Extend the session or record the warning.
     *
     * @param int $attemptid Attempt id.
     * @param string $reason auto, manual or warning.
     * @return array
     */
    public static function execute(int $attemptid, string $reason = session_guard::MANUAL): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'attemptid' => $attemptid,
            'reason' => $reason,
        ]);
        if ($params['attemptid'] <= 0) {
            throw new \invalid_parameter_exception('The attempt id must be positive.');
        }
        if (!in_array($params['reason'], session_guard::REASONS, true)) {
            throw new \invalid_parameter_exception('Unknown reason.');
        }
        [$attempt, $quizobj, $settings] = session_guard::require_own_running_attempt($params['attemptid']);
        return session_guard::process($attempt, $quizobj, $settings, $params['reason']);
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(
                PARAM_ALPHA,
                'extended, notneeded (the session does not end soon, nothing changed) or recorded (warning)'
            ),
            'protecteduntil' => new external_value(PARAM_INT, 'End of the protection window, 0 without an end of the attempt'),
            'attemptend' => new external_value(PARAM_INT, 'End of the attempt, 0 without an end'),
            'sessionexpires' => new external_value(
                PARAM_INT,
                'Time at which the session ends after an extension or without the need of one, 0 for a warning'
            ),
        ]);
    }
}
