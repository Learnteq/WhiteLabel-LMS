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

namespace local_ltqcontent\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqcontent\api\fieldprofile;
use local_ltqcontent\api\metadata;
use local_ltqcontent\local\compat;
use local_ltqcontent\local\form_section;

/**
 * Web service local_ltqcontent_set_metadata (EP-08, US-E28-005).
 *
 * Fields missing in the call keep their value, fields with an empty value are cleared.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_metadata extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of a course or an activity'),
            'metadata' => new external_single_structure([
                'objective' => new external_value(PARAM_TEXT, 'Learning objectives, one per line', VALUE_OPTIONAL),
                'level' => new external_value(
                    PARAM_ALPHANUMEXT,
                    'introductory, intermediate, advanced or empty',
                    VALUE_OPTIONAL
                ),
                'duration' => new external_value(PARAM_INT, 'Learning time in minutes, 0 to clear', VALUE_OPTIONAL),
                'lang' => new external_value(PARAM_RAW_TRIMMED, 'Language code, empty to clear', VALUE_OPTIONAL),
                'license' => new external_value(
                    PARAM_RAW_TRIMMED,
                    'Short name of a licence, empty to clear',
                    VALUE_OPTIONAL
                ),
                'provenance' => new external_value(
                    PARAM_ALPHANUMEXT,
                    'Registered origin, empty to clear',
                    VALUE_OPTIONAL
                ),
                'provenancemethod' => new external_value(PARAM_TEXT, 'Method as free text', VALUE_OPTIONAL),
                'reviewerrole' => new external_value(
                    PARAM_ALPHANUMEXT,
                    'Short name of the reviewing role',
                    VALUE_OPTIONAL
                ),
                'timereviewed' => new external_value(PARAM_INT, 'Date of the review, 0 to clear', VALUE_OPTIONAL),
            ], 'Metadata to store'),
        ]);
    }

    /**
     * Change the metadata of a course or an activity.
     *
     * @param int $contextid Context id.
     * @param array $metadata Field to value.
     * @return array The stored metadata.
     */
    public static function execute(int $contextid, array $metadata): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'metadata' => $metadata,
        ]);
        $context = self::get_context_from_params(['contextid' => $params['contextid']]);
        if (!metadata::is_supported_context($context)) {
            throw new \invalid_parameter_exception('The context is neither a course nor an activity.');
        }
        self::validate_context($context);
        if (!compat::feature_enabled(form_section::FEATURE, $context->get_course_context())) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability('local/ltqcontent:editmetadata', $context);
        $data = $params['metadata'];
        if (array_key_exists('duration', $data)) {
            $data['durationmin'] = $data['duration'];
            unset($data['duration']);
        }
        metadata::set($context, $data);
        return structures::export_metadata($context, fieldprofile::for_request());
    }

    /**
     * Result structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return structures::metadata();
    }
}
