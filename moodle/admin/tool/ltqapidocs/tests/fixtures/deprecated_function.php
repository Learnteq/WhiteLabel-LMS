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

namespace tool_ltqapidocs\tests\fixtures;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * External function of the tests: deprecated in the core, with complete suite metadata as class constants.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class deprecated_function extends external_api {
    /** @var string Release that introduced the function. */
    public const LTQ_SINCE = '0.1.0';

    /** @var array Deprecation of the function. */
    public const LTQ_DEPRECATED = ['since' => '0.2.0', 'replacedby' => 'tool_ltqapidocs_fixture_v2', 'removal' => '2.0.0'];

    /** @var bool The function returns personal data. */
    public const LTQ_PERSONAL_DATA = true;

    /** @var string Feature key of the function. */
    public const LTQ_FEATURE = 'tool_ltqapidocs';

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'withusers' => new external_value(PARAM_BOOL, 'Include users', VALUE_DEFAULT, false),
            'filter' => new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Name filter <script>alert(1)</script>', VALUE_OPTIONAL),
            ], 'Filter', VALUE_DEFAULT, []),
            'ids' => new external_multiple_structure(new external_value(PARAM_INT, ''), 'User ids', VALUE_DEFAULT, []),
        ]);
    }

    /**
     * Implementation, not called by the tests.
     *
     * @param int $courseid Course id.
     * @param bool $withusers Include users.
     * @param array $filter Filter.
     * @param array $ids User ids.
     * @return array
     */
    public static function execute(int $courseid, bool $withusers = false, array $filter = [], array $ids = []): array {
        return ['users' => [], 'total' => 0];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Number of users'),
            'users' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'User id'),
                'grade' => new external_value(PARAM_FLOAT, 'Grade', VALUE_OPTIONAL),
            ]), 'Users'),
        ]);
    }

    /**
     * Deprecation in the core.
     *
     * @return bool
     */
    public static function execute_is_deprecated(): bool {
        return true;
    }
}
