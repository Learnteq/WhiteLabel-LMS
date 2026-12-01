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
 * Web service local_ltqbuilder_restore_revision: restore a revision as a new draft revision.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_revision extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
            'revisionid' => new external_value(PARAM_INT, 'Revision to restore'),
        ]);
    }

    /**
     * Restore.
     *
     * @param int $pageid Page id.
     * @param int $revisionid Revision id.
     * @return array
     */
    public static function execute(int $pageid, int $revisionid): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['pageid' => $pageid, 'revisionid' => $revisionid]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:publish');
        $revision = page_manager::restore($page, $params['revisionid'], (int) $USER->id);
        return ['revision' => self::export_revision($revision)];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'revision' => self::revision_structure(),
        ]);
    }
}
