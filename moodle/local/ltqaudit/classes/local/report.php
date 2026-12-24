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
 * Presentation of the security log for the report page and the CSV download (read only).
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class report {
    /** @var int Entries per page. */
    public const PERPAGE = 50;

    /**
     * Filters from the request, validated.
     *
     * @return array{category: string, user: string, ip: string, datefrom: string, dateto: string}
     */
    public static function filters_from_request(): array {
        $category = optional_param('category', '', PARAM_ALPHA);
        if (!in_array($category, catalogue::CATEGORIES, true)) {
            $category = '';
        }
        $ip = trim(optional_param('ip', '', PARAM_RAW_TRIMMED));
        if ($ip !== '' && !preg_match('/^[0-9A-Fa-f.:]{1,45}$/D', $ip)) {
            $ip = '';
        }
        $datefrom = optional_param('datefrom', '', PARAM_RAW_TRIMMED);
        $dateto = optional_param('dateto', '', PARAM_RAW_TRIMMED);
        return [
            'category' => $category,
            'user' => \core_text::substr(trim(optional_param('user', '', PARAM_RAW_TRIMMED)), 0, 100),
            'ip' => $ip,
            'datefrom' => self::valid_date($datefrom) ? $datefrom : '',
            'dateto' => self::valid_date($dateto) ? $dateto : '',
        ];
    }

    /**
     * Whether a value is a date in the form YYYY-MM-DD.
     *
     * @param string $value Value.
     * @return bool
     */
    private static function valid_date(string $value): bool {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * Filters for seclog::where() from the request filters. The account is found by user name, unique e-mail address
     * or id; "id:" before a number searches only the id. A number that is the user name of one account and the id of
     * another account is ambiguous: nothing is shown and the page asks for the prefix (user names that consist of
     * digits, such as matriculation numbers, are allowed in Moodle). Dates are whole days in the time zone of the
     * viewer.
     *
     * @param array $filters Request filters.
     * @return array{0: array, 1: bool, 2: bool} Query filters, whether the account was not found, whether the value
     *     was ambiguous.
     */
    public static function query_filters(array $filters): array {
        $query = ['category' => $filters['category'], 'ip' => $filters['ip']];
        $notfound = false;
        $ambiguous = false;
        if ($filters['user'] !== '') {
            [$userid, $ambiguous] = self::find_account($filters['user']);
            if ($userid) {
                $query['userid'] = $userid;
            } else {
                $notfound = !$ambiguous;
                $query['userid'] = -1;
            }
        }
        if ($filters['datefrom'] !== '') {
            $query['timefrom'] = self::day_start($filters['datefrom']);
        }
        if ($filters['dateto'] !== '') {
            // The end of the day is the start of the next day: days with a change of summer time have 23 or 25 hours.
            $query['timeto'] = self::day_start($filters['dateto'], 1) - 1;
        }
        return [$query, $notfound, $ambiguous];
    }

    /**
     * Account for the value of the account filter.
     *
     * @param string $value User name, e-mail address, id or "id:" and the id.
     * @return array{0: int, 1: bool} Id (0 if none or ambiguous) and whether the value was ambiguous.
     */
    private static function find_account(string $value): array {
        global $DB, $CFG;
        if (preg_match('/^id:\s*(\d+)$/iD', $value, $matches)) {
            return [(int) $DB->get_field('user', 'id', ['id' => (int) $matches[1]]), false];
        }
        $byname = (int) $DB->get_field('user', 'id', ['username' => \core_text::strtolower($value),
            'mnethostid' => $CFG->mnet_localhost_id]);
        if (ctype_digit($value)) {
            $byid = (int) $DB->get_field('user', 'id', ['id' => (int) $value]);
            if ($byname && $byid && $byname !== $byid) {
                return [0, true];
            }
            return [$byname ?: $byid, false];
        }
        if (!$byname && validate_email($value)) {
            $ids = $DB->get_fieldset_select(
                'user',
                'id',
                'LOWER(email) = LOWER(:email) AND deleted = 0',
                ['email' => $value]
            );
            return [count($ids) === 1 ? (int) reset($ids) : 0, false];
        }
        return [$byname, false];
    }

    /**
     * Start of a day in the time zone of the viewer.
     *
     * @param string $date Date YYYY-MM-DD.
     * @param int $adddays Days to add (make_timestamp() normalises the overflow into the next month or year).
     * @return int
     */
    private static function day_start(string $date, int $adddays = 0): int {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return make_timestamp($year, $month, $day + $adddays);
    }

    /**
     * Readable name of an event.
     *
     * @param string $eventname Stored event name.
     * @return string Plain text.
     */
    public static function event_label(string $eventname): string {
        if ($eventname === catalogue::USER_SUSPENDED) {
            return get_string('event:usersuspended', 'local_ltqaudit');
        }
        if ($eventname === catalogue::USER_UNSUSPENDED) {
            return get_string('event:userunsuspended', 'local_ltqaudit');
        }
        if ($eventname === catalogue::LOG_DOWNLOADED) {
            return get_string('event:logdownloaded', 'local_ltqaudit');
        }
        if ($eventname === catalogue::LOG_READ) {
            return get_string('event:logread', 'local_ltqaudit');
        }
        if ($eventname === catalogue::LOG_VIEWED) {
            return get_string('event:logviewed', 'local_ltqaudit');
        }
        if ($eventname === catalogue::DATAPROTECTION_VIEWED) {
            return get_string('event:dataprotectionviewed', 'local_ltqaudit');
        }
        if ($eventname === catalogue::SOURCE_DOWNLOADED) {
            return get_string('event:sourcedownloaded', 'local_ltqaudit');
        }
        if ($eventname === catalogue::SOURCE_VIEWED) {
            return get_string('event:sourceviewed', 'local_ltqaudit');
        }
        if ($eventname === catalogue::AUDITOR_GRANTED) {
            return get_string('event:auditorgranted', 'local_ltqaudit');
        }
        if ($eventname === catalogue::AUDITOR_ENDED) {
            return get_string('event:auditorended', 'local_ltqaudit');
        }
        if ($eventname === catalogue::PLUGIN_INSTALLED) {
            return get_string('event:plugininstalled', 'local_ltqaudit');
        }
        if ($eventname === catalogue::PLUGIN_UPDATED) {
            return get_string('event:pluginupdated', 'local_ltqaudit');
        }
        if ($eventname === catalogue::PLUGIN_REMOVED) {
            return get_string('event:pluginremoved', 'local_ltqaudit');
        }
        $class = ltrim($eventname, '\\');
        if (class_exists($class) && is_subclass_of($class, \core\event\base::class)) {
            try {
                return (string) $class::get_name();
            } catch (\Throwable $e) {
                return $eventname;
            }
        }
        return $eventname;
    }

    /**
     * Details of an entry from the payload as plain text: the listed values of the event and markers for "log in
     * as" and pseudonyms.
     *
     * @param array $payload Decoded payload.
     * @return string
     */
    public static function details(array $payload): string {
        $parts = [];
        if (!empty($payload['objecttable']) && isset($payload['objectid'])) {
            $parts[] = $payload['objecttable'] . ' ' . $payload['objectid'];
        }
        foreach ((array) ($payload['other'] ?? []) as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            } else if ($value === null) {
                $value = 'null';
            }
            $parts[] = $key . ': ' . $value;
        }
        if (!empty($payload['loginas'])) {
            $parts[] = get_string('loginas', 'local_ltqaudit');
        }
        if (!empty($payload['origin'])) {
            $parts[] = get_string('origin', 'local_ltqaudit', $payload['origin']);
        }
        return implode('; ', $parts);
    }

    /**
     * Items of the table for the page.
     *
     * @param \stdClass[] $records Entries.
     * @return array
     */
    public static function items(array $records): array {
        global $DB;
        $userids = [];
        $contextids = [];
        foreach ($records as $record) {
            $userids[] = (int) $record->actorid;
            $userids[] = (int) $record->relateduserid;
            $contextids[] = (int) $record->contextid;
        }
        $userids = array_values(array_filter(array_unique($userids)));
        $users = [];
        if ($userids) {
            $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
            [$in, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $users = $DB->get_records_sql("SELECT u.id, u.deleted, {$fields} FROM {user} u WHERE u.id {$in}", $params);
        }
        $contextids = array_values(array_filter(array_unique($contextids)));
        if ($contextids) {
            \context_helper::preload_contexts_by_id($contextids);
        }
        $items = [];
        foreach ($records as $record) {
            $payload = seclog::decode_payload($record->payload);
            $context = $record->contextid ? \context::instance_by_id((int) $record->contextid, IGNORE_MISSING) : null;
            $items[] = [
                'id' => (int) $record->id,
                'time' => userdate((int) $record->timecreated, get_string('strftimedatetimeaccurate', 'core_langconfig')),
                'datetime' => gmdate('Y-m-d\TH:i:s\Z', (int) $record->timecreated),
                'category' => catalogue::category_label((string) $record->category),
                'event' => self::event_label((string) $record->eventname),
                'actor' => self::person($users, (int) $record->actorid, $payload['pseudonym']['actor'] ?? null),
                'related' => self::person(
                    $users,
                    (int) $record->relateduserid,
                    $payload['pseudonym']['related'] ?? null
                ),
                // Plain text: the template escapes it.
                'context' => $context ? $context->get_context_name(true, true, false) : '',
                'ip' => (string) $record->ip !== '' ? (string) $record->ip : get_string('noip', 'local_ltqaudit'),
                'details' => self::details($payload),
            ];
        }
        return $items;
    }

    /**
     * Name of a person with id, the pseudonym after a privacy request or "none".
     *
     * @param array $users Loaded persons.
     * @param int $userid Person.
     * @param string|null $pseudonym Pseudonym from the payload.
     * @return string Plain text.
     */
    private static function person(array $users, int $userid, ?string $pseudonym): string {
        if ($userid <= 0) {
            return $pseudonym !== null ? get_string('pseudonym', 'local_ltqaudit', $pseudonym)
                : get_string('nobody', 'local_ltqaudit');
        }
        if (!isset($users[$userid])) {
            return get_string('unknownuser', 'local_ltqaudit', $userid);
        }
        return get_string('personwithid', 'local_ltqaudit', ['name' => fullname($users[$userid]), 'id' => $userid]);
    }

    /**
     * Columns of the CSV download.
     *
     * @return string[]
     */
    public static function csv_columns(): array {
        return [
            'id' => 'id',
            'time' => 'time',
            'category' => 'category',
            'event' => 'event',
            'actorid' => 'actorid',
            'relateduserid' => 'relateduserid',
            'contextid' => 'contextid',
            'ip' => 'ip',
            'payload' => 'payload',
        ];
    }

    /**
     * Row of the CSV download: ids instead of names (data minimisation), time in UTC (ISO 8601), the payload as stored.
     * Text that starts with =, +, -, @, tab or carriage return gets a leading apostrophe (no formulas in spreadsheets).
     *
     * @param \stdClass $record Entry.
     * @return array
     */
    public static function csv_row(\stdClass $record): array {
        $row = [
            'id' => (int) $record->id,
            'time' => gmdate('Y-m-d\TH:i:s\Z', (int) $record->timecreated),
            'category' => (string) $record->category,
            'event' => (string) $record->eventname,
            'actorid' => (int) $record->actorid,
            'relateduserid' => (int) $record->relateduserid,
            'contextid' => (int) $record->contextid,
            'ip' => (string) $record->ip,
            'payload' => (string) $record->payload,
        ];
        foreach ($row as $key => $value) {
            if (is_string($value) && $value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
                $row[$key] = "'" . $value;
            }
        }
        return $row;
    }

    /**
     * Items of the deletion log for the page.
     *
     * @return array
     */
    public static function purge_items(): array {
        $items = [];
        foreach (seclog::purge_runs(10) as $run) {
            $items[] = [
                'time' => userdate((int) $run->timestarted, get_string('strftimedatetimeshort', 'core_langconfig')),
                'category' => $run->category === seclog::RETENTION_CATEGORY
                    ? get_string('securitylog', 'local_ltqaudit') : get_string('purgelog', 'local_ltqaudit'),
                'rule' => seclog::rule_label((string) $run->rule),
                'cutoff' => userdate((int) $run->cutoff, get_string('strftimedatetimeshort', 'core_langconfig')),
                'deleted' => (int) $run->deleted,
                'status' => get_string('purgestatus:' . ($run->status === 'done' ? 'done' : 'failed'), 'local_ltqaudit'),
            ];
        }
        return $items;
    }
}
