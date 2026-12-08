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
 * Web service local_ltqbuilder_publish_page: publish the latest revision of a page if the accessibility checks pass.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class publish_page extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
            'revisionid' => new external_value(
                PARAM_INT,
                'Revision the person checked; publishing fails with conflict if the page has another latest revision'
            ),
        ]);
    }

    /**
     * Publish.
     *
     * Errors: required_capability_exception without local/ltqbuilder:publish, publishblocked while errors are
     * open, locked if another person edits the page, conflict if another revision was saved after the check.
     *
     * @param int $pageid Page id.
     * @param int $revisionid Checked revision.
     * @return array
     */
    public static function execute(int $pageid, int $revisionid): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['pageid' => $pageid, 'revisionid' => $revisionid]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:publish');
        $revision = page_manager::publish($page, (int) $USER->id, (int) $params['revisionid']);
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
