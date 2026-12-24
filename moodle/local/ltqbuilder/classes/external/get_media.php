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
use local_ltqbuilder\local\media;

/**
 * Web service local_ltqbuilder_get_media: list the files of the working area of a page for the media selection of
 * the editor.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_media extends base {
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
     * List the files.
     *
     * @param int $pageid Page id.
     * @return array
     */
    public static function execute(int $pageid): array {
        $params = self::validate_parameters(self::execute_parameters(), ['pageid' => $pageid]);
        $page = self::require_page($params['pageid'], 'local/ltqbuilder:edit');
        return ['files' => self::export_files((new media($page->get_context(), (int) $page->get('id')))->list_working())];
    }

    /**
     * Export files of the working area.
     *
     * @param array[] $files Result of media::list_working().
     * @return array[]
     */
    public static function export_files(array $files): array {
        return array_map(fn(array $file): array => [
            'filename' => $file['filename'],
            'url' => $file['url'],
            'size' => $file['size'],
            'mimetype' => $file['mimetype'],
            'width' => $file['width'],
            'height' => $file['height'],
            'contenthash' => $file['contenthash'],
        ], $files);
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'files' => new external_multiple_structure(new external_single_structure([
                'filename' => new external_value(PARAM_FILE, 'File name'),
                'url' => new external_value(PARAM_URL, 'Address of the file in the working area'),
                'size' => new external_value(PARAM_INT, 'Size in bytes'),
                'mimetype' => new external_value(PARAM_RAW, 'Media type'),
                'width' => new external_value(PARAM_INT, 'Width in pixels, 0 if unknown'),
                'height' => new external_value(PARAM_INT, 'Height in pixels, 0 if unknown'),
                'contenthash' => new external_value(PARAM_ALPHANUM, 'SHA-1 of the content'),
            ]), 'Media files of the page'),
        ]);
    }
}
