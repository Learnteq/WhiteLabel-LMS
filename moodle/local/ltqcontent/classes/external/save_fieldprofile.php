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

namespace local_ltqcontent\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqcontent\api\content;
use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\local\compat;

/**
 * Web service local_ltqcontent_save_fieldprofile (EP-07, US-E28-004): only for the interface of the instance.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_fieldprofile extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Profile id, 0 for a new profile', VALUE_DEFAULT, 0),
            'shortname' => new external_value(PARAM_ALPHANUMEXT, 'Short name'),
            'name' => new external_value(PARAM_TEXT, 'Name'),
            'fields' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUMEXT, 'Field key'),
                'Allowed fields'
            ),
            'isdefault' => new external_value(PARAM_BOOL, 'Whether this is the default profile', VALUE_DEFAULT, false),
            'services' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Service id'),
                'Assigned external services',
                VALUE_DEFAULT,
                []
            ),
            'users' => new external_multiple_structure(
                new external_value(PARAM_INT, 'User id'),
                'Assigned service users',
                VALUE_DEFAULT,
                []
            ),
            'components' => new external_multiple_structure(
                new external_value(PARAM_COMPONENT, 'Component'),
                'Assigned calling components',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Create or change a field profile.
     *
     * @param int $id Profile id, 0 for new.
     * @param string $shortname Short name.
     * @param string $name Name.
     * @param array $fields Allowed fields.
     * @param bool $isdefault Default profile.
     * @param array $services Service ids.
     * @param array $users User ids.
     * @param array $components Component names.
     * @return array Stored profile and an example response.
     */
    public static function execute(
        int $id,
        string $shortname,
        string $name,
        array $fields,
        bool $isdefault = false,
        array $services = [],
        array $users = [],
        array $components = []
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'id' => $id,
            'shortname' => $shortname,
            'name' => $name,
            'fields' => $fields,
            'isdefault' => $isdefault,
            'services' => $services,
            'users' => $users,
            'components' => $components,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        if (!compat::feature_enabled(content::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability('local/ltqcontent:managefieldprofiles', $context);
        $profile = fieldprofile::save($params);
        return [
            'id' => (int) $profile->id,
            'shortname' => (string) $profile->shortname,
            'fields' => fieldprofile::get_fields($profile),
            'isdefault' => (bool) $profile->isdefault,
            'preview' => json_encode(fieldprofile::example($profile), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Profile id'),
            'shortname' => new external_value(PARAM_ALPHANUMEXT, 'Short name'),
            'fields' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUMEXT, 'Field key'),
                'Allowed fields'
            ),
            'isdefault' => new external_value(PARAM_BOOL, 'Whether this is the default profile'),
            'preview' => new external_value(PARAM_RAW, 'Example response of the course structure as JSON'),
        ]);
    }
}
