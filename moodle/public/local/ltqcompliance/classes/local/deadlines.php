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
 * Scheduled processing of deadlines and cycles (US-E11-002 AK2, US-E11-003 AK1 to AK3).
 *
 * Marks open assignments with a passed deadline as overdue, takes over course completions that were not reported by
 * an event (for example after a restore), starts renewals in the renewal window, marks completions with an ended
 * validity as expired and starts the next cycle. The course progress of a renewal is reset with the privacy API of
 * core_completion when the setting resetonrecert is on; the previous cycle keeps its completion and evidence.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deadlines {
    /**
     * Run all steps.
     *
     * @return array Counts overdue, completed, renewed and expired.
     */
    public static function process(): array {
        $stats = ['overdue' => 0, 'completed' => 0, 'renewed' => 0, 'expired' => 0];
        if (!compat::feature_enabled()) {
            return $stats;
        }
        $rules = rule::get_all();
        $now = compat::now();
        $stats['completed'] = self::catch_up_completions($rules, $now);
        $stats['overdue'] = self::mark_overdue($rules, $now);
        $stats['renewed'] = self::start_renewals($rules, $now);
        $stats['expired'] = self::expire($rules, $now);
        return $stats;
    }

    /**
     * Mark open assignments with a passed deadline as overdue.
     *
     * @param \stdClass[] $rules Rules indexed by id.
     * @param int $now Current time.
     * @return int
     */
    public static function mark_overdue(array $rules, int $now): int {
        global $DB;
        $records = $DB->get_records_select(
            assignment::TABLE,
            'status IN (:assigned, :inprogress) AND timedue > 0 AND timedue < :now',
            ['assigned' => assignment::ASSIGNED, 'inprogress' => assignment::INPROGRESS, 'now' => $now],
            'id'
        );
        foreach ($records as $asg) {
            assignment::mark_overdue($asg, $rules[$asg->ruleid] ?? null);
        }
        return count($records);
    }

    /**
     * Complete open assignments whose course was completed without the event reaching the plugin.
     *
     * @param \stdClass[] $rules Rules indexed by id.
     * @param int $now Current time.
     * @return int
     */
    public static function catch_up_completions(array $rules, int $now): int {
        global $DB;
        $records = $DB->get_records_sql(
            'SELECT a.*, cc.timecompleted AS coursecompleted
               FROM {' . assignment::TABLE . '} a
               JOIN {course_completions} cc ON cc.userid = a.userid AND cc.course = a.courseid
              WHERE a.status IN (:assigned, :inprogress, :overdue) AND cc.timecompleted IS NOT NULL',
            ['assigned' => assignment::ASSIGNED, 'inprogress' => assignment::INPROGRESS, 'overdue' => assignment::OVERDUE]
        );
        $count = 0;
        foreach ($records as $asg) {
            $rule = $rules[$asg->ruleid] ?? null;
            $time = (int) $asg->coursecompleted;
            unset($asg->coursecompleted);
            $previous = assignment::previous($asg);
            if ($rule && assignment::completion_counts($rule, $asg, $time, $previous, $now)) {
                assignment::complete($asg, $time, 'course', 0, $rule, $previous);
                $count++;
            }
        }
        return $count;
    }

    /**
     * Start the next cycle of completions in the renewal window of their rule (US-E11-003 AK3).
     *
     * @param \stdClass[] $rules Rules indexed by id.
     * @param int $now Current time.
     * @return int
     */
    public static function start_renewals(array $rules, int $now): int {
        global $DB;
        $count = 0;
        foreach ($rules as $rule) {
            if (empty($rule->enabled) || (int) $rule->recurmonths <= 0 || (int) $rule->recurwindowdays <= 0) {
                continue;
            }
            $records = $DB->get_records_select(
                assignment::TABLE,
                'ruleid = :ruleid AND status = :completed AND timeexpires > :now AND timeexpires <= :limit',
                ['ruleid' => $rule->id, 'completed' => assignment::COMPLETED, 'now' => $now,
                    'limit' => $now + (int) $rule->recurwindowdays * DAYSECS],
                'id'
            );
            foreach ($records as $asg) {
                if (self::start_next_cycle($rule, $asg)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    /**
     * Mark completions with an ended validity as expired and start the next cycle (US-E11-003 AK1).
     *
     * @param \stdClass[] $rules Rules indexed by id.
     * @param int $now Current time.
     * @return int Number of expired assignments.
     */
    public static function expire(array $rules, int $now): int {
        global $DB;
        $records = $DB->get_records_select(
            assignment::TABLE,
            'status = :completed AND timeexpires > 0 AND timeexpires <= :now',
            ['completed' => assignment::COMPLETED, 'now' => $now],
            'id'
        );
        foreach ($records as $asg) {
            $rule = $rules[$asg->ruleid] ?? null;
            $asg = assignment::expire($asg, $rule);
            if ($rule && !empty($rule->enabled)) {
                self::start_next_cycle($rule, $asg);
            }
        }
        return count($records);
    }

    /**
     * Start the next cycle after a completion, unless it exists or the rule no longer applies.
     *
     * @param \stdClass $rule Rule.
     * @param \stdClass $asg Completed or expired cycle.
     * @return bool True if a cycle was started.
     */
    public static function start_next_cycle(\stdClass $rule, \stdClass $asg): bool {
        global $DB;
        if (!$DB->record_exists('course', ['id' => $rule->courseid])) {
            return false;
        }
        // Same lock as the recalculation, so that both never create the same cycle (QA-K0.1.0-003).
        $lock = compat::get_lock(sync::lock_name((int) $rule->id), 10);
        if ($lock === null) {
            // The recalculation of the rule starts the cycle of an expired assignment; a renewal follows next run.
            return false;
        }
        try {
            if (
                $DB->record_exists(assignment::TABLE, ['ruleid' => $asg->ruleid, 'userid' => $asg->userid,
                    'cycle' => (int) $asg->cycle + 1])
            ) {
                return false;
            }
            if (!evaluator::matches($rule, (int) $asg->userid)) {
                return false;
            }
            if (self::reset_enabled()) {
                compat::reset_completion((int) $asg->userid, (int) $asg->courseid);
            }
            assignment::create($rule, (int) $asg->userid, $asg, 'recert', null, 0);
            sync::enrol((int) $rule->courseid, [(int) $asg->userid]);
            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * Whether the course progress is reset for a new cycle (setting resetonrecert, on by default).
     *
     * @return bool
     */
    public static function reset_enabled(): bool {
        return get_config('local_ltqcompliance', 'resetonrecert') !== '0';
    }

    /**
     * Prepare a new cycle that the recalculation starts after an expired or withdrawn cycle (QA-K0.1.0-009).
     *
     * A course completion that is not newer than the last completion of the rule belongs to an earlier cycle. It
     * cannot complete the new cycle and, while it exists, the course cannot be completed again. Like a renewal of the
     * deadlines, the course progress is then reset when the setting resetonrecert is on.
     *
     * @param \stdClass $rule Rule.
     * @param int $userid Person.
     * @param int $coursecompleted Time of the current course completion, 0 for none.
     * @return int Course completion that may complete the new cycle, 0 for none.
     */
    public static function prepare_new_cycle(\stdClass $rule, int $userid, int $coursecompleted): int {
        global $DB;
        if ($coursecompleted <= 0) {
            return 0;
        }
        $lastcompleted = (int) $DB->get_field_sql(
            'SELECT MAX(timecompleted) FROM {' . assignment::TABLE . '} WHERE ruleid = :ruleid AND userid = :userid',
            ['ruleid' => $rule->id, 'userid' => $userid]
        );
        if ($lastcompleted <= 0 || $coursecompleted > $lastcompleted) {
            return $coursecompleted;
        }
        if (self::reset_enabled()) {
            compat::reset_completion($userid, (int) $rule->courseid);
        }
        return 0;
    }
}
