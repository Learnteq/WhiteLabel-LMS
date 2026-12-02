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

namespace local_ltqassessment\local\gradescheme;

/**
 * Input of the grade scheme assistant between its steps, kept in the session of the person per course.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class wizard {
    /** @var string[] Steps of the assistant (US-E06-015 AK1: at most four). */
    public const STEPS = ['schema', 'assignment', 'weights', 'preview'];

    /**
     * Scheme of the assistant: the input so far, else the current gradebook.
     *
     * @param int $courseid Course id.
     * @param gradebook $gradebook Gradebook of the course.
     * @return scheme
     */
    public static function get(int $courseid, gradebook $gradebook): scheme {
        global $SESSION;
        $stored = $SESSION->local_ltqassessment_wizard[$courseid] ?? null;
        if (is_array($stored)) {
            return scheme::from_array($stored);
        }
        return $gradebook->current_scheme();
    }

    /**
     * Keep the input of the assistant.
     *
     * @param int $courseid Course id.
     * @param scheme $scheme Scheme.
     * @return void
     */
    public static function set(int $courseid, scheme $scheme): void {
        global $SESSION;
        if (!isset($SESSION->local_ltqassessment_wizard) || !is_array($SESSION->local_ltqassessment_wizard)) {
            $SESSION->local_ltqassessment_wizard = [];
        }
        $SESSION->local_ltqassessment_wizard[$courseid] = $scheme->to_array();
    }

    /**
     * Forget the input of the assistant.
     *
     * @param int $courseid Course id.
     * @return void
     */
    public static function reset(int $courseid): void {
        global $SESSION;
        unset($SESSION->local_ltqassessment_wizard[$courseid]);
    }
}
