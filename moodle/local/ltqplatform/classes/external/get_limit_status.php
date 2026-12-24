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

namespace local_ltqplatform\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqplatform\local\banner;
use local_ltqplatform\local\compat;
use local_ltqplatform\local\limits;

/**
 * Web service local_ltqplatform_get_limit_status (07, section 6.2): usage of the package limits.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_limit_status extends external_api {
    /**
     * Parameters: none.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Usage of the package limits from the last calculation.
     *
     * @return array
     */
    public static function execute(): array {
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqplatform:viewlimits', $context);
        if (!compat::feature_enabled(banner::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        $snapshot = limits::snapshot();
        $result = [];
        foreach ($snapshot['limits'] as $key => $state) {
            $result[] = [
                'key' => (string) $key,
                'name' => limits::name((string) $key),
                'value' => (float) $state['value'],
                'max' => (float) $state['max'],
                'ratio' => (float) $state['ratio'],
                'level' => (int) $state['level'],
                'timereached' => (int) $state['timereached'],
            ];
        }
        return ['time' => (int) $snapshot['time'], 'complete' => (bool) $snapshot['complete'], 'limits' => $result];
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'time' => new external_value(PARAM_INT, 'Time of the calculation'),
            'complete' => new external_value(
                PARAM_BOOL,
                'Whether every limit was calculated; false while a recalculation is queued'
            ),
            'limits' => new external_multiple_structure(new external_single_structure([
                'key' => new external_value(PARAM_ALPHANUM, 'Limit key, for example users'),
                'name' => new external_value(PARAM_TEXT, 'Readable name'),
                'value' => new external_value(PARAM_FLOAT, 'Usage'),
                'max' => new external_value(PARAM_FLOAT, 'Limit'),
                'ratio' => new external_value(PARAM_FLOAT, 'Usage as a ratio, 1 is 100 percent'),
                'level' => new external_value(PARAM_INT, 'Reached warning level in percent, 0 for none'),
                'timereached' => new external_value(PARAM_INT, 'Time the level was reached, 0 for none'),
            ]), 'Limits of the instance with their use'),
        ]);
    }
}
