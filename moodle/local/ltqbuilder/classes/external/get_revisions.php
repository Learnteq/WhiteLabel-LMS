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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\output\admin;
use local_ltqbuilder\persistent\revision;

/**
 * Web service local_ltqbuilder_get_revisions: list the revisions of a page with time, person and status
 * (US-E13-007 AK1).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_revisions extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
        ]);
    }

    /**
     * List the revisions, the newest first.
     *
     * @param int $pageid Page id.
     * @return array
     */
    public static function execute(int $pageid): array {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), ['pageid' => $pageid]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:edit');
        $revisions = array_values(page_manager::get_revisions($page));
        $userids = array_filter(array_unique(array_map(fn($r) => (int) $r->get('userid'), $revisions)), fn($u) => $u > 0);
        $users = $userids ? $DB->get_records_list('user', 'id', $userids) : [];
        $result = [];
        foreach ($revisions as $revision) {
            $result[] = self::export_revision($revision) + [
                'person' => admin::revision_person((int) $revision->get('userid'), $users),
                'statusname' => admin::revision_status($revision),
                'restoredfrom' => (int) $revision->get('restoredfrom'),
                'timename' => userdate((int) $revision->get('timecreated')),
            ];
        }
        return [
            'revisions' => $result,
            'draftrevisionid' => (int) $page->get('draftrevid'),
            'publishedrevisionid' => (int) $page->get('publishedrevid'),
            'canrestore' => has_capability('local/ltqbuilder:publish', $page->get_context()),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        $fields = self::revision_structure()->keys + [
            'person' => new external_value(PARAM_TEXT, 'Name of the author'),
            'statusname' => new external_value(PARAM_TEXT, 'Localised status'),
            'restoredfrom' => new external_value(PARAM_INT, 'Restored revision, 0 if none'),
            'timename' => new external_value(PARAM_TEXT, 'Localised time of creation'),
        ];
        return new external_single_structure([
            'revisions' => new external_multiple_structure(new external_single_structure($fields), 'Revisions of the page'),
            'draftrevisionid' => new external_value(PARAM_INT, 'Latest revision'),
            'publishedrevisionid' => new external_value(PARAM_INT, 'Published revision, 0 if none'),
            'canrestore' => new external_value(PARAM_BOOL, 'Whether the caller may restore revisions'),
        ]);
    }
}
