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

namespace local_ltqtemplates\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqtemplates\local\access;
use local_ltqtemplates\local\compat;
use local_ltqtemplates\local\repository;

/**
 * Web service local_ltqtemplates_get_templates (US-E05-001; 07, section 6.2).
 *
 * Returns the released templates that the calling person can use, for one category or for all categories in which
 * the person holds local/ltqtemplates:use and moodle/course:create. The number of queries does not depend on the
 * number of templates.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_templates extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'categoryid' => new external_value(
                PARAM_INT,
                'Target category, 0 for all categories of the person',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Released templates for the person.
     *
     * @param int $categoryid Target category or 0.
     * @return array
     */
    public static function execute(int $categoryid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), ['categoryid' => $categoryid]);
        $categoryid = (int) $params['categoryid'];
        if ($categoryid < 0) {
            throw new \invalid_parameter_exception('The category id must not be negative.');
        }
        $context = $categoryid ? \context_coursecat::instance($categoryid) : \context_system::instance();
        self::validate_context($context);
        if (!compat::feature_enabled(access::FEATURE, $context)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqtemplates');
        }
        if ($categoryid) {
            require_capability(access::CAP_USE, $context);
            require_capability('moodle/course:create', $context);
        }
        $previews = repository::preview_files();
        $system = \context_system::instance();
        $result = [];
        foreach (access::available_templates($categoryid) as $template) {
            $preview = isset($previews[$template->id]) ? repository::preview_url($previews[$template->id])->out(false) : '';
            $result[] = [
                'id' => (int) $template->id,
                'uuid' => $template->uuid,
                'idnumber' => (string) $template->idnumber,
                'name' => \core_external\util::format_string($template->name, $system),
                'description' => (string) $template->description,
                'version' => (int) $template->currentversion,
                'sections' => (int) $template->sectioncount,
                'activities' => (int) $template->activitycount,
                'previewurl' => $preview,
                'previewalt' => (string) ($template->previewalt ?? ''),
                'categoryids' => $template->targets,
            ];
        }
        return ['templates' => $result];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'templates' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Template id'),
                'uuid' => new external_value(PARAM_ALPHANUMEXT, 'Portable identifier'),
                'idnumber' => new external_value(PARAM_RAW, 'Id number, empty without one'),
                'name' => new external_value(PARAM_TEXT, 'Name'),
                'description' => new external_value(PARAM_TEXT, 'Description as plain text'),
                'version' => new external_value(PARAM_INT, 'Current version'),
                'sections' => new external_value(PARAM_INT, 'Number of sections without the general section'),
                'activities' => new external_value(PARAM_INT, 'Number of activities'),
                'previewurl' => new external_value(PARAM_URL, 'URL of the preview image, empty without one'),
                'previewalt' => new external_value(PARAM_TEXT, 'Alternative text, empty for a decorative image'),
                'categoryids' => new external_multiple_structure(
                    new external_value(PARAM_INT, 'Category id'),
                    'Categories of the person for which the template is released'
                ),
            ]), 'Released course templates'),
        ]);
    }
}
