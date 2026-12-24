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

namespace local_ltqconsole\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqconsole\local\settings_search;

/**
 * Web service local_ltqconsole_search_settings.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class search_settings extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            // Raw: a typed "<" must not end in an error while typing. The query is folded to letters and digits.
            'query' => new external_value(PARAM_RAW, 'What to look for, at least two characters'),
        ]);
    }

    /**
     * Search the settings and pages of the site administration that the user may open, and the feature keys.
     *
     * @param string $query Query as typed.
     * @return array
     */
    public static function execute(string $query): array {
        ['query' => $query] = self::validate_parameters(self::execute_parameters(), ['query' => $query]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqconsole:view', $context);
        return self::result($query);
    }

    /**
     * Hits and the status line for a query. The page without JavaScript shows the same.
     *
     * @param string $query Query as typed.
     * @return array
     */
    public static function result(string $query): array {
        $query = trim($query);
        $hits = settings_search::search($query);
        if (\core_text::strlen($query) < settings_search::MIN_LENGTH) {
            $status = get_string('searchhint', 'local_ltqconsole');
        } else if (!$hits) {
            $status = get_string('searchnohits', 'local_ltqconsole', $query);
        } else {
            $status = get_string('searchhits', 'local_ltqconsole', count($hits));
        }
        return [
            'query' => $query,
            'status' => $status,
            'hashits' => !empty($hits),
            'hits' => $hits,
        ];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'query' => new external_value(PARAM_RAW, 'Query that was searched, as typed; put out escaped'),
            'status' => new external_value(PARAM_RAW, 'Status line: number of hits, no hits, or the hint; put out escaped'),
            'hashits' => new external_value(PARAM_BOOL, 'Whether there are hits'),
            'hits' => new external_multiple_structure(new external_single_structure([
                'type' => new external_value(PARAM_ALPHA, 'setting, page or feature'),
                'typelabel' => new external_value(PARAM_TEXT, 'Kind of hit in words'),
                'title' => new external_value(PARAM_TEXT, 'Title'),
                'path' => new external_value(PARAM_TEXT, 'Place in the site administration'),
                'description' => new external_value(PARAM_TEXT, 'Description, shortened'),
                'shortname' => new external_value(PARAM_TEXT, 'Short name of a setting, empty otherwise'),
                'url' => new external_value(PARAM_LOCALURL, 'Address of the hit'),
                'moduleoff' => new external_value(PARAM_BOOL, 'Whether the module of the hit is switched off'),
                'flagurl' => new external_value(PARAM_LOCALURL, 'Address of the feature flag, empty when not needed'),
            ])),
        ]);
    }
}
