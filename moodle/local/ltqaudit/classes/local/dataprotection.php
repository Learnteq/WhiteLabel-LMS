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

namespace local_ltqaudit\local;

/**
 * Read only data for the data protection evidence (US-E25-004): data requests of tool_dataprivacy, policy versions of
 * tool_policy and the Privacy API state of every installed plugin.
 *
 * The tables of the two core tools are read directly: \tool_dataprivacy\api::get_data_requests() expires downloads as
 * a side effect and returns nothing to persons who are not data protection officer, which a report must not depend on.
 * No names or comments of persons are read.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dataprotection {
    /** @var int Data requests per page. */
    public const PERPAGE = 50;

    /** @var int A request that takes longer than this many days is marked (US-E25-004 AK1). */
    public const LIMIT_DAYS = 30;

    /** @var string[] Parts of the report in the order of the navigation. */
    public const VIEWS = ['requests', 'policies', 'providers'];

    /**
     * Data requests, newest first.
     *
     * The core has no completion date. The last change of a request that needs no further processing is its
     * completion, except for an expired export: expiry overwrites that date. Its completion and duration are then
     * unknown (null); only if even the expiry was within the limit, the request is known to be in time.
     *
     * Days are started days, so that a request is marked exactly when the shown number is above the limit.
     *
     * @param int $offset First entry.
     * @param int $limit Number of entries.
     * @return array{0: int, 1: \stdClass[]} Total and entries with id, type, status, timecreated, timecompleted (null
     *     if open or unknown), open, days (null if unknown) and overdue (null if unknown).
     */
    public static function requests(int $offset = 0, int $limit = self::PERPAGE): array {
        global $DB;
        $records = $DB->get_records(
            'tool_dataprivacy_request',
            null,
            'timecreated DESC, id DESC',
            'id, type, status, timecreated, timemodified',
            $offset,
            $limit
        );
        $now = compat::now();
        $items = [];
        foreach ($records as $record) {
            $open = \tool_dataprivacy\api::is_active((int) $record->status);
            $expired = (int) $record->status === \tool_dataprivacy\api::DATAREQUEST_STATUS_EXPIRED;
            $end = $open ? $now : (int) $record->timemodified;
            $days = (int) ceil(max(0, $end - (int) $record->timecreated) / DAYSECS);
            $overdue = $days > self::LIMIT_DAYS;
            $items[] = (object) [
                'id' => (int) $record->id,
                'type' => (int) $record->type,
                'status' => (int) $record->status,
                'timecreated' => (int) $record->timecreated,
                'timecompleted' => $open || $expired ? null : $end,
                'open' => $open,
                'days' => $expired ? null : $days,
                'overdue' => $expired && $overdue ? null : $overdue,
            ];
        }
        return [$DB->count_records('tool_dataprivacy_request'), $items];
    }

    /**
     * Policy versions with the number of acceptances, per policy the newest version first.
     *
     * The core records no start or end of the validity of a version (\tool_policy\api::make_current() stores no
     * time). The report therefore shows what exists: the state of today, the creation and the first and last
     * acceptance.
     *
     * @return \stdClass[] Entries with id, name, revision, state (active, archived or draft), timecreated,
     *     acceptances, firstaccepted and lastaccepted (null without an acceptance).
     */
    public static function policy_versions(): array {
        global $DB;
        $sql = "SELECT v.id, v.name, v.revision, v.archived, v.timecreated, p.currentversionid,
                       a.acceptances, a.firstaccepted, a.lastaccepted
                  FROM {tool_policy_versions} v
                  JOIN {tool_policy} p ON p.id = v.policyid
             LEFT JOIN (SELECT policyversionid, COUNT(1) AS acceptances, MIN(timemodified) AS firstaccepted,
                               MAX(timemodified) AS lastaccepted
                          FROM {tool_policy_acceptances}
                         WHERE status = 1
                      GROUP BY policyversionid) a ON a.policyversionid = v.id
              ORDER BY p.sortorder ASC, p.id ASC, v.timecreated DESC, v.id DESC";
        $items = [];
        foreach ($DB->get_records_sql($sql) as $record) {
            if ((int) $record->currentversionid === (int) $record->id) {
                $state = 'active';
            } else {
                $state = $record->archived ? 'archived' : 'draft';
            }
            $items[] = (object) [
                'id' => (int) $record->id,
                'name' => (string) $record->name,
                'revision' => (string) $record->revision,
                'state' => $state,
                'timecreated' => (int) $record->timecreated,
                'acceptances' => (int) $record->acceptances,
                'firstaccepted' => $record->firstaccepted === null ? null : (int) $record->firstaccepted,
                'lastaccepted' => $record->lastaccepted === null ? null : (int) $record->lastaccepted,
            ];
        }
        return $items;
    }

    /**
     * Every installed plugin with its state in the Privacy API, the ones without provider first. The check is the one
     * of the core (also used by its plugin privacy registry): a provider that is incomplete counts as missing.
     *
     * @return array<string, bool> Component to whether the provider is present.
     */
    public static function privacy_providers(): array {
        $manager = new \core_privacy\manager();
        $providers = [];
        foreach (array_keys(\core_component::get_plugin_types()) as $type) {
            foreach (array_keys(\core_component::get_plugin_list($type)) as $name) {
                $component = $type . '_' . $name;
                $providers[$component] = $manager->component_is_compliant($component);
            }
        }
        return self::missing_first($providers);
    }

    /**
     * Sort by component, then the ones without provider first (the sort of PHP is stable).
     *
     * @param array<string, bool> $providers Component to whether the provider is present.
     * @return array<string, bool>
     */
    public static function missing_first(array $providers): array {
        ksort($providers);
        asort($providers);
        return $providers;
    }

    /**
     * Record a view of the report by a person with an active grant as auditor (US-E25-001 AK3). Nothing is recorded
     * for other persons or while the feature is off.
     *
     * @param string $kind One of VIEWS.
     * @param int $count Entries shown.
     * @param int $total Entries in all.
     * @param int $page Page number.
     * @return void
     */
    public static function record_view(string $kind, int $count, int $total, int $page): void {
        global $USER;
        if (!compat::feature_enabled() || !auditors::has_active((int) $USER->id)) {
            return;
        }
        seclog::record_access(catalogue::DATAPROTECTION_VIEWED, [
            'view' => 'dataprotection',
            'kind' => $kind,
            'count' => $count,
            'total' => $total,
            'page' => $page,
        ]);
    }
}
