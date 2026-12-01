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
 * Web service local_ltqbuilder_get_preview_url: create a short-lived preview address for a revision, bound to page,
 * revision and user.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_preview_url extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
            'revisionid' => new external_value(PARAM_INT, 'Revision, 0 for the latest', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Create the preview address.
     *
     * @param int $pageid Page id.
     * @param int $revisionid Revision id or 0.
     * @return array
     */
    public static function execute(int $pageid, int $revisionid = 0): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['pageid' => $pageid, 'revisionid' => $revisionid]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:edit');
        $revision = $params['revisionid']
            ? page_manager::get_revision($page, $params['revisionid'])
            : page_manager::get_draft($page);
        if ($revision === null) {
            throw new \moodle_exception('invalidrevision', 'local_ltqbuilder');
        }
        $token = \local_ltqbuilder\local\preview_token::create((int) $page->get('id'), (int) $revision->get('id'), (int) $USER->id);
        return [
            'url' => \local_ltqbuilder\local\preview_token::url($token)->out(false),
            'expires' => time() + \local_ltqbuilder\local\preview_token::LIFETIME,
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'url' => new external_value(PARAM_URL, 'Preview address for an iframe with the sandbox value allow-scripts'),
            'expires' => new external_value(PARAM_INT, 'Expiry of the address'),
        ]);
    }
}
