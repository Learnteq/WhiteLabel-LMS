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

use local_ltqcompliance\event\assignment_completed;
use local_ltqcompliance\event\assignment_created;
use local_ltqcompliance\event\assignment_expired;
use local_ltqcompliance\event\assignment_overdue;
use local_ltqcompliance\event\assignment_withdrawn;

/**
 * Assignments of mandatory trainings and their states (US-E11-001 to US-E11-003; 07, section 4.5).
 *
 * One record per person, rule and cycle. Every change of the state closes the current record of the history
 * (validto) and opens a new one, so that the state on any key date can be read (asof). A new cycle is a new record;
 * the previous record stays with its completion and evidence.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assignment {
    /** @var string Table of the assignments. */
    public const TABLE = 'local_ltqcompliance_asg';

    /** @var string Table of the history. */
    public const HIST_TABLE = 'local_ltqcompliance_hist';

    /** @var string Table of the sent notifications. */
    public const NOTICE_TABLE = 'local_ltqcompliance_notice';

    /** @var string Assigned, not started. */
    public const ASSIGNED = 'assigned';

    /** @var string Started, not completed. */
    public const INPROGRESS = 'inprogress';

    /** @var string Completed. */
    public const COMPLETED = 'completed';

    /** @var string Deadline passed without completion. */
    public const OVERDUE = 'overdue';

    /** @var string Validity of the completion ended; a new cycle follows. */
    public const EXPIRED = 'expired';

    /** @var string The rule no longer applies to the person. */
    public const WITHDRAWN = 'withdrawn';

    /** @var string[] All states. */
    public const STATUSES = [self::ASSIGNED, self::INPROGRESS, self::COMPLETED, self::OVERDUE, self::EXPIRED, self::WITHDRAWN];

    /** @var string[] States of an assignment that still has to be completed. */
    public const OPEN = [self::ASSIGNED, self::INPROGRESS, self::OVERDUE];

    /** @var string[] Causes in the history; profile marks a withdrawal after a change of a field of the person. */
    public const CAUSES = ['rule', 'cron', 'completion', 'recert', 'withdraw', 'profile', 'manual'];

    /**
     * Assignment or null.
     *
     * @param int $id Assignment.
     * @return \stdClass|null
     */
    public static function get(int $id): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $id]) ?: null;
    }

    /**
     * Previous cycle of an assignment or null.
     *
     * @param \stdClass $asg Assignment.
     * @return \stdClass|null
     */
    public static function previous(\stdClass $asg): ?\stdClass {
        global $DB;
        if ((int) $asg->cycle <= 1) {
            return null;
        }
        return $DB->get_record(self::TABLE, ['ruleid' => $asg->ruleid, 'userid' => $asg->userid,
            'cycle' => (int) $asg->cycle - 1]) ?: null;
    }

    /**
     * Latest cycle of a person in a rule or null.
     *
     * @param int $ruleid Rule.
     * @param int $userid Person.
     * @return \stdClass|null
     */
    public static function latest(int $ruleid, int $userid): ?\stdClass {
        global $DB;
        $records = $DB->get_records(self::TABLE, ['ruleid' => $ruleid, 'userid' => $userid], 'cycle DESC', '*', 0, 1);
        return $records ? reset($records) : null;
    }

    /**
     * Add months to a time in the time zone of the server. A day that the target month does not have becomes its last
     * day (31 January plus one month is 28 or 29 February), so that a validity never runs into the next month.
     *
     * @param int $time Time.
     * @param int $months Months.
     * @return int
     */
    public static function add_months(int $time, int $months): int {
        $date = new \DateTime('@' . $time);
        $date->setTimezone(\core_date::get_server_timezone_object());
        $day = (int) $date->format('j');
        $total = (int) $date->format('Y') * 12 + (int) $date->format('n') - 1 + $months;
        $year = intdiv($total, 12);
        $month = $total % 12 + 1;
        $last = (int) (new \DateTime(sprintf('%04d-%02d-01', $year, $month), $date->getTimezone()))->format('t');
        $date->setDate($year, $month, min($day, $last));
        return $date->getTimestamp();
    }

    /**
     * Last second of the day of a time in a time zone: deadlines count whole days (QA-K0.1.0-006).
     *
     * @param int $time Time.
     * @param \DateTimeZone|null $timezone Time zone, null for the time zone of the server.
     * @return int
     */
    public static function end_of_day(int $time, ?\DateTimeZone $timezone = null): int {
        $date = new \DateTime('@' . $time);
        $date->setTimezone($timezone ?? \core_date::get_server_timezone_object());
        $date->setTime(23, 59, 59);
        return $date->getTimestamp();
    }

    /**
     * Add whole calendar days to a time in the time zone of the server and return the end of that day, so that a
     * change of the daylight saving time does not move the deadline to another day.
     *
     * @param int $time Time.
     * @param int $days Days.
     * @return int
     */
    public static function add_days_end(int $time, int $days): int {
        $date = new \DateTime('@' . $time);
        $date->setTimezone(\core_date::get_server_timezone_object());
        if ($days > 0) {
            $date->modify('+' . $days . ' days');
        }
        $date->setTime(23, 59, 59);
        return $date->getTimestamp();
    }

    /**
     * Hire dates of persons from the profile field of the rule (data type datetime).
     *
     * @param \stdClass $rule Rule.
     * @param int[] $userids Persons.
     * @return array Person to time, only persons with a date.
     */
    public static function hire_dates(\stdClass $rule, array $userids): array {
        global $DB;
        if ($rule->duemode !== 'afterhire' || empty($rule->hirefield) || !$userids) {
            return [];
        }
        $dates = [];
        foreach (array_chunk($userids, 1000) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $params['shortname'] = $rule->hirefield;
            $records = $DB->get_records_sql(
                "SELECT d.userid, d.data
                   FROM {user_info_data} d
                   JOIN {user_info_field} f ON f.id = d.fieldid
                  WHERE f.shortname = :shortname AND d.userid {$in}",
                $params
            );
            foreach ($records as $record) {
                if ((int) $record->data > 0) {
                    $dates[(int) $record->userid] = (int) $record->data;
                }
            }
        }
        return $dates;
    }

    /**
     * Times of course completion of persons in a course.
     *
     * @param int $courseid Course.
     * @param int[] $userids Persons.
     * @return array Person to time of completion.
     */
    public static function course_completions(int $courseid, array $userids): array {
        global $DB;
        $times = [];
        foreach (array_chunk($userids, 1000) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
            $params['courseid'] = $courseid;
            $records = $DB->get_records_select_menu(
                'course_completions',
                "course = :courseid AND timecompleted IS NOT NULL AND userid {$in}",
                $params,
                '',
                'userid, timecompleted'
            );
            foreach ($records as $userid => $time) {
                $times[(int) $userid] = (int) $time;
            }
        }
        return $times;
    }

    /**
     * Deadline of a new assignment (US-E11-002 AK1).
     *
     * The first cycle uses the mode of the rule: days after the assignment, days after the hire date (falls back to
     * the assignment without a date) or the fixed date. A renewal is due at the end of the previous validity when it
     * starts early in the renewal window, otherwise the days of the rule after the start of the cycle. Relative
     * deadlines end at the end of the day in the time zone of the server; the fixed date was stored as the end of the
     * chosen day.
     *
     * @param \stdClass $rule Rule.
     * @param int $timeassigned Time of the assignment.
     * @param \stdClass|null $previous Previous cycle.
     * @param int|null $hiredate Hire date or null.
     * @return int
     */
    public static function compute_due(\stdClass $rule, int $timeassigned, ?\stdClass $previous, ?int $hiredate): int {
        $days = max(0, (int) $rule->dueoffsetdays);
        if ($previous !== null) {
            if ((int) $previous->timeexpires > $timeassigned) {
                return self::end_of_day((int) $previous->timeexpires);
            }
            return self::add_days_end($timeassigned, $days);
        }
        switch ($rule->duemode) {
            case 'fixed':
                return (int) $rule->duedate;
            case 'afterhire':
                return self::add_days_end($hiredate ?: $timeassigned, $days);
        }
        return self::add_days_end($timeassigned, $days);
    }

    /**
     * End of the validity of a completion (US-E11-003 AK1 and AK3).
     *
     * The cycle counts from the completion or from the deadline. A renewal completed before the end of the previous
     * validity counts from that end, so early renewals do not shorten the validity.
     *
     * @param \stdClass $rule Rule.
     * @param \stdClass $asg Assignment.
     * @param int $timecompleted Time of the completion.
     * @param \stdClass|null $previous Previous cycle.
     * @return int 0 without cycle.
     */
    public static function compute_expiry(\stdClass $rule, \stdClass $asg, int $timecompleted, ?\stdClass $previous): int {
        if ((int) $rule->recurmonths <= 0) {
            return 0;
        }
        $base = $rule->recurbase === 'duedate' && (int) $asg->timedue > 0 ? (int) $asg->timedue : $timecompleted;
        if ($previous !== null && (int) $previous->timeexpires > $timecompleted) {
            $base = (int) $previous->timeexpires;
        }
        return self::add_months($base, (int) $rule->recurmonths);
    }

    /**
     * Whether a course completion completes an assignment: a renewal needs a completion after the previous one, and
     * an old completion of a rule with cycle only counts while it is still valid.
     *
     * @param \stdClass $rule Rule.
     * @param \stdClass $asg Assignment.
     * @param int $timecompleted Time of the course completion, 0 for none.
     * @param \stdClass|null $previous Previous cycle.
     * @param int $now Current time.
     * @return bool
     */
    public static function completion_counts(
        \stdClass $rule,
        \stdClass $asg,
        int $timecompleted,
        ?\stdClass $previous,
        int $now
    ): bool {
        if ($timecompleted <= 0) {
            return false;
        }
        if ($previous !== null && (int) $previous->timecompleted > 0 && $timecompleted <= (int) $previous->timecompleted) {
            return false;
        }
        if ((int) $rule->recurmonths > 0 && $previous === null) {
            $expiry = self::compute_expiry($rule, $asg, $timecompleted, null);
            if ($expiry <= $now) {
                return false;
            }
        }
        return true;
    }

    /**
     * Create an assignment with its first history record; an existing valid course completion completes it at once.
     *
     * @param \stdClass $rule Rule.
     * @param int $userid Person.
     * @param \stdClass|null $previous Previous cycle, null for the first assignment.
     * @param string $cause Cause in the history (rule or recert).
     * @param int|null $hiredate Hire date if known.
     * @param int|null $timecompleted Course completion if known, null to look it up.
     * @return \stdClass
     */
    public static function create(
        \stdClass $rule,
        int $userid,
        ?\stdClass $previous,
        string $cause = 'rule',
        ?int $hiredate = null,
        ?int $timecompleted = null
    ): \stdClass {
        global $DB;
        $now = compat::now();
        if ($hiredate === null && $rule->duemode === 'afterhire') {
            $hiredate = self::hire_dates($rule, [$userid])[$userid] ?? null;
        }
        $asg = (object) [
            'ruleid' => (int) $rule->id,
            'userid' => $userid,
            'courseid' => (int) $rule->courseid,
            'cycle' => $previous ? (int) $previous->cycle + 1 : 1,
            'status' => self::ASSIGNED,
            'timeassigned' => $now,
            'timedue' => self::compute_due($rule, $now, $previous, $hiredate),
            'timecompleted' => 0,
            'timeexpires' => 0,
            'timewithdrawn' => 0,
            'completionsource' => null,
            'evidencecomponent' => null,
            'evidenceitemid' => 0,
            'timemodified' => $now,
        ];
        try {
            $asg->id = $DB->insert_record(self::TABLE, $asg);
        } catch (\dml_write_exception $e) {
            // A parallel run created the cycle first (unique index on rule, person and cycle); use it.
            $existing = $DB->get_record(self::TABLE, ['ruleid' => $asg->ruleid, 'userid' => $userid, 'cycle' => $asg->cycle]);
            if (!$existing) {
                throw $e;
            }
            return $existing;
        }
        self::add_history($asg, $cause, 0, null, $now);
        assignment_created::create(self::event_data($asg, $rule, [
            'cycle' => (int) $asg->cycle,
            'timedue' => (int) $asg->timedue,
        ]))->trigger();

        if ($timecompleted === null) {
            $timecompleted = self::course_completions((int) $rule->courseid, [$userid])[$userid] ?? 0;
        }
        if (self::completion_counts($rule, $asg, (int) $timecompleted, $previous, $now)) {
            $asg = self::complete($asg, (int) $timecompleted, 'course', 0, $rule, $previous);
        } else if ($previous === null && self::has_progress($userid, (int) $rule->courseid)) {
            $asg = self::transition($asg, self::INPROGRESS, 'completion', [], 0);
        }
        return $asg;
    }

    /**
     * Data of an event about an assignment.
     *
     * @param \stdClass $asg Assignment.
     * @param \stdClass|null $rule Rule.
     * @param array $other Additional values of other.
     * @return array
     */
    public static function event_data(\stdClass $asg, ?\stdClass $rule, array $other): array {
        global $DB;
        $idnumber = $rule ? (string) $rule->idnumber
            : (string) $DB->get_field(rule::TABLE, 'idnumber', ['id' => $asg->ruleid]);
        $context = \context_course::instance((int) $asg->courseid, IGNORE_MISSING) ?: \context_system::instance();
        return [
            'context' => $context,
            'objectid' => (int) $asg->id,
            'relateduserid' => (int) $asg->userid,
            'other' => ['ruleidnumber' => $idnumber] + $other,
        ];
    }

    /**
     * Change the state: update the assignment, close the current history record and open a new one.
     *
     * @param \stdClass $asg Assignment.
     * @param string $status New state.
     * @param string $cause Cause in the history.
     * @param array $changes Further fields of the assignment.
     * @param int $usermodified Person who caused the change, 0 for the system.
     * @param string|null $note Reason of a manual change.
     * @return \stdClass
     */
    public static function transition(
        \stdClass $asg,
        string $status,
        string $cause,
        array $changes,
        int $usermodified,
        ?string $note = null
    ): \stdClass {
        global $DB;
        $now = compat::now();
        foreach ($changes as $field => $value) {
            $asg->$field = $value;
        }
        $asg->status = $status;
        $asg->timemodified = $now;
        $DB->update_record(self::TABLE, $asg);
        self::add_history($asg, $cause, $usermodified, $note, $now);
        return $asg;
    }

    /**
     * Close the current history record of an assignment and open a new one with its current values.
     *
     * @param \stdClass $asg Assignment.
     * @param string $cause Cause.
     * @param int $usermodified Person, 0 for the system.
     * @param string|null $note Reason.
     * @param int $now Time of the change.
     * @return void
     */
    private static function add_history(\stdClass $asg, string $cause, int $usermodified, ?string $note, int $now): void {
        global $DB;
        $DB->set_field_select(self::HIST_TABLE, 'validto', $now, 'asgid = :asgid AND validto IS NULL', ['asgid' => $asg->id]);
        $DB->insert_record(self::HIST_TABLE, (object) [
            'asgid' => (int) $asg->id,
            'userid' => (int) $asg->userid,
            'status' => $asg->status,
            'timedue' => (int) $asg->timedue,
            'timeexpires' => (int) $asg->timeexpires,
            'validfrom' => $now,
            'validto' => null,
            'cause' => $cause,
            'note' => $note === null || trim($note) === '' ? null : \core_text::substr(trim($note), 0, 255),
            'usermodified' => $usermodified,
        ]);
    }

    /**
     * Whether a person completed at least one activity of a course.
     *
     * @param int $userid Person.
     * @param int $courseid Course.
     * @return bool
     */
    public static function has_progress(int $userid, int $courseid): bool {
        global $DB;
        return $DB->record_exists_sql(
            'SELECT 1
               FROM {course_modules_completion} cmc
               JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
              WHERE cm.course = :courseid AND cmc.userid = :userid AND cmc.completionstate > 0',
            ['courseid' => $courseid, 'userid' => $userid]
        );
    }

    /**
     * Mark an assignment as started (first completed activity).
     *
     * @param \stdClass $asg Assignment.
     * @return \stdClass
     */
    public static function start(\stdClass $asg): \stdClass {
        if ($asg->status !== self::ASSIGNED) {
            return $asg;
        }
        return self::transition($asg, self::INPROGRESS, 'completion', [], 0);
    }

    /**
     * Complete an open assignment, compute the validity and link the certificate as evidence.
     *
     * @param \stdClass $asg Assignment.
     * @param int $timecompleted Time of the completion.
     * @param string $source course, manual or import.
     * @param int $usermodified Person, 0 for the system.
     * @param \stdClass|null $rule Rule if known.
     * @param \stdClass|null $previous Previous cycle if known.
     * @return \stdClass
     */
    public static function complete(
        \stdClass $asg,
        int $timecompleted,
        string $source,
        int $usermodified,
        ?\stdClass $rule = null,
        ?\stdClass $previous = null
    ): \stdClass {
        if (!in_array($asg->status, self::OPEN, true)) {
            return $asg;
        }
        $rule = $rule ?? rule::get((int) $asg->ruleid);
        $previous = $previous ?? self::previous($asg);
        $expiry = $rule ? self::compute_expiry($rule, $asg, $timecompleted, $previous) : 0;
        $issue = compat::customcert_issue((int) $asg->userid, (int) $asg->courseid);
        $asg = self::transition($asg, self::COMPLETED, $source === 'course' ? 'completion' : 'manual', [
            'timecompleted' => $timecompleted,
            'timeexpires' => $expiry,
            'completionsource' => $source,
            'evidencecomponent' => $issue ? 'mod_customcert' : null,
            'evidenceitemid' => $issue ?? 0,
        ], $usermodified);
        assignment_completed::create(self::event_data($asg, $rule, [
            'cycle' => (int) $asg->cycle,
            'timecompleted' => $timecompleted,
            'timeexpires' => $expiry,
        ]))->trigger();
        return $asg;
    }

    /**
     * Mark an open assignment as overdue (US-E11-002 AK2).
     *
     * @param \stdClass $asg Assignment.
     * @param \stdClass|null $rule Rule if known.
     * @return \stdClass
     */
    public static function mark_overdue(\stdClass $asg, ?\stdClass $rule = null): \stdClass {
        if (!in_array($asg->status, [self::ASSIGNED, self::INPROGRESS], true)) {
            return $asg;
        }
        $asg = self::transition($asg, self::OVERDUE, 'cron', [], 0);
        assignment_overdue::create(self::event_data($asg, $rule, [
            'cycle' => (int) $asg->cycle,
            'timedue' => (int) $asg->timedue,
        ]))->trigger();
        return $asg;
    }

    /**
     * Withdraw an open assignment because the rule no longer applies (US-E11-001 AK2). Completions, certificates and
     * the enrolment stay.
     *
     * @param \stdClass $asg Assignment.
     * @param \stdClass|null $rule Rule if known.
     * @param int $usermodified Person, 0 for the system.
     * @param string $cause Cause in the history: withdraw, or profile when a field of the active person changed.
     * @return \stdClass
     */
    public static function withdraw(
        \stdClass $asg,
        ?\stdClass $rule = null,
        int $usermodified = 0,
        string $cause = 'withdraw'
    ): \stdClass {
        if (!in_array($asg->status, self::OPEN, true)) {
            return $asg;
        }
        $asg = self::transition($asg, self::WITHDRAWN, $cause, ['timewithdrawn' => compat::now()], $usermodified);
        assignment_withdrawn::create(self::event_data($asg, $rule, ['cycle' => (int) $asg->cycle]))->trigger();
        return $asg;
    }

    /**
     * Mark a completed assignment as expired (US-E11-003 AK1).
     *
     * @param \stdClass $asg Assignment.
     * @param \stdClass|null $rule Rule if known.
     * @return \stdClass
     */
    public static function expire(\stdClass $asg, ?\stdClass $rule = null): \stdClass {
        if ($asg->status !== self::COMPLETED) {
            return $asg;
        }
        $asg = self::transition($asg, self::EXPIRED, 'recert', [], 0);
        assignment_expired::create(self::event_data($asg, $rule, ['cycle' => (int) $asg->cycle]))->trigger();
        return $asg;
    }

    /**
     * Change the deadline of one open assignment with a reason (US-E11-002 AK3). The history keeps person, time and
     * reason; an overdue assignment with a deadline in the future is open again. The new deadline is the end of the
     * chosen day in the time zone of the person who changes it; a day before today is rejected.
     *
     * @param \stdClass $asg Assignment.
     * @param int $timedue New deadline (any time of the chosen day).
     * @param string $reason Reason.
     * @param int $userid Person who changes.
     * @return \stdClass
     * @throws \moodle_exception notopen if the assignment is not open, pastdeadline for a day before today.
     */
    public static function extend(\stdClass $asg, int $timedue, string $reason, int $userid): \stdClass {
        if (!in_array($asg->status, self::OPEN, true)) {
            throw new \moodle_exception('error:notopen', 'local_ltqcompliance');
        }
        if (trim($reason) === '' || $timedue <= 0) {
            throw new \invalid_parameter_exception('A deadline and a reason are required.');
        }
        $timedue = rule::end_of_day_for($timedue, $userid);
        if ($timedue < compat::now()) {
            throw new \moodle_exception('error:pastdeadline', 'local_ltqcompliance');
        }
        $status = $asg->status;
        if ($status === self::OVERDUE && $timedue > compat::now()) {
            $status = self::has_progress((int) $asg->userid, (int) $asg->courseid) ? self::INPROGRESS : self::ASSIGNED;
        }
        return self::transition($asg, $status, 'manual', ['timedue' => $timedue], $userid, $reason);
    }

    /**
     * State as shown: an open assignment with a passed deadline is overdue even before the next scheduled run.
     *
     * @param \stdClass $asg Assignment.
     * @param int $now Current time.
     * @return string
     */
    public static function effective_status(\stdClass $asg, int $now): string {
        if (
            in_array($asg->status, [self::ASSIGNED, self::INPROGRESS], true) && (int) $asg->timedue > 0
                && (int) $asg->timedue < $now
        ) {
            return self::OVERDUE;
        }
        return (string) $asg->status;
    }

    /**
     * Shown name of a state; an open renewal is "due again".
     *
     * @param string $status State.
     * @param int $cycle Cycle.
     * @return string
     */
    public static function status_label(string $status, int $cycle = 1): string {
        if ($status === self::ASSIGNED && $cycle > 1) {
            return get_string('status:dueagain', 'local_ltqcompliance');
        }
        return get_string('status:' . $status, 'local_ltqcompliance');
    }

    /**
     * Icon of a state, shown together with the text.
     *
     * @param string $status State.
     * @return string Name of the icon in the core.
     */
    public static function status_icon(string $status): string {
        return match ($status) {
            self::COMPLETED => 'i/checked',
            self::OVERDUE => 'i/warning',
            self::INPROGRESS => 'i/duration',
            self::EXPIRED, self::WITHDRAWN => 'i/invalid',
            default => 'i/calendar',
        };
    }
}
