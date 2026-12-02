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
use local_ltqtemplates\local\publisher;
use local_ltqtemplates\local\repository;

/**
 * Web service local_ltqtemplates_publish_template (US-E05-002; 07, section 6.2).
 *
 * Publishes a course as a template, or as a new version of the template that was published from the course, after
 * checking the feature, local/ltqtemplates:manage and moodle/backup:backupcourse in the course, and the right to
 * release in every added, removed or released category (QA-T0.1.0-001). A draft may have no category. The preview
 * image is maintained in the form of the plugin, not by this function.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class publish_template extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Source course'),
            'name' => new external_value(PARAM_TEXT, 'Name of the template'),
            'description' => new external_value(PARAM_TEXT, 'Description as plain text', VALUE_DEFAULT, ''),
            'categoryids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Category id, 0 for all categories'),
                'Target categories; at least one for the status published'
            ),
            'includesub' => new external_value(PARAM_BOOL, 'Release also for subcategories', VALUE_DEFAULT, true),
            'status' => new external_value(PARAM_ALPHA, 'published or draft', VALUE_DEFAULT, repository::PUBLISHED),
            'changelog' => new external_value(PARAM_TEXT, 'Changes in this version', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Publish the course.
     *
     * @param int $courseid Source course.
     * @param string $name Name.
     * @param string $description Description.
     * @param array $categoryids Target categories.
     * @param bool $includesub Release for subcategories.
     * @param string $status published or draft.
     * @param string $changelog Changes.
     * @return array
     */
    public static function execute(
        int $courseid,
        string $name,
        string $description,
        array $categoryids,
        bool $includesub = true,
        string $status = repository::PUBLISHED,
        string $changelog = ''
    ): array {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'name' => $name,
            'description' => $description,
            'categoryids' => $categoryids,
            'includesub' => $includesub,
            'status' => $status,
            'changelog' => $changelog,
        ]);
        if (trim($params['name']) === '' || \core_text::strlen($params['name']) > 255) {
            throw new \invalid_parameter_exception('The name must have 1 to 255 characters.');
        }
        if (!in_array($params['status'], [repository::PUBLISHED, repository::DRAFT], true)) {
            throw new \invalid_parameter_exception('The status must be published or draft.');
        }
        if (!$params['categoryids'] && $params['status'] === repository::PUBLISHED) {
            throw new \invalid_parameter_exception('A released template needs at least one category.');
        }
        // Unknown and inaccessible courses give the same answer (QA-T0.1.0-011).
        $course = $DB->get_record('course', ['id' => $params['courseid']], '*', IGNORE_MISSING);
        if (!$course || (int) $course->id === (int) SITEID) {
            throw new \require_login_exception('Course or activity not accessible.');
        }
        self::validate_context(\context_course::instance($course->id));
        foreach ($params['categoryids'] as $categoryid) {
            if ($categoryid < 0 || ($categoryid > 0 && !$DB->record_exists('course_categories', ['id' => $categoryid]))) {
                throw new \invalid_parameter_exception('Unknown category ' . $categoryid . '.');
            }
        }
        $template = publisher::publish($course, (object) [
            'name' => $params['name'],
            'description' => $params['description'],
            'categoryids' => $params['categoryids'],
            'includesub' => $params['includesub'],
            'status' => $params['status'],
            'changelog' => $params['changelog'],
            'previewdecorative' => 0,
            'previewalt' => repository::get_by_course((int) $course->id)->previewalt ?? '',
        ]);
        return [
            'templateid' => (int) $template->id,
            'uuid' => $template->uuid,
            'version' => (int) $template->currentversion,
            'status' => $template->status,
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'templateid' => new external_value(PARAM_INT, 'Template id'),
            'uuid' => new external_value(PARAM_ALPHANUMEXT, 'Portable identifier'),
            'version' => new external_value(PARAM_INT, 'Number of the new version'),
            'status' => new external_value(PARAM_ALPHA, 'Status of the template'),
        ]);
    }
}
