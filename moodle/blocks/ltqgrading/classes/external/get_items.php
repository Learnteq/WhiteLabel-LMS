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

namespace block_ltqgrading\external;

use block_ltqgrading\local\compat;
use block_ltqgrading\local\finder;
use block_ltqgrading\local\hook_callbacks;
use block_ltqgrading\local\store;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service block_ltqgrading_get_items (US-E02-006; 07, section 6.2).
 *
 * Returns only the open grading of the calling person; there is no parameter for another person. Paginated with page
 * and perpage (ADR-0024; 07, section 6.3). The result contains no names of participants.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_items extends external_api {
    /** @var int Default page size (07, section 6.3). */
    public const PERPAGE_DEFAULT = 50;

    /** @var int Largest page size (07, section 6.3). */
    public const MAX_PERPAGE = 500;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'page' => new external_value(PARAM_INT, 'Page, starting at 0', VALUE_DEFAULT, 0),
            'perpage' => new external_value(
                PARAM_INT,
                'Entries per page, 1 to ' . self::MAX_PERPAGE,
                VALUE_DEFAULT,
                self::PERPAGE_DEFAULT
            ),
        ]);
    }

    /**
     * Open grading of the calling person.
     *
     * @param int $page Page.
     * @param int $perpage Entries per page.
     * @return array
     */
    public static function execute(int $page = 0, int $perpage = self::PERPAGE_DEFAULT): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['page' => $page, 'perpage' => $perpage]);
        if ($params['page'] < 0) {
            throw new \invalid_parameter_exception('The page must not be negative.');
        }
        if ($params['perpage'] < 1 || $params['perpage'] > self::MAX_PERPAGE) {
            throw new \invalid_parameter_exception('The page size must be between 1 and ' . self::MAX_PERPAGE . '.');
        }
        $context = \context_system::instance();
        self::validate_context($context);
        if (isguestuser()) {
            throw new \require_login_exception('Guests do not grade.');
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE, $context)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }

        $data = store::get((int) $USER->id);
        $items = [];
        foreach (array_slice($data['items'], $params['page'] * $params['perpage'], $params['perpage']) as $item) {
            $items[] = [
                'cmid' => $item['cmid'],
                'courseid' => $item['courseid'],
                'coursename' => $item['coursename'],
                'name' => $item['name'],
                'modname' => $item['modname'],
                'unit' => $item['unit'],
                'count' => $item['count'],
                'oldest' => $item['oldest'],
                'timedue' => $item['timedue'],
                'visible' => $item['visible'],
                'url' => (new \moodle_url('/blocks/ltqgrading/open.php', ['cmid' => $item['cmid']]))->out(false),
            ];
        }
        return [
            'state' => $data['state'],
            'total' => $data['total'],
            'activities' => count($data['items']),
            'items' => $items,
        ];
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'state' => new external_value(PARAM_ALPHA, 'items, empty or notgrader (no grading capability in any course)'),
            'total' => new external_value(PARAM_INT, 'Number of all open submissions, attempts and participants'),
            'activities' => new external_value(PARAM_INT, 'Number of all activities with open grading'),
            'items' => new external_multiple_structure(new external_single_structure([
                'cmid' => new external_value(PARAM_INT, 'Course module id'),
                'courseid' => new external_value(PARAM_INT, 'Course id'),
                'coursename' => new external_value(PARAM_TEXT, 'Course name as plain text'),
                'name' => new external_value(PARAM_TEXT, 'Name of the activity as plain text'),
                'modname' => new external_value(PARAM_PLUGIN, 'Module name'),
                'unit' => new external_value(PARAM_ALPHA, 'Unit of the count: submissions, attempts or participants'),
                'count' => new external_value(PARAM_INT, 'Number of open submissions, attempts or participants'),
                'oldest' => new external_value(PARAM_INT, 'Time of the oldest open submission (Unix time, UTC)'),
                'timedue' => new external_value(PARAM_INT, 'Deadline of the activity (Unix time, UTC), 0 for none'),
                'visible' => new external_value(PARAM_BOOL, 'Whether the activity is visible to participants'),
                'url' => new external_value(PARAM_URL, 'Link that opens the grading view of the first open submission'),
            ]), 'Entries of the grading queue'),
        ]);
    }
}
