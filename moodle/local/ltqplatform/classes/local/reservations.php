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

use local_ltqplatform\event\exam_capacity_answered;
use local_ltqplatform\event\exam_capacity_requested;

/**
 * Exam dates of quizzes registered with the capacity planner (US-E23-014).
 *
 * One record per course module. Every request gets a new reference (uuid); a repeated request after an unconfirmed
 * answer keeps it, so that the planner can recognise the repetition. The record keeps the course module and the
 * registering person inside the instance only.
 *
 * Rules that protect a running exam and the quota of the package (QA-L0.1.0-001 to -003 and -008):
 * - Unchanged values are never sent again; unconfirmed registrations are repeated by the task sync_reservations only.
 * - From 30 minutes before the start until 30 minutes after the end the registration is locked: it is neither
 *   changed nor withdrawn, so that the reserved capacity is not released during the exam.
 * - A reservation that may exist at the planner is cancelled with the reservation id or, without an answer, with the
 *   reference; an exam that is over is not cancelled.
 * - At most one request per course module within THROTTLE seconds; a later change is stored and sent shortly after.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reservations {
    /** @var string Sent, no answer yet. */
    public const STATUS_REQUESTED = 'requested';

    /** @var string Capacity reserved. */
    public const STATUS_CONFIRMED = 'confirmed';

    /** @var string The planner cannot reserve the date. */
    public const STATUS_REJECTED = 'rejected';

    /** @var string The planner gave no valid answer; the request is repeated. */
    public const STATUS_UNCONFIRMED = 'unconfirmed';

    /** @var string Withdrawn by the teacher. */
    public const STATUS_CANCELLED = 'cancelled';

    /** @var string[] All states. */
    public const STATUSES = [self::STATUS_REQUESTED, self::STATUS_CONFIRMED, self::STATUS_REJECTED,
        self::STATUS_UNCONFIRMED, self::STATUS_CANCELLED];

    /** @var int Longest exam in minutes. */
    public const MAX_DURATION = 1440;

    /** @var int Largest number of participants. */
    public const MAX_PARTICIPANTS = 100000;

    /** @var string Table name. */
    public const TABLE = 'local_ltqplatform_examres';

    /** @var int Time before the start from which the platform reserves capacity and the registration is locked. */
    public const LOCK_BEFORE = 30 * MINSECS;

    /** @var int Time after the end until which the platform keeps capacity and the registration is locked. */
    public const LOCK_AFTER = 30 * MINSECS;

    /** @var int Shortest time between two requests of one course module, in seconds. */
    public const THROTTLE = 30;

    /** @var string Reason of an unconfirmed registration that was stored but not yet sent (throttle). */
    public const REASON_DEFERRED = 'deferred';

    /** @var string Phase: the locked window has not begun. */
    public const PHASE_FUTURE = 'future';

    /** @var string Phase: from 30 minutes before the start until 30 minutes after the end. */
    public const PHASE_RUNNING = 'running';

    /** @var string Phase: later than 30 minutes after the end. */
    public const PHASE_OVER = 'over';

    /**
     * Registration of a course module.
     *
     * @param int $cmid Course module id.
     * @return \stdClass|null
     */
    public static function get_for_cm(int $cmid): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['cmid' => $cmid]) ?: null;
    }

    /**
     * Whether a registration is active, that is not withdrawn.
     *
     * @param \stdClass|null $record Record.
     * @return bool
     */
    public static function is_active(?\stdClass $record): bool {
        return $record !== null && $record->status !== self::STATUS_CANCELLED;
    }

    /**
     * Phase of the exam date of a registration.
     *
     * @param \stdClass $record Record.
     * @param int|null $now Current time.
     * @return string One of the PHASE_ constants.
     */
    public static function phase(\stdClass $record, ?int $now = null): string {
        $now = $now ?? compat::now();
        $start = (int) $record->timestart;
        $end = $start + (int) $record->duration * MINSECS;
        if ($now < $start - self::LOCK_BEFORE) {
            return self::PHASE_FUTURE;
        }
        return $now <= $end + self::LOCK_AFTER ? self::PHASE_RUNNING : self::PHASE_OVER;
    }

    /**
     * Whether an active registration is locked because the exam runs or is about to start.
     *
     * @param \stdClass|null $record Record.
     * @param int|null $now Current time.
     * @return bool
     */
    public static function is_locked(?\stdClass $record, ?int $now = null): bool {
        return self::is_active($record) && self::phase($record, $now) === self::PHASE_RUNNING;
    }

    /**
     * Whether an active registration has the given values.
     *
     * @param \stdClass|null $record Record.
     * @param int $timestart Start.
     * @param int $duration Duration in minutes.
     * @param int $participants Expected participants.
     * @return bool
     */
    public static function is_unchanged(?\stdClass $record, int $timestart, int $duration, int $participants): bool {
        return self::is_active($record) && (int) $record->timestart === $timestart
            && (int) $record->duration === $duration && (int) $record->participants === $participants;
    }

    /**
     * Check the values of a registration.
     *
     * @param int $timestart Start.
     * @param int $duration Duration in minutes.
     * @param int $participants Expected participants.
     * @param int|null $now Current time.
     * @return array Field (timestart, duration, participants) to string identifier of the problem.
     */
    public static function validate(int $timestart, int $duration, int $participants, ?int $now = null): array {
        $now = $now ?? compat::now();
        $errors = [];
        if ($timestart <= $now) {
            $errors['timestart'] = 'error_exam_start_past';
        }
        if ($duration < 1 || $duration > self::MAX_DURATION) {
            $errors['duration'] = 'error_exam_duration';
        }
        if ($participants > self::MAX_PARTICIPANTS) {
            $errors['participants'] = 'error_exam_participants_max';
        } else if ($participants < platform::threshold()) {
            $errors['participants'] = 'error_exam_participants_threshold';
        }
        return $errors;
    }

    /**
     * Register, change or keep the exam date of a course module and ask the planner.
     *
     * Unchanged values are not sent again, a locked registration is not changed. Changed values cancel the old
     * reservation and are sent with a new reference; within THROTTLE seconds after the last request they are stored
     * and sent by an ad-hoc task.
     *
     * @param object $cm Course module (cm_info or record) with the fields id and name.
     * @param int $timestart Start.
     * @param int $duration Duration in minutes.
     * @param int $participants Expected participants.
     * @param int $userid Registering person.
     * @return \stdClass The record after the answer of the planner.
     */
    public static function register(object $cm, int $timestart, int $duration, int $participants, int $userid): \stdClass {
        global $DB;
        $now = compat::now();
        $existing = self::get_for_cm((int) $cm->id);
        if (self::is_locked($existing, $now) || self::is_unchanged($existing, $timestart, $duration, $participants)) {
            return $existing;
        }
        if ($existing !== null) {
            self::queue_remote_cancellation($existing, $now);
        }
        $deferred = $existing !== null && (int) $existing->timemodified > $now - self::THROTTLE;
        $record = $existing ?? new \stdClass();
        $record->uuid = compat::uuid();
        $record->cmid = (int) $cm->id;
        $record->timestart = $timestart;
        $record->duration = $duration;
        $record->participants = $participants;
        $record->status = $deferred ? self::STATUS_UNCONFIRMED : self::STATUS_REQUESTED;
        $record->remoteid = null;
        $record->maxallowed = null;
        $record->earliest = null;
        $record->message = $deferred ? self::REASON_DEFERRED : null;
        $record->userid = $userid;
        $record->timemodified = $now;
        if ($existing === null) {
            $record->timecreated = $now;
            $record->id = $DB->insert_record(self::TABLE, $record);
        } else {
            $DB->update_record(self::TABLE, $record);
        }
        if ($deferred) {
            $task = new \local_ltqplatform\task\send_reservation();
            $task->set_custom_data(['cmid' => (int) $record->cmid]);
            $task->set_next_run_time($now + self::THROTTLE);
            \core\task\manager::queue_adhoc_task($task, true);
            return $record;
        }
        return self::request($record, $cm, '');
    }

    /**
     * Send a registration to the planner and store the answer.
     *
     * @param \stdClass $record Record.
     * @param object $cm Course module (cm_info or record) with the fields id and name.
     * @param string|null $previous Outcome of the last request; the administration is notified only about a new
     *     outcome. The stored status without one, empty for a new request.
     * @return \stdClass Updated record.
     */
    public static function request(\stdClass $record, object $cm, ?string $previous = null): \stdClass {
        global $DB;
        $context = \context_module::instance((int) $record->cmid);
        $previous = $previous ?? (string) $record->status;
        exam_capacity_requested::create_from_record($record, $context)->trigger();
        $answer = capacity_client::reserve($record);
        $record->status = $answer['status'];
        $record->remoteid = $answer['remoteid'];
        $record->maxallowed = $answer['maxallowed'];
        $record->earliest = $answer['earliest'];
        $record->message = $answer['reason'] === '' ? null : $answer['reason'];
        $record->timemodified = compat::now();
        $DB->update_record(self::TABLE, $record);
        exam_capacity_answered::create_from_record($record, $context)->trigger();
        // A repeated request with the same outcome does not notify again.
        if ($record->status !== self::STATUS_CONFIRMED && $record->status !== $previous) {
            notifier::exam_problem($record, $cm);
        }
        return $record;
    }

    /**
     * Withdraw the registration of a course module; the record stays with the status cancelled. A locked
     * registration is not withdrawn.
     *
     * @param int $cmid Course module id.
     * @return \stdClass|null The record or null if there was none.
     */
    public static function cancel(int $cmid): ?\stdClass {
        global $DB;
        $record = self::get_for_cm($cmid);
        if (!self::is_active($record) || self::is_locked($record)) {
            return $record;
        }
        self::queue_remote_cancellation($record, compat::now());
        $record->status = self::STATUS_CANCELLED;
        $record->remoteid = null;
        $record->timemodified = compat::now();
        $DB->update_record(self::TABLE, $record);
        return $record;
    }

    /**
     * Delete the registrations of course modules, for example when the quiz or the course is deleted.
     *
     * @param int[] $cmids Course module ids.
     * @param bool $cancelremote Whether confirmed reservations are cancelled at the planner; not needed for exams
     *     that are over.
     * @return int Number of deleted records.
     */
    public static function delete_for_cms(array $cmids, bool $cancelremote = true): int {
        global $DB;
        $cmids = array_values(array_unique(array_map('intval', $cmids)));
        if ($cmids === []) {
            return 0;
        }
        $deleted = 0;
        $now = compat::now();
        foreach (array_chunk($cmids, 500) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk);
            $records = $DB->get_records_select(self::TABLE, "cmid {$insql}", $params);
            foreach ($records as $record) {
                if ($cancelremote) {
                    self::queue_remote_cancellation($record, $now);
                }
            }
            $DB->delete_records_select(self::TABLE, "cmid {$insql}", $params);
            $deleted += count($records);
        }
        return $deleted;
    }

    /**
     * Delete the registrations of all course modules of a course.
     *
     * @param int $courseid Course id.
     * @return int Number of deleted records.
     */
    public static function delete_for_course(int $courseid): int {
        global $DB;
        $cmids = $DB->get_fieldset_sql(
            'SELECT r.cmid FROM {' . self::TABLE . '} r JOIN {course_modules} cm ON cm.id = r.cmid WHERE cm.course = ?',
            [$courseid]
        );
        return self::delete_for_cms($cmids);
    }

    /**
     * What identifies a reservation that may exist at the planner.
     *
     * @param \stdClass $record Record.
     * @param int $now Current time.
     * @return array|null With key remoteid (confirmed) or reference (sent without a clear answer); null if nothing
     *     is reserved, the registration was never sent or the exam is over.
     */
    public static function remote_handle(\stdClass $record, int $now): ?array {
        if (!self::is_active($record) || self::phase($record, $now) === self::PHASE_OVER) {
            return null;
        }
        if ($record->status === self::STATUS_CONFIRMED && !empty($record->remoteid)) {
            return ['remoteid' => (string) $record->remoteid];
        }
        $sent = $record->status === self::STATUS_REQUESTED
            || ($record->status === self::STATUS_UNCONFIRMED && $record->message !== self::REASON_DEFERRED);
        // Without a clear answer the planner may have reserved under the reference all the same.
        return $sent && !empty($record->uuid) ? ['reference' => (string) $record->uuid] : null;
    }

    /**
     * Queue the cancellation at the planner if a reservation may exist there.
     *
     * @param \stdClass $record Record.
     * @param int $now Current time.
     * @return void
     */
    private static function queue_remote_cancellation(\stdClass $record, int $now): void {
        $handle = self::remote_handle($record, $now);
        if ($handle === null) {
            return;
        }
        $task = new \local_ltqplatform\task\cancel_reservation();
        $task->set_custom_data($handle);
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Cancel at once every reservation that may exist at the planner, for the uninstallation. Stops at the first
     * failure, so that an unreachable planner does not hold the uninstallation for long.
     *
     * @param int $max Largest number of requests.
     * @return array With keys cancelled, failed and remaining (numbers).
     */
    public static function cancel_all_remote(int $max = 20): array {
        global $DB;
        $now = compat::now();
        $result = ['cancelled' => 0, 'failed' => 0, 'remaining' => 0];
        $handles = [];
        foreach ($DB->get_records(self::TABLE, null, 'timestart ASC') as $record) {
            $handle = self::remote_handle($record, $now);
            if ($handle !== null) {
                $handles[] = $handle;
            }
        }
        foreach ($handles as $i => $handle) {
            if ($i >= $max || $result['failed'] > 0) {
                $result['remaining']++;
                continue;
            }
            try {
                $ok = isset($handle['remoteid']) ? capacity_client::cancel($handle['remoteid'])
                    : capacity_client::cancel_reference($handle['reference']);
            } catch (\Throwable $e) {
                $ok = false;
            }
            $result[$ok ? 'cancelled' : 'failed']++;
        }
        return $result;
    }

    /**
     * Readable state of a registration, with the largest reservable number and the earliest reservable start of a
     * refusal (US-E23-014 AK2).
     *
     * @param \stdClass $record Record.
     * @param float|int|string $timezone Time zone of dates, the one of the current person by default.
     * @return string Plain text.
     */
    public static function status_text(\stdClass $record, $timezone = 99): string {
        $reason = (string) ($record->message ?? '');
        switch ($record->status) {
            case self::STATUS_CONFIRMED:
                return get_string('status_confirmed', 'local_ltqplatform');
            case self::STATUS_REQUESTED:
                return get_string('status_requested', 'local_ltqplatform');
            case self::STATUS_CANCELLED:
                return get_string('status_cancelled', 'local_ltqplatform');
            case self::STATUS_REJECTED:
                $reason = in_array($reason, capacity_client::REASONS, true) ? $reason : 'capacity';
                $parts = [get_string('status_rejected_' . $reason, 'local_ltqplatform')];
                if ($record->maxallowed !== null) {
                    $parts[] = get_string('status_maxallowed', 'local_ltqplatform', (int) $record->maxallowed);
                }
                if (!empty($record->earliest)) {
                    $parts[] = get_string(
                        'status_earliest',
                        'local_ltqplatform',
                        userdate((int) $record->earliest, get_string('strftimedatetime', 'langconfig'), $timezone)
                    );
                }
                $parts[] = get_string('status_quizsaved', 'local_ltqplatform');
                return implode(' ', $parts);
            default:
                $reason = in_array($reason, ['token', 'invalid', self::REASON_DEFERRED], true) ? $reason : 'unreachable';
                return get_string('status_unconfirmed_' . $reason, 'local_ltqplatform');
        }
    }

    /**
     * Short name of a state.
     *
     * @param string $status State.
     * @return string
     */
    public static function status_name(string $status): string {
        return get_string(
            'statusname_' . (in_array($status, self::STATUSES, true) ? $status : self::STATUS_UNCONFIRMED),
            'local_ltqplatform'
        );
    }
}
