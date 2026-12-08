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
use local_ltqbuilder\local\preview_document;
use local_ltqbuilder\local\preview_token;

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
            'document' => new external_value(
                PARAM_RAW,
                'Unsaved JSON document of the editor to preview instead of the revision (live preview), empty for none',
                VALUE_DEFAULT,
                ''
            ),
            'viewas' => new external_value(
                PARAM_RAW,
                'Viewer the preview shows the page for: guest, loggedin or role:shortname (US-E13-010 AK3)',
                VALUE_DEFAULT,
                'guest'
            ),
        ]);
    }

    /**
     * Create the preview address.
     *
     * Errors: documentinvalid (with the first error) for an unsaved document, invalidrevision, featuredisabled.
     *
     * @param int $pageid Page id.
     * @param int $revisionid Revision id or 0.
     * @param string $document Unsaved document or empty.
     * @param string $viewas Viewer.
     * @return array
     */
    public static function execute(int $pageid, int $revisionid = 0, string $document = '', string $viewas = 'guest'): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'pageid' => $pageid,
            'revisionid' => $revisionid,
            'document' => $document,
            'viewas' => $viewas,
        ]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:edit');
        if (!preg_match(preview_document::VIEWAS_PATTERN, $params['viewas'])) {
            throw new \invalid_parameter_exception('viewas');
        }
        $revision = $params['revisionid']
            ? page_manager::get_revision($page, $params['revisionid'])
            : page_manager::get_draft($page);
        if ($revision === null) {
            throw new \moodle_exception('invalidrevision', 'local_ltqbuilder');
        }
        $draft = '';
        if ($params['document'] !== '') {
            // Throws documentinvalid like saving does.
            $doc = page_manager::prepare($params['document'], $page->get_context());
            $draft = preview_document::store($page, (int) $USER->id, $doc);
        } else {
            $doc = page_manager::load_document($revision);
        }
        $token = preview_token::create(
            (int) $page->get('id'),
            (int) $revision->get('id'),
            (int) $USER->id,
            null,
            $draft,
            $params['viewas']
        );
        return [
            'url' => preview_token::url($token)->out(false),
            'expires' => time() + preview_token::LIFETIME,
            'viewers' => preview_document::viewers($doc),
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
            'viewers' => new external_multiple_structure(new external_single_structure([
                'value' => new external_value(PARAM_RAW, 'guest, loggedin or role:shortname'),
                'name' => new external_value(PARAM_TEXT, 'Localised name'),
            ]), 'Viewers the preview can show the page for'),
        ]);
    }
}
