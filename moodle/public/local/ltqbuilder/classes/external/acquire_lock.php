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

namespace local_ltqbuilder\external;

use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqbuilder\local\page_manager;

/**
 * Web service local_ltqbuilder_acquire_lock: acquire or extend the edit lock of a page.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class acquire_lock extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
            'takeover' => new external_value(
                PARAM_BOOL,
                'Take over the lock of another person; requires local/ltqbuilder:managepages',
                VALUE_DEFAULT,
                false
            ),
        ]);
    }

    /**
     * Acquire or extend the lock.
     *
     * Errors: locked (another person holds the lock), featuredisabled.
     *
     * @param int $pageid Page id.
     * @param bool $takeover Take over the lock of another person.
     * @return array
     */
    public static function execute(int $pageid, bool $takeover = false): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['pageid' => $pageid, 'takeover' => $takeover]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:edit');
        if ($params['takeover']) {
            require_capability('local/ltqbuilder:managepages', $page->get_context());
        }
        $lock = page_manager::acquire_lock($page, (int) $USER->id, null, (bool) $params['takeover']);
        return ['timeexpires' => (int) $lock->get('timeexpires')];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'timeexpires' => new external_value(PARAM_INT, 'Expiry of the lock'),
        ]);
    }
}
