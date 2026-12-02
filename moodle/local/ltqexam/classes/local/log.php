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

namespace local_ltqexam\local;

/**
 * Log of the session protection (table local_ltqexam_log; 07, section 4.10).
 *
 * The log only holds two kinds of entries: a session warning was shown and a session was extended. It never holds
 * saving operations, answers or data about the behaviour of a person such as tab changes, focus, camera, microphone
 * or keystrokes (ADR-0007). The saved state of the answers is part of the attempt of the core.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class log {
    /** @var string Table of the log. */
    public const TABLE = 'local_ltqexam_log';

    /** @var string A session warning was shown. */
    public const WARNED = 'warned';

    /** @var string A session was extended. */
    public const EXTENDED = 'extended';

    /** @var string[] Allowed kinds. */
    public const KINDS = [self::WARNED, self::EXTENDED];

    /** @var int Seconds in which a second entry of the same kind and attempt is not logged again. */
    public const GAP = 300;

    /** @var int Default days of retention (05, section 9.3: 1 year). */
    public const DEFAULT_RETENTION_DAYS = 365;

    /**
     * Add an entry.
     *
     * @param int $attemptid Quiz attempt.
     * @param int $userid Person of the attempt.
     * @param string $kind warned or extended.
     * @return int Id of the entry, 0 if an entry of the same kind and attempt was logged in the last GAP seconds.
     * @throws \coding_exception For unknown kinds.
     */
    public static function add(int $attemptid, int $userid, string $kind): int {
        global $DB;
        if (!in_array($kind, self::KINDS, true)) {
            throw new \coding_exception('Unknown kind of log entry.');
        }
        $now = compat::now();
        if (
            $DB->record_exists_select(
                self::TABLE,
                'attemptid = :attemptid AND kind = :kind AND timecreated > :since',
                ['attemptid' => $attemptid, 'kind' => $kind, 'since' => $now - self::GAP]
            )
        ) {
            return 0;
        }
        return (int) $DB->insert_record(self::TABLE, (object) [
            'attemptid' => $attemptid,
            'userid' => $userid,
            'kind' => $kind,
            'timecreated' => $now,
        ]);
    }

    /**
     * Remove the entries of a deleted attempt.
     *
     * @param int $attemptid Quiz attempt.
     * @return void
     */
    public static function delete_for_attempt(int $attemptid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['attemptid' => $attemptid]);
    }

    /**
     * Days of retention, from the setting retentiondays of the plugin.
     *
     * @return int
     */
    public static function retention_days(): int {
        $days = (int) get_config('local_ltqexam', 'retentiondays');
        return $days > 0 ? $days : self::DEFAULT_RETENTION_DAYS;
    }

    /**
     * Remove entries older than the retention period and entries of attempts that no longer exist.
     *
     * @return int Number of removed entries.
     */
    public static function purge_expired(): int {
        global $DB;
        $cutoff = compat::now() - self::retention_days() * DAYSECS;
        $params = ['cutoff' => $cutoff];
        $count = $DB->count_records_select(self::TABLE, 'timecreated < :cutoff', $params);
        if ($count) {
            $DB->delete_records_select(self::TABLE, 'timecreated < :cutoff', $params);
        }
        return $count + self::delete_orphans();
    }

    /**
     * Remove entries of attempts that no longer exist, for example after the deletion of a quiz or a course, where
     * the core removes the attempts without the hook attempt_state_changed.
     *
     * @return int Number of removed entries.
     */
    public static function delete_orphans(): int {
        global $DB;
        $select = 'attemptid NOT IN (SELECT id FROM {quiz_attempts})';
        $count = $DB->count_records_select(self::TABLE, $select);
        if ($count) {
            $DB->delete_records_select(self::TABLE, $select);
        }
        return $count;
    }
}
