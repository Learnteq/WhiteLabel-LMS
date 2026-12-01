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
use local_ltqbuilder\local\checks\checker;
use local_ltqbuilder\local\checks\result;
use local_ltqbuilder\local\document\invalid_document_exception;
use local_ltqbuilder\local\page_manager;

/**
 * Web service local_ltqbuilder_check_page: run the accessibility checks on the latest revision of a page.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_page extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'pageid' => new external_value(PARAM_INT, 'Page id'),
            'document' => new external_value(
                PARAM_RAW,
                'Unsaved JSON document of the editor to check instead of the latest revision, empty for none',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Run the checks on the latest revision or on an unsaved document of the editor. Nothing is stored.
     *
     * A document that does not follow the schema is not checked; its errors are returned as documenterrors.
     *
     * @param int $pageid Page id.
     * @param string $document Unsaved document or empty.
     * @return array
     */
    public static function execute(int $pageid, string $document = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), ['pageid' => $pageid, 'document' => $document]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:edit');
        $documenterrors = [];
        if ($params['document'] === '') {
            $result = page_manager::check($page);
        } else {
            try {
                $result = checker::run($page, page_manager::prepare($params['document'], $page->get_context()));
            } catch (invalid_document_exception $e) {
                $result = new result();
                foreach (array_slice($e->errors, 0, 50) as $error) {
                    $documenterrors[] = ['path' => (string) $error['path'], 'message' => (string) $error['message']];
                }
            }
        }
        return [
            'revisionid' => (int) $page->get('draftrevid'),
            'check' => self::export_check($result),
            'documenterrors' => $documenterrors,
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'revisionid' => new external_value(PARAM_INT, 'Latest revision of the page'),
            'check' => self::check_structure(),
            'documenterrors' => new external_multiple_structure(new external_single_structure([
                'path' => new external_value(PARAM_RAW, 'JSON pointer'),
                'message' => new external_value(PARAM_TEXT, 'Message of the validator'),
            ]), 'Schema errors of an unsaved document, empty if it follows the schema'),
        ]);
    }
}
