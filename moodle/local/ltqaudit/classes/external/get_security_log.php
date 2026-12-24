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

namespace local_ltqaudit\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ltqaudit\local\catalogue;
use local_ltqaudit\local\compat;
use local_ltqaudit\local\seclog;

/**
 * Web service local_ltqaudit_get_security_log (07, section 6.2; US-E19-010): read the security log.
 *
 * Pages with page and perpage (default 50, at most 500), total and items (07, section 6.3). With sinceid the entries
 * after that id are returned oldest first, for an incremental download. Only ids, no names. Each call is recorded in
 * the log itself (catalogue::LOG_READ), so a poll returns the record of the previous poll.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_security_log extends external_api {
    /** @var int Highest number of entries per page. */
    public const MAX_PERPAGE = 500;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'category' => new external_value(
                PARAM_ALPHA,
                'Only this category (login, role, config, export, auth), empty for all',
                VALUE_DEFAULT,
                ''
            ),
            'userid' => new external_value(
                PARAM_INT,
                'Only entries with this person as actor or affected, 0 for all',
                VALUE_DEFAULT,
                0
            ),
            'timefrom' => new external_value(PARAM_INT, 'Only entries from this Unix time, 0 for no limit', VALUE_DEFAULT, 0),
            'timeto' => new external_value(PARAM_INT, 'Only entries up to this Unix time, 0 for no limit', VALUE_DEFAULT, 0),
            'sinceid' => new external_value(
                PARAM_INT,
                'Only entries after this id, oldest first, 0 for newest first',
                VALUE_DEFAULT,
                0
            ),
            'page' => new external_value(PARAM_INT, 'Page, from 0', VALUE_DEFAULT, 0),
            'perpage' => new external_value(PARAM_INT, 'Entries per page, at most 500', VALUE_DEFAULT, 50),
        ]);
    }

    /**
     * Read the security log.
     *
     * @param string $category Category.
     * @param int $userid Person.
     * @param int $timefrom Start.
     * @param int $timeto End.
     * @param int $sinceid Last id already read.
     * @param int $page Page.
     * @param int $perpage Entries per page.
     * @return array
     */
    public static function execute(
        string $category = '',
        int $userid = 0,
        int $timefrom = 0,
        int $timeto = 0,
        int $sinceid = 0,
        int $page = 0,
        int $perpage = 50
    ): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'category' => $category, 'userid' => $userid, 'timefrom' => $timefrom, 'timeto' => $timeto,
            'sinceid' => $sinceid, 'page' => $page, 'perpage' => $perpage,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        // The access of an auditor ends with the date of the grant (US-E25-001 AK2).
        \local_ltqaudit\local\auditors::expire((int) $USER->id);
        require_capability('local/ltqaudit:viewsecuritylog', $context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'local_ltqaudit');
        }
        if ($params['category'] !== '' && !in_array($params['category'], catalogue::CATEGORIES, true)) {
            throw new \invalid_parameter_exception('category');
        }
        $perpage = max(1, min(self::MAX_PERPAGE, $params['perpage']));
        $page = max(0, $params['page']);
        [$total, $records] = seclog::search([
            'category' => $params['category'],
            'userid' => $params['userid'],
            'timefrom' => $params['timefrom'],
            'timeto' => $params['timeto'],
            'sinceid' => $params['sinceid'],
        ], $page * $perpage, $perpage);
        // Each read is recorded after the search (so it is not part of its own result), without the filter values.
        seclog::record_access(catalogue::LOG_READ, [
            'count' => count($records),
            'total' => $total,
            'category' => $params['category'],
            'userfilter' => !empty($params['userid']),
            'datefilter' => !empty($params['timefrom']) || !empty($params['timeto']),
            'sinceid' => (int) $params['sinceid'],
            'page' => $page,
        ]);
        return [
            'total' => $total,
            'items' => array_map(fn($record) => [
                'id' => (int) $record->id,
                'eventname' => (string) $record->eventname,
                'category' => (string) $record->category,
                'actorid' => (int) $record->actorid,
                'relateduserid' => (int) $record->relateduserid,
                'contextid' => (int) $record->contextid,
                'ip' => (string) $record->ip,
                'payload' => (string) $record->payload,
                'timecreated' => (int) $record->timecreated,
            ], $records),
        ];
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Number of matching entries'),
            'items' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Entry'),
                'eventname' => new external_value(PARAM_RAW, 'Event class or name of an own record'),
                'category' => new external_value(PARAM_ALPHA, 'Category'),
                'actorid' => new external_value(PARAM_INT, 'Person who acted, 0 for none or pseudonymised'),
                'relateduserid' => new external_value(PARAM_INT, 'Person affected, 0 for none or pseudonymised'),
                'contextid' => new external_value(PARAM_INT, 'Context'),
                'ip' => new external_value(PARAM_RAW, 'IP address, empty for command line and tasks'),
                'payload' => new external_value(PARAM_RAW, 'JSON ltq-seclog 1.x without names'),
                'timecreated' => new external_value(PARAM_INT, 'Time of the event'),
            ]), 'Entries'),
        ]);
    }
}
