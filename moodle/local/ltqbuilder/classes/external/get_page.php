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
 * Web service local_ltqbuilder_get_page: load a page with its latest document, status and lock.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_page extends base {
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
     * Load a page.
     *
     * @param int $pageid Page id.
     * @return array
     */
    public static function execute(int $pageid): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['pageid' => $pageid]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:edit');
        $draft = page_manager::get_draft($page);
        $lock = page_manager::get_lock($page);
        $context = $page->get_context();
        return [
            'id' => (int) $page->get('id'),
            'uuid' => $page->get('uuid'),
            'kind' => $page->get('kind'),
            'lang' => $page->get('lang'),
            'visibility' => $page->get('visibility'),
            'document' => $draft ? \local_ltqbuilder\local\document\document::encode(page_manager::load_document($draft)) : '',
            'revision' => self::export_revision($draft),
            'publishedrevisionid' => (int) $page->get('publishedrevid'),
            'lockedby' => $lock && (int) $lock->get('userid') !== (int) $USER->id ? (int) $lock->get('userid') : 0,
            'lockexpires' => $lock ? (int) $lock->get('timeexpires') : 0,
            'canpublish' => has_capability('local/ltqbuilder:publish', $context),
            'canmanage' => has_capability('local/ltqbuilder:managepages', $context),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Page id'),
            'uuid' => new external_value(PARAM_ALPHANUMEXT, 'Portable id'),
            'kind' => new external_value(PARAM_ALPHA, 'Kind of the page'),
            'lang' => new external_value(PARAM_RAW, 'Language, empty for all'),
            'visibility' => new external_value(PARAM_ALPHA, 'public, loggedin or role'),
            'document' => new external_value(PARAM_RAW, 'JSON document of the latest revision in the current schema version'),
            'revision' => self::revision_structure(),
            'publishedrevisionid' => new external_value(PARAM_INT, 'Published revision, 0 if none'),
            'lockedby' => new external_value(PARAM_INT, 'User who holds the lock, 0 if free or held by the caller'),
            'lockexpires' => new external_value(PARAM_INT, 'Expiry of the lock, 0 if none'),
            'canpublish' => new external_value(PARAM_BOOL, 'Whether the caller may publish'),
            'canmanage' => new external_value(PARAM_BOOL, 'Whether the caller may manage pages'),
        ]);
    }
}
