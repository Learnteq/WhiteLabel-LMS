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

namespace local_ltqcompliance\local;

/**
 * Retention of evidence (05, section 9.5; 07, section 5): assignments that ended are deleted with their history and
 * notifications after the retention period, by default three years after the end. An assignment ends when its
 * validity expired, when it was withdrawn, and for a completion without validity when the rule no longer applies to
 * the person (timewithdrawn set by the recalculation, for example after leaving the target group or the suspension
 * of the account). Completions without validity of suspended accounts end at the latest with the retention period
 * after the completion, also when the rule is disabled. Open assignments and completions of persons to whom the rule
 * applies stay.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class retention {
    /** @var int Default retention: three years. */
    public const DEFAULT_RETENTION = 3 * 365 * DAYSECS;

    /**
     * Retention period in seconds (setting retention, at least one year).
     *
     * @return int
     */
    public static function period(): int {
        $value = (int) get_config('local_ltqcompliance', 'retention');
        return $value >= 365 * DAYSECS ? $value : self::DEFAULT_RETENTION;
    }

    /**
     * Delete ended assignments after the retention period.
     *
     * @return int Number of deleted assignments.
     */
    public static function purge(): int {
        global $DB;
        $cutoff = compat::now() - self::period();
        $ids = $DB->get_fieldset_sql(
            'SELECT a.id
               FROM {' . assignment::TABLE . '} a
               JOIN {user} u ON u.id = a.userid
              WHERE (a.status = :expired AND a.timeexpires > 0 AND a.timeexpires < :cutoff1)
                 OR (a.status = :withdrawn AND a.timewithdrawn > 0 AND a.timewithdrawn < :cutoff2)
                 OR (a.status = :completed1 AND a.timeexpires = 0 AND a.timewithdrawn > 0 AND a.timewithdrawn < :cutoff3)
                 OR (a.status = :completed2 AND a.timeexpires = 0 AND u.suspended = 1 AND a.timecompleted < :cutoff4)',
            ['expired' => assignment::EXPIRED, 'withdrawn' => assignment::WITHDRAWN, 'completed1' => assignment::COMPLETED,
                'completed2' => assignment::COMPLETED, 'cutoff1' => $cutoff, 'cutoff2' => $cutoff, 'cutoff3' => $cutoff,
                'cutoff4' => $cutoff]
        );
        foreach (array_chunk($ids, 500) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $DB->delete_records_select(assignment::NOTICE_TABLE, "asgid {$in}", $params);
            $DB->delete_records_select(assignment::HIST_TABLE, "asgid {$in}", $params);
            $DB->delete_records_select(assignment::TABLE, "id {$in}", $params);
        }
        return count($ids);
    }
}
