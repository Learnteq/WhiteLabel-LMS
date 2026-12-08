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

namespace local_ltqplatform\local;

use local_ltqplatform\event\limit_reached;

/**
 * Package limits after the schema ltq-limits 1.0 (07, section 8.3) and their warning levels (US-E22-002).
 *
 * The scheduled task {@see \local_ltqplatform\task\refresh_limits} counts accounts and courses, compares them with
 * the limits, records reached levels in the table local_ltqplatform_limit, notifies the administration once per
 * reached level and keeps the result in the application cache. Pages read only that cache. Limits that the
 * platform measures, such as storage, carry their usage in the field "used" of the setting.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class limits {
    /** @var int[] Warning levels in percent if a limit names none. */
    public const DEFAULT_WARN_AT = [80, 100];

    /** @var string[] Limits counted in the instance; the others need a value "used" from the platform. */
    public const LOCAL_KEYS = ['users', 'courses'];

    /** @var string Counting of accounts: not deleted and not suspended (default, 04 section 9.2). */
    public const COUNT_NOT_SUSPENDED = 'accounts_not_suspended';

    /** @var string Counting of accounts: not deleted. */
    public const COUNT_ACCOUNTS = 'accounts';

    /** @var string Counting of accounts: accessed the site in the current calendar month (US-E22-002 AK3). */
    public const COUNT_ACTIVE_MONTH = 'active_month';

    /** @var string[] Supported ways of counting accounts (OP-5.SD-06 without code change). */
    public const COUNTS = [self::COUNT_NOT_SUSPENDED, self::COUNT_ACCOUNTS, self::COUNT_ACTIVE_MONTH];

    /** @var int Largest number of limits taken from the setting. */
    public const MAX_LIMITS = 20;

    /** @var int A reached level is cleared only when the usage falls this many percentage points below it. */
    public const HYSTERESIS = 5;

    /** @var int A level reached again within this time after the last notification does not notify again. */
    public const RENOTIFY_AFTER = 7 * DAYSECS;

    /** @var string Key of the snapshot in the cache. */
    private const CACHE_KEY = 'limits';

    /**
     * Read and check the setting limits.
     *
     * @param string|null $json JSON text, the setting without one.
     * @return array With keys limits (key to array with max, warnat, count, used) and errors (string identifiers
     *     of problems, with the affected key as second element).
     */
    public static function parse(?string $json = null): array {
        $json = $json ?? platform::get('limits');
        $result = ['limits' => [], 'errors' => []];
        if ($json === '') {
            return $result;
        }
        $data = json_decode($json, true);
        if (!is_array($data) || !is_array($data['limits'] ?? null)) {
            $result['errors'][] = ['error_limits_json', ''];
            return $result;
        }
        $version = (string) ($data['schemaVersion'] ?? '');
        if (!preg_match('/^1\.\d+\.\d+$/D', $version)) {
            $result['errors'][] = ['error_limits_schema', $version];
            return $result;
        }
        foreach ($data['limits'] as $key => $limit) {
            $key = (string) $key;
            if (count($result['limits']) >= self::MAX_LIMITS) {
                $result['errors'][] = ['error_limits_toomany', (string) self::MAX_LIMITS];
                break;
            }
            if (!preg_match('/^[a-zA-Z][a-zA-Z0-9]{0,31}$/D', $key) || !is_array($limit)) {
                $result['errors'][] = ['error_limit_invalid', $key];
                continue;
            }
            $max = $limit['max'] ?? null;
            if (!is_int($max) && !is_float($max) || $max <= 0) {
                $result['errors'][] = ['error_limit_max', $key];
                continue;
            }
            $warnat = $limit['warnAt'] ?? self::DEFAULT_WARN_AT;
            if (!is_array($warnat) || $warnat === []) {
                $result['errors'][] = ['error_limit_warnat', $key];
                continue;
            }
            $levels = [];
            foreach ($warnat as $level) {
                if (!is_int($level) || $level < 1 || $level > 1000) {
                    $levels = [];
                    break;
                }
                $levels[] = $level;
            }
            if ($levels === []) {
                $result['errors'][] = ['error_limit_warnat', $key];
                continue;
            }
            $levels = array_values(array_unique($levels));
            sort($levels);
            $count = (string) ($limit['count'] ?? self::COUNT_NOT_SUSPENDED);
            if ($key === 'users' && !in_array($count, self::COUNTS, true)) {
                $result['errors'][] = ['error_limit_count', $key];
                continue;
            }
            $used = $limit['used'] ?? null;
            if ($used !== null && (!is_int($used) && !is_float($used) || $used < 0)) {
                $result['errors'][] = ['error_limit_used', $key];
                continue;
            }
            $result['limits'][$key] = [
                'max' => (float) $max,
                'warnat' => $levels,
                'count' => $count,
                'used' => $used === null ? null : (float) $used,
            ];
        }
        return $result;
    }

    /**
     * Highest warning level that a usage reaches.
     *
     * @param float $value Usage.
     * @param float $max Limit, greater than 0.
     * @param int[] $warnat Warning levels in percent.
     * @return int Level in percent, 0 if none is reached.
     */
    public static function level_for(float $value, float $max, array $warnat): int {
        if ($max <= 0) {
            return 0;
        }
        $reached = 0;
        foreach ($warnat as $level) {
            // Compare without division, so that 400 of 500 accounts is exactly 80 percent.
            if ($value * 100 >= $level * $max) {
                $reached = max($reached, (int) $level);
            }
        }
        return $reached;
    }

    /**
     * Usage of one limit.
     *
     * @param string $key Limit key.
     * @param array $limit Parsed limit.
     * @param int $now Current time.
     * @return float|null Null if the instance cannot measure it and the platform delivered no value.
     */
    public static function measure(string $key, array $limit, int $now): ?float {
        global $CFG, $DB;
        if ($key === 'users') {
            $params = ['guest' => (int) ($CFG->siteguest ?? 0)];
            $select = 'deleted = 0 AND id <> :guest';
            if ($limit['count'] === self::COUNT_NOT_SUSPENDED) {
                $select .= ' AND suspended = 0';
            } else if ($limit['count'] === self::COUNT_ACTIVE_MONTH) {
                $select .= ' AND lastaccess >= :monthstart';
                $params['monthstart'] = self::month_start($now);
            }
            return (float) $DB->count_records_select('user', $select, $params);
        }
        if ($key === 'courses') {
            return (float) $DB->count_records_select('course', 'id <> :siteid', ['siteid' => SITEID]);
        }
        return $limit['used'];
    }

    /**
     * Start of the calendar month of a time in the time zone of the server.
     *
     * @param int $now Time.
     * @return int
     */
    public static function month_start(int $now): int {
        $date = new \DateTimeImmutable('@' . $now);
        $date = $date->setTimezone(\core_date::get_server_timezone_object());
        return $date->modify('first day of this month')->setTime(0, 0)->getTimestamp();
    }

    /**
     * Usage, limit, ratio and reached level of every configured limit.
     *
     * @param int|null $now Current time.
     * @return array Limit key to array with value, max, ratio and level; limits without usage are left out.
     */
    public static function evaluate(?int $now = null): array {
        $now = $now ?? compat::now();
        $result = [];
        foreach (self::parse()['limits'] as $key => $limit) {
            $value = self::measure($key, $limit, $now);
            if ($value === null) {
                continue;
            }
            $result[$key] = [
                'value' => $value,
                'max' => $limit['max'],
                'ratio' => round($value / $limit['max'], 4),
                'level' => self::level_for($value, $limit['max'], $limit['warnat']),
            ];
        }
        return $result;
    }

    /**
     * Calculate the usage, record reached and cleared levels, notify about reached levels and fill the cache.
     *
     * A level is notified once when it is reached. It is cleared only when the usage falls HYSTERESIS percentage
     * points below it, so that a usage around the limit does not notify on every run; a level reached again within
     * RENOTIFY_AFTER after the last notification is recorded without a new message. A notification that could not be
     * delivered (no recipient, message API failed) is repeated on the next run.
     *
     * @return array The snapshot, see {@see self::snapshot()}.
     */
    public static function refresh(): array {
        global $DB;
        $now = compat::now();
        $evaluated = compat::feature_enabled('local_ltqplatform:limits') ? self::evaluate($now) : [];
        $parsed = self::parse()['limits'];
        $rows = [];
        foreach ($DB->get_records('local_ltqplatform_limit') as $row) {
            $rows[$row->limitkey . '/' . $row->level] = $row;
        }
        $pending = [];
        $seen = [];
        foreach ($evaluated as $key => $state) {
            foreach ($parsed[$key]['warnat'] as $level) {
                $id = $key . '/' . $level;
                $seen[$id] = true;
                $row = $rows[$id] ?? null;
                $reached = $state['level'] >= $level;
                $value = (int) ceil($state['value']);
                $max = (int) ceil($state['max']);
                if ($reached && ($row === null || (int) $row->timecleared > 0)) {
                    $recent = $row !== null && (int) $row->timenotified > $now - self::RENOTIFY_AFTER;
                    $record = (object) [
                        'limitkey' => $key, 'level' => $level, 'value' => $value, 'limitvalue' => $max,
                        'timereached' => $now, 'timenotified' => $recent ? (int) $row->timenotified : 0, 'timecleared' => 0,
                    ];
                    if ($row === null) {
                        $record->id = $DB->insert_record('local_ltqplatform_limit', $record);
                    } else {
                        $record->id = $row->id;
                        $DB->update_record('local_ltqplatform_limit', $record);
                    }
                    $rows[$id] = $record;
                    if (!$recent) {
                        $pending[$key][] = $record;
                    }
                    limit_reached::create_from_limit($key, $level, $value, $max)->trigger();
                } else if ($reached) {
                    $DB->update_record('local_ltqplatform_limit', (object) [
                        'id' => $row->id, 'value' => $value, 'limitvalue' => $max,
                    ]);
                    if ((int) $row->timenotified === 0) {
                        // The notification of an earlier run was not delivered.
                        $row->value = $value;
                        $row->limitvalue = $max;
                        $pending[$key][] = $row;
                    }
                } else if ($row !== null && (int) $row->timecleared === 0) {
                    $cleared = $state['value'] * 100 < max(0, $level - self::HYSTERESIS) * $state['max'];
                    $DB->update_record('local_ltqplatform_limit', (object) [
                        'id' => $row->id, 'value' => $value, 'limitvalue' => $max, 'timecleared' => $cleared ? $now : 0,
                    ]);
                }
            }
        }
        // Levels of limits that are no longer configured or measured are cleared.
        foreach ($rows as $id => $row) {
            if (!isset($seen[$id]) && (int) $row->timecleared === 0) {
                $DB->set_field('local_ltqplatform_limit', 'timecleared', $now, ['id' => $row->id]);
            }
        }
        foreach ($pending as $key => $records) {
            usort($records, fn($a, $b) => (int) $a->level <=> (int) $b->level);
            $highest = end($records);
            if (notifier::limit_reached($key, (int) $highest->level, (int) $highest->value, (int) $highest->limitvalue)) {
                foreach ($records as $record) {
                    $DB->set_field('local_ltqplatform_limit', 'timenotified', $now, ['id' => $record->id]);
                }
            }
        }
        $snapshot = self::build_snapshot($evaluated, $now, true);
        \cache::make('local_ltqplatform', 'status')->set(self::CACHE_KEY, $snapshot);
        return $snapshot;
    }

    /**
     * The last calculated state, read from the cache.
     *
     * If the cache is empty or the setting changed since the calculation, the state is rebuilt from the recorded
     * levels (one query) and a recalculation is queued, so that a page never counts accounts itself.
     *
     * @return array With keys hash (of the setting), time, complete (false if rebuilt from the table) and limits
     *     (limit key to array with value, max, ratio, level and timereached).
     */
    public static function snapshot(): array {
        $cache = \cache::make('local_ltqplatform', 'status');
        $snapshot = $cache->get(self::CACHE_KEY);
        if (is_array($snapshot) && ($snapshot['hash'] ?? '') === self::setting_hash()) {
            return $snapshot;
        }
        $snapshot = self::snapshot_from_table();
        $cache->set(self::CACHE_KEY, $snapshot);
        $task = new \local_ltqplatform\task\refresh_limits_now();
        \core\task\manager::queue_adhoc_task($task, true);
        return $snapshot;
    }

    /**
     * Remove the cached state, for example after a change of the setting.
     *
     * @return void
     */
    public static function purge_cache(): void {
        \cache::make('local_ltqplatform', 'status')->delete(self::CACHE_KEY);
    }

    /**
     * Hash of the setting, to notice changes in config.php without a recalculation on every page.
     *
     * @return string
     */
    private static function setting_hash(): string {
        return sha1(platform::get('limits'));
    }

    /**
     * Build the state from the recorded levels that are still reached.
     *
     * @return array Snapshot.
     */
    private static function snapshot_from_table(): array {
        global $DB;
        $evaluated = [];
        $parsed = self::parse()['limits'];
        $rows = $DB->get_records('local_ltqplatform_limit', ['timecleared' => 0], 'limitkey, level');
        foreach ($rows as $row) {
            if (!isset($parsed[$row->limitkey])) {
                continue;
            }
            // The table keeps whole numbers; the limit itself comes from the setting.
            $max = (float) $parsed[$row->limitkey]['max'];
            $evaluated[$row->limitkey] = [
                'value' => (float) $row->value,
                'max' => $max,
                'ratio' => $max > 0 ? round($row->value / $max, 4) : 0.0,
                'level' => max((int) $row->level, (int) ($evaluated[$row->limitkey]['level'] ?? 0)),
            ];
        }
        return self::build_snapshot($evaluated, compat::now(), false, $rows);
    }

    /**
     * Assemble a snapshot.
     *
     * @param array $evaluated Result of {@see self::evaluate()}.
     * @param int $now Current time.
     * @param bool $complete Whether every limit was calculated.
     * @param array|null $rows Recorded levels, read if not given.
     * @return array
     */
    private static function build_snapshot(array $evaluated, int $now, bool $complete, ?array $rows = null): array {
        global $DB;
        $rows = $rows ?? $DB->get_records('local_ltqplatform_limit', ['timecleared' => 0]);
        $limits = [];
        foreach ($evaluated as $key => $state) {
            $timereached = 0;
            foreach ($rows as $row) {
                if ($row->limitkey === $key && (int) $row->level === (int) $state['level']) {
                    $timereached = (int) $row->timereached;
                }
            }
            $limits[$key] = [
                'value' => (float) $state['value'],
                'max' => (float) $state['max'],
                'ratio' => (float) $state['ratio'],
                'level' => (int) $state['level'],
                'timereached' => $timereached,
            ];
        }
        ksort($limits);
        return ['hash' => self::setting_hash(), 'time' => $now, 'complete' => $complete, 'limits' => $limits];
    }

    /**
     * Readable name of a limit.
     *
     * @param string $key Limit key.
     * @return string
     */
    public static function name(string $key): string {
        $identifier = 'limit_' . strtolower($key);
        if (get_string_manager()->string_exists($identifier, 'local_ltqplatform')) {
            return get_string($identifier, 'local_ltqplatform');
        }
        return $key;
    }
}
