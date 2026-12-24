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
 * Security log (US-E19-010): append only table local_ltqaudit_seclog with forwarding, filters and retention.
 *
 * There is no function to change an entry. Entries are only deleted by the retention rule (purge(), default three
 * years, US-E19-010 AK2 and US-E25-008) or pseudonymised by a privacy request (07, section 5: pattern P5, the IP stays
 * until the end of the period).
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class seclog {
    /** @var string Table of the security log. */
    public const TABLE = 'local_ltqaudit_seclog';

    /** @var string Table of the deletion runs. */
    public const PURGE_TABLE = 'local_ltqaudit_purge';

    /** @var string Version of the payload format ltq-seclog. */
    public const PAYLOAD_VERSION = '1.0.0';

    /** @var string Retention category of the security log in the deletion log. */
    public const RETENTION_CATEGORY = 'seclog';

    /** @var string Retention category of the deletion log itself. */
    public const PURGE_CATEGORY = 'purge';

    /** @var int Default retention in days (three years, 05 section 9.5). */
    public const DEFAULT_RETENTION_DAYS = 1095;

    /** @var int Shortest retention in days: the three years of the category audit log (US-E19-010 AK2). A shorter
     * period needs a retention rule with approval (US-E25-008, R1.5). */
    public const MIN_RETENTION_DAYS = 1095;

    /** @var int Longest retention in days. */
    public const MAX_RETENTION_DAYS = 3650;

    /** @var int Retention of the deletion log in days (07, section 5: three years). */
    public const PURGE_RETENTION_DAYS = 1095;

    /** @var int Records deleted per statement (well below the 65535 parameters of PostgreSQL). */
    public const PURGE_BATCH = 5000;

    /**
     * Append an entry and forward it. Never throws: a failure is written to the PHP error log, so that the request
     * that triggered the event goes on.
     *
     * @param string $eventname Event class or name of an own record.
     * @param string $category One of catalogue::CATEGORIES.
     * @param int $actorid Person who acted.
     * @param int $relateduserid Person affected.
     * @param int $contextid Context.
     * @param array $payload Payload without names; schemaVersion and origin are added.
     * @param int|null $time Time of the event, now if null.
     * @return \stdClass|null The stored record, null on failure.
     */
    public static function add(
        string $eventname,
        string $category,
        int $actorid,
        int $relateduserid,
        int $contextid,
        array $payload = [],
        ?int $time = null
    ): ?\stdClass {
        global $DB;
        try {
            if (!in_array($category, catalogue::CATEGORIES, true)) {
                throw new \coding_exception('Unknown category ' . $category);
            }
            $entry = (object) [
                'eventname' => \core_text::substr($eventname, 0, 255),
                'category' => $category,
                'actorid' => max(0, $actorid),
                'relateduserid' => max(0, $relateduserid),
                'contextid' => max(0, $contextid),
                'ip' => compat::ip() === '' ? null : \core_text::strtolower(\core_text::substr(compat::ip(), 0, 45)),
                'payload' => self::encode_payload($payload),
                'prevhash' => null,
                'timecreated' => $time ?? compat::now(),
            ];
            $entry->id = $DB->insert_record(self::TABLE, $entry);
        } catch (\Throwable $e) {
            forwarder::report_failure('security log entry for ' . $eventname . ' not stored: ' . $e->getMessage());
            return null;
        }
        forwarder::forward($entry);
        return $entry;
    }

    /**
     * Record a read of the security log that lets data leave the instance (CSV download, web service), category
     * export (ASVS V7; accountability, Art. 5 para. 2 GDPR). The payload holds only the kind of filter and numbers,
     * never the filter values (an account or an IP address typed into the filter). In a "log in as" session the real
     * person is the actor. Never throws.
     *
     * @param string $eventname catalogue::LOG_DOWNLOADED, LOG_READ, LOG_VIEWED, DATAPROTECTION_VIEWED, SOURCE_VIEWED or
     *      SOURCE_DOWNLOADED.
     * @param array $other Flags and numbers, see catalogue::is_safe_value().
     * @return \stdClass|null The stored record, null on failure.
     */
    public static function record_access(string $eventname, array $other): ?\stdClass {
        global $USER;
        $payload = ['crud' => 'r', 'objecttable' => self::TABLE, 'objectid' => null, 'courseid' => 0, 'other' => $other];
        $actorid = (int) ($USER->id ?? 0);
        if (\core\session\manager::is_loggedinas()) {
            $realuser = \core\session\manager::get_realuser();
            $actorid = $realuser ? (int) $realuser->id : $actorid;
            $payload['loginas'] = true;
        }
        return self::add($eventname, catalogue::EXPORT, $actorid, 0, (int) \context_system::instance()->id, $payload);
    }

    /**
     * Payload as JSON ltq-seclog 1.x. Values that are not safe identifiers are removed (catalogue::is_safe_value()).
     *
     * @param array $payload Payload.
     * @return string
     */
    public static function encode_payload(array $payload): string {
        $clean = ['schemaVersion' => self::PAYLOAD_VERSION, 'origin' => compat::origin()];
        foreach ($payload as $key => $value) {
            if (!is_string($key) || !preg_match('/^[a-z][a-zA-Z0-9]{0,40}$/D', $key)) {
                continue;
            }
            if (is_array($value)) {
                $inner = [];
                foreach ($value as $innerkey => $innervalue) {
                    if (
                        is_string($innerkey) && preg_match('/^[a-z][a-z0-9_]{0,40}$/D', $innerkey)
                            && catalogue::is_safe_value($innervalue)
                    ) {
                        $inner[$innerkey] = $innervalue;
                    }
                }
                if ($inner) {
                    $clean[$key] = $inner;
                }
            } else if (catalogue::is_safe_value($value)) {
                $clean[$key] = $value;
            }
        }
        return json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * Decoded payload, empty for invalid JSON.
     *
     * @param string|null $payload Stored payload.
     * @return array
     */
    public static function decode_payload(?string $payload): array {
        $data = json_decode((string) $payload, true, 8);
        return is_array($data) ? $data : [];
    }

    /**
     * SQL condition and parameters for the filters of the report and the web service.
     *
     * Filters: category (string), actorid (int), relateduserid (int), userid (int, actor or affected person),
     * ip (string, exact or prefix ending with a dot or colon, compared in lower case like the stored addresses, so that
     * the index on ip can serve the exact search), timefrom (int), timeto (int, inclusive), sinceid (int).
     *
     * @param array $filters Filters, empty values are ignored.
     * @return array{0: string, 1: array}
     */
    public static function where(array $filters): array {
        global $DB;
        $where = ['1 = 1'];
        $params = [];
        if (!empty($filters['category']) && in_array($filters['category'], catalogue::CATEGORIES, true)) {
            $where[] = 'category = :category';
            $params['category'] = $filters['category'];
        }
        if (!empty($filters['actorid'])) {
            $where[] = 'actorid = :actorid';
            $params['actorid'] = (int) $filters['actorid'];
        }
        if (!empty($filters['relateduserid'])) {
            $where[] = 'relateduserid = :relateduserid';
            $params['relateduserid'] = (int) $filters['relateduserid'];
        }
        if (!empty($filters['userid'])) {
            $where[] = '(actorid = :uactor OR relateduserid = :urelated)';
            $params['uactor'] = (int) $filters['userid'];
            $params['urelated'] = (int) $filters['userid'];
        }
        if (!empty($filters['ip'])) {
            $ip = \core_text::strtolower((string) $filters['ip']);
            if (preg_match('/[.:]$/', $ip)) {
                $where[] = $DB->sql_like('ip', ':ip', true, false);
                $params['ip'] = $DB->sql_like_escape($ip) . '%';
            } else {
                $where[] = 'ip = :ip';
                $params['ip'] = $ip;
            }
        }
        if (!empty($filters['timefrom'])) {
            $where[] = 'timecreated >= :timefrom';
            $params['timefrom'] = (int) $filters['timefrom'];
        }
        if (!empty($filters['timeto'])) {
            $where[] = 'timecreated <= :timeto';
            $params['timeto'] = (int) $filters['timeto'];
        }
        if (!empty($filters['eventnames']) && is_array($filters['eventnames'])) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_values($filters['eventnames']), SQL_PARAMS_NAMED, 'event');
            $where[] = 'eventname ' . $insql;
            $params += $inparams;
        }
        if (!empty($filters['sinceid'])) {
            $where[] = 'id > :sinceid';
            $params['sinceid'] = (int) $filters['sinceid'];
        }
        return [implode(' AND ', $where), $params];
    }

    /**
     * Entries matching the filters, newest first (or oldest first with sinceid, for an incremental download).
     *
     * @param array $filters Filters, see where().
     * @param int $limitfrom First record.
     * @param int $limitnum Number of records, 0 for all.
     * @return array{0: int, 1: \stdClass[]} Total and records.
     */
    public static function search(array $filters, int $limitfrom = 0, int $limitnum = 50): array {
        global $DB;
        [$where, $params] = self::where($filters);
        $total = $DB->count_records_select(self::TABLE, $where, $params);
        $sort = !empty($filters['sinceid']) ? 'id ASC' : 'timecreated DESC, id DESC';
        $records = $total ? array_values($DB->get_records_select(
            self::TABLE,
            $where,
            $params,
            $sort,
            '*',
            $limitfrom,
            $limitnum
        )) : [];
        return [$total, $records];
    }

    /**
     * Number of entries matching the filters.
     *
     * @param array $filters Filters, see where().
     * @return int
     */
    public static function count(array $filters): int {
        global $DB;
        [$where, $params] = self::where($filters);
        return $DB->count_records_select(self::TABLE, $where, $params);
    }

    /**
     * Recordset of all entries matching the filters, newest first, for the CSV download.
     *
     * @param array $filters Filters, see where().
     * @return \moodle_recordset
     */
    public static function recordset(array $filters): \moodle_recordset {
        global $DB;
        [$where, $params] = self::where($filters);
        return $DB->get_recordset_select(self::TABLE, $where, $params, 'timecreated DESC, id DESC');
    }

    /**
     * Configured retention of the security log in days, within the bounds.
     *
     * @return int
     */
    public static function retention_days(): int {
        $seconds = get_config('local_ltqaudit', 'retention');
        $days = $seconds === false || $seconds === '' ? self::DEFAULT_RETENTION_DAYS : (int) floor((int) $seconds / DAYSECS);
        return max(self::MIN_RETENTION_DAYS, min(self::MAX_RETENTION_DAYS, $days));
    }

    /**
     * Delete the entries older than the retention and the deletion runs older than three years. Each run is recorded
     * in local_ltqaudit_purge with time, category, rule (ISO 8601 duration such as P1095D) and number, without content
     * (US-E25-008 AK1 and AK2).
     *
     * @param int $batch Records deleted per statement (smaller values only in unit tests).
     * @return int Number of deleted security log entries.
     */
    public static function purge(int $batch = self::PURGE_BATCH): int {
        $batch = max(1, min(self::PURGE_BATCH, $batch));
        $days = self::retention_days();
        $deleted = self::purge_table(self::TABLE, 'timecreated', self::RETENTION_CATEGORY, $days, $batch);
        self::purge_table(self::PURGE_TABLE, 'timestarted', self::PURGE_CATEGORY, self::PURGE_RETENTION_DAYS, $batch);
        return $deleted;
    }

    /**
     * Delete old records of a table in batches and record the run. Each batch reads at most $batch ids with a limited
     * query (get_fieldset_select() has no limit in Moodle 5.1 to 5.3) and deletes them with one statement, so that a
     * large backlog never exceeds the parameter limit of the database.
     *
     * @param string $table Table.
     * @param string $timefield Field with the time of the record.
     * @param string $category Retention category.
     * @param int $days Retention in days.
     * @param int $batch Records per statement.
     * @return int Number of deleted records.
     */
    private static function purge_table(string $table, string $timefield, string $category, int $days, int $batch): int {
        global $DB;
        $started = compat::now();
        $cutoff = $started - $days * DAYSECS;
        $run = (object) [
            'component' => 'local_ltqaudit',
            'category' => $category,
            'rule' => 'P' . $days . 'D',
            'cutoff' => $cutoff,
            'deleted' => 0,
            'status' => 'failed',
            'timestarted' => $started,
            'timefinished' => 0,
        ];
        $deleted = 0;
        try {
            do {
                $ids = array_keys($DB->get_records_select(
                    $table,
                    "{$timefield} < :cutoff",
                    ['cutoff' => $cutoff],
                    'id ASC',
                    'id',
                    0,
                    $batch
                ));
                if ($ids) {
                    [$in, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
                    $DB->delete_records_select($table, "id {$in}", $params);
                    $deleted += count($ids);
                }
            } while (count($ids) === $batch);
            $run->status = 'done';
        } catch (\Throwable $e) {
            forwarder::report_failure('deletion run ' . $category . ' failed: ' . $e->getMessage());
        }
        $run->deleted = $deleted;
        $run->timefinished = compat::now();
        $DB->insert_record(self::PURGE_TABLE, $run);
        return $deleted;
    }

    /**
     * Readable rule of a deletion run.
     *
     * @param string $rule Stored rule, for example P1095D.
     * @return string Plain text, escaped by the template.
     */
    public static function rule_label(string $rule): string {
        if (preg_match('/^P(\d+)D$/D', $rule, $matches)) {
            return get_string('purgerule', 'local_ltqaudit', (int) $matches[1]);
        }
        return $rule;
    }

    /**
     * Latest deletion runs, newest first.
     *
     * @param int $limit Number of runs.
     * @return \stdClass[]
     */
    public static function purge_runs(int $limit = 10): array {
        global $DB;
        return array_values($DB->get_records(
            self::PURGE_TABLE,
            ['component' => 'local_ltqaudit'],
            'timestarted DESC, id DESC',
            '*',
            0,
            $limit
        ));
    }
}
