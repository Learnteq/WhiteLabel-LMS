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

namespace local_ltqa11y\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqa11y\local\compat;
use local_ltqa11y\local\report;

/**
 * Web service local_ltqa11y_update_report (US-E18-006; 07, section 6.2): change status and answer of a report.
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_report extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Report'),
            'status' => new external_value(PARAM_ALPHA, 'new, inprogress, resolved or rejected'),
            'resolution' => new external_value(PARAM_TEXT, 'Answer to the reporting person', VALUE_DEFAULT, ''),
            'notify' => new external_value(PARAM_BOOL, 'Send status and answer to the reporting person', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Change the report.
     *
     * @param int $id Report.
     * @param string $status Status.
     * @param string $resolution Answer.
     * @param bool $notify Send status and answer.
     * @return array
     */
    public static function execute(int $id, string $status, string $resolution = '', bool $notify = false): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'id' => $id,
            'status' => $status,
            'resolution' => $resolution,
            'notify' => $notify,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/ltqa11y:managereports', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqa11y');
        }
        if (!report::get($params['id'])) {
            throw new \invalid_parameter_exception('Unknown report.');
        }
        $updated = report::update(
            $params['id'],
            $params['status'],
            $params['resolution'],
            $params['notify'],
            (int) $USER->id
        );
        return [
            'reference' => $updated->reference,
            'status' => $updated->status,
            'timeresolved' => (int) $updated->timeresolved,
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'reference' => new external_value(PARAM_ALPHANUMEXT, 'Reference number'),
            'status' => new external_value(PARAM_ALPHA, 'Status of the report'),
            'timeresolved' => new external_value(PARAM_INT, 'Time of the completion, 0 while open'),
        ]);
    }
}
