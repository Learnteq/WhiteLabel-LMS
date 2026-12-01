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

namespace tool_ltqmetrics\local\collectors;

use tool_ltqmetrics\local\collector;
use tool_ltqmetrics\local\family;

/**
 * Number of accounts and of active accounts, aggregated for the whole site without any reference to persons.
 *
 * Accounts are users that are not deleted, without the guest account. The account counts are exact: they are the
 * basis of the package limits (07, section 8.3) and change with administrative actions only.
 *
 * Active means not suspended and accessed within the window (user.lastaccess). A sliding window that is collected
 * every few minutes would show when a single person logs in again or stops using the site on a small instance. The
 * windows are therefore bound to full hours: they start at the start of the current hour minus the window, the counts
 * are taken once per hour and kept until the next hour starts, and counts below {@see self::MIN_GROUP} are reported
 * as 0.
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class users extends collector {
    /** @var int[] Windows of the active accounts in seconds, indexed by label value. */
    public const WINDOWS = ['1d' => DAYSECS, '7d' => 7 * DAYSECS, '30d' => 30 * DAYSECS];

    /** @var int Smallest number of active accounts that is reported; smaller numbers are reported as 0. */
    public const MIN_GROUP = 5;

    /** @var string Cache key of the hourly counts of active accounts. */
    private const ACTIVE_KEY = 'users_active_hourly';

    /**
     * Name of the collector.
     *
     * @return string
     */
    public function get_name(): string {
        return 'users';
    }

    /**
     * Counting accounts touches the largest core table, five minutes are precise enough.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 300;
    }

    /**
     * Collect the account numbers.
     *
     * @param int $now Current time.
     * @return family[]
     */
    public function collect(int $now): array {
        global $CFG, $DB;
        $guest = (int) ($CFG->siteguest ?? 0);
        $states = $DB->get_records_sql_menu(
            'SELECT suspended, COUNT(1) FROM {user} WHERE deleted = 0 AND id <> :guest GROUP BY suspended',
            ['guest' => $guest]
        );
        $active = 0;
        $suspended = 0;
        foreach ($states as $state => $count) {
            if ((int) $state === 0) {
                $active += (int) $count;
            } else {
                $suspended += (int) $count;
            }
        }

        $accounts = new family('ltq_users_accounts', 'gauge', 'Number of accounts without the guest, by state.');
        $accounts->add($active, ['state' => 'active']);
        $accounts->add($suspended, ['state' => 'suspended']);

        $recent = new family(
            'ltq_users_active',
            'gauge',
            'Accounts not suspended and accessed within the window, taken once per hour; below 5 reported as 0.'
        );
        foreach (self::hourly_active_counts($now) as $label => $count) {
            $recent->add(self::publishable($count), ['window' => $label]);
        }
        return [$accounts, $recent];
    }

    /**
     * Counts of active accounts for the current hour, taken once per hour and kept in the application cache.
     *
     * @param int $now Current time.
     * @return int[] Window label to exact count.
     */
    public static function hourly_active_counts(int $now): array {
        $hour = $now - ($now % HOURSECS);
        $cache = \cache::make('tool_ltqmetrics', 'snapshot');
        $stored = $cache->get(self::ACTIVE_KEY);
        if (is_array($stored) && (int) ($stored['hour'] ?? -1) === $hour && is_array($stored['counts'] ?? null)) {
            return $stored['counts'];
        }
        $counts = self::active_counts($hour);
        $cache->set(self::ACTIVE_KEY, ['hour' => $hour, 'counts' => $counts]);
        return $counts;
    }

    /**
     * Exact number of active accounts per window, counted from the given time minus the window.
     *
     * @param int $end Reference time, the start of an hour.
     * @return int[] Window label to count.
     */
    public static function active_counts(int $end): array {
        global $CFG, $DB;
        // One query for all windows; PostgreSQL chooses an index scan on lastaccess or a sequential scan, depending
        // on how many accounts fall into the largest window.
        $params = ['guest' => (int) ($CFG->siteguest ?? 0), 'since' => $end - max(self::WINDOWS)];
        $sums = [];
        foreach (self::WINDOWS as $seconds) {
            $key = 'since' . $seconds;
            $params[$key] = $end - $seconds;
            $sums[] = "SUM(CASE WHEN lastaccess >= :{$key} THEN 1 ELSE 0 END) AS w{$seconds}";
        }
        $row = $DB->get_record_sql(
            'SELECT ' . implode(', ', $sums) . '
               FROM {user}
              WHERE lastaccess >= :since AND deleted = 0 AND suspended = 0 AND id <> :guest',
            $params
        );
        $counts = [];
        foreach (self::WINDOWS as $label => $seconds) {
            $counts[$label] = (int) ($row->{'w' . $seconds} ?? 0);
        }
        return $counts;
    }

    /**
     * Value that may be reported for an exact count of active accounts.
     *
     * @param int $count Exact count.
     * @return int The count, or 0 if it is below {@see self::MIN_GROUP}.
     */
    public static function publishable(int $count): int {
        return $count < self::MIN_GROUP ? 0 : $count;
    }
}
