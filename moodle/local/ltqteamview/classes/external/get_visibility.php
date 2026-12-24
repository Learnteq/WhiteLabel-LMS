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

namespace local_ltqteamview\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqteamview\local\compat;
use local_ltqteamview\local\visibility;

/**
 * Web service local_ltqteamview_get_visibility (US-E10-013, US-E19-015 AK3): who sees which learning data of the
 * current person.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_visibility extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Visibility of the learning data of the current person.
     *
     * @return array
     */
    public static function execute(): array {
        global $USER;
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqteamview:viewvisibility', $context);
        if (!compat::transparency_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqteamview');
        }
        $data = visibility::for_user((int) $USER->id);
        return [
            'hasmanager' => $data['hasmanager'],
            'message' => $data['hasmanager'] ? '' : get_string(
                $data['uncertain'] ? 'visibility:uncertain' : 'nomanager',
                'local_ltqteamview'
            ),
            'managers' => array_map(fn($name) => ['fullname' => $name], $data['managers']),
            'views' => array_map(fn($view) => [
                'key' => $view['key'],
                'title' => $view['title'],
                'datatypes' => $view['datatypes'],
            ], $data['views']),
            'legalbasis' => $data['hasmanager'] ? ($data['approval']['legalbasis'] ?? '') : '',
            'approvedat' => $data['hasmanager'] ? ($data['approval']['approvedat'] ?? 0) : 0,
            'roles' => $data['roles'],
            'admins' => $data['admins'],
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'hasmanager' => new external_value(PARAM_BOOL, 'Whether a line manager sees learning data'),
            'message' => new external_value(PARAM_TEXT, 'Text without line manager (or a neutral notice if the source of '
                . 'local_ltqcompliance cannot be read), empty otherwise'),
            'managers' => new external_multiple_structure(new external_single_structure([
                'fullname' => new external_value(PARAM_NOTAGS, 'Name of the line manager'),
            ]), 'Line managers of the user'),
            'views' => new external_multiple_structure(new external_single_structure([
                'key' => new external_value(PARAM_ALPHA, 'teamview, complianceteam or escalation'),
                'title' => new external_value(PARAM_TEXT, 'Name of the view'),
                'datatypes' => new external_multiple_structure(
                    new external_value(PARAM_TEXT, 'Kind of data in plain text'),
                    'Kinds of data in plain text',
                ),
            ]), 'Who sees which data'),
            'legalbasis' => new external_value(PARAM_TEXT, 'Legal basis of the approval of the team view, empty if none'),
            'approvedat' => new external_value(PARAM_INT, 'Date of the approval, 0 if none'),
            'roles' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Role of the education management'),
                'count' => new external_value(PARAM_INT, 'Number of persons with the role'),
            ]), 'Roles that see the data'),
            'admins' => new external_value(PARAM_INT, 'Number of site administrators, who can open all data'),
        ]);
    }
}
