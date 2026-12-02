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

namespace tool_ltqexport\local;

/**
 * Export jobs and their items: storage, status, progress, expiry and deletion (US-E20-002; 07, section 4.8).
 *
 * A job holds one item per course. Every item is exported by its own ad-hoc task (task\export_course); the task of the
 * last item packs the course backups with the manifest into one ZIP file in the file area tool_ltqexport/export of the
 * system context (if that fails, the ad-hoc task task\finalise_job packs later). The package expires after the
 * configured time (at most 7 days) or, if configured, after the first complete download; the job stays as a record for
 * one year (05, section 9.5).
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class job {
    /** @var string Table of the jobs. */
    public const TABLE = 'tool_ltqexport_job';

    /** @var string Table of the items. */
    public const ITEMS = 'tool_ltqexport_item';

    /** @var string Component of the files. */
    public const COMPONENT = 'tool_ltqexport';

    /** @var string File area of the packages (07, section 4.8). */
    public const AREA_EXPORT = 'export';

    /** @var string File area of the course backups while a job runs. */
    public const AREA_COURSE = 'course';

    /** @var string Kind of a course export. */
    public const KIND_COURSEBACKUP = 'coursebackup';

    /** @var string Job or item waits for its task. */
    public const STATUS_QUEUED = 'queued';

    /** @var string Job or item is being exported. */
    public const STATUS_RUNNING = 'running';

    /** @var string Job has a package, item has a file. */
    public const STATUS_DONE = 'done';

    /** @var string Job without any exported item, or item with an error. */
    public const STATUS_FAILED = 'failed';

    /** @var string Package of the job was deleted. */
    public const STATUS_EXPIRED = 'expired';

    /** @var string Item that was not exported, for example a deleted course. */
    public const STATUS_SKIPPED = 'skipped';

    /** @var int Default availability of a package in seconds (setting filelifetime). */
    public const DEFAULT_FILELIFETIME = 7 * DAYSECS;

    /** @var int Longest availability of a package in seconds (05, section 9.5). */
    public const MAX_FILELIFETIME = 7 * DAYSECS;

    /** @var int Default retention of a job record in seconds (setting joblifetime). */
    public const DEFAULT_JOBLIFETIME = 365 * DAYSECS;

    /** @var int Default largest number of courses of a job (setting maxcourses). */
    public const DEFAULT_MAXCOURSES = 500;

    /** @var int Default number of unfinished jobs per person (setting maxactivejobs). */
    public const DEFAULT_MAXACTIVE = 3;

    /** @var int Time after which an unfinished job is ended as failed. */
    public const STALLED_AFTER = 7 * DAYSECS;

    /** @var int Longest retention of a job record in seconds (05, section 9.5; 07, section 5). */
    public const MAX_JOBLIFETIME = 365 * DAYSECS;

    /** @var int Seconds from a complete download to the deletion of the package (the web server may still read it). */
    public const DOWNLOAD_GRACE = HOURSECS;

    /** @var int Largest length of the field message of an item. */
    private const MESSAGE_LENGTH = 1333;

    /**
     * Create a job with one item per course and queue an ad-hoc task per course. The caller has checked the rights.
     *
     * @param int[] $courseids Courses.
     * @param array $params Parameters of the job: scope, categoryid, includesub, userdata, contextid.
     * @param int $userid Person who starts the job.
     * @return \stdClass The job.
     */
    public static function create(array $courseids, array $params, int $userid): \stdClass {
        global $DB;
        $courseids = array_values(array_unique(array_map('intval', $courseids)));
        $now = compat::now();
        $transaction = $DB->start_delegated_transaction();
        $job = (object) [
            'uuid' => \core\uuid::generate(),
            'kind' => self::KIND_COURSEBACKUP,
            'params' => json_encode($params),
            'status' => self::STATUS_QUEUED,
            'progress' => 0,
            'itemcount' => count($courseids),
            'filecount' => 0,
            'sha256' => null,
            'userid' => $userid,
            'timecreated' => $now,
            'timestarted' => 0,
            'timefinished' => 0,
            'timeexpires' => 0,
            'timedownloaded' => 0,
        ];
        $job->id = $DB->insert_record(self::TABLE, $job);
        $items = [];
        foreach ($courseids as $courseid) {
            $items[] = (object) [
                'jobid' => $job->id,
                'itemtype' => 'course',
                'itemid' => $courseid,
                'status' => self::STATUS_QUEUED,
                'filesize' => 0,
                'timefinished' => 0,
            ];
        }
        $DB->insert_records(self::ITEMS, $items);
        $transaction->allow_commit();

        foreach ($DB->get_fieldset_select(self::ITEMS, 'id', 'jobid = ?', [$job->id]) as $itemid) {
            $task = new \tool_ltqexport\task\export_course();
            $task->set_custom_data(['jobid' => (int) $job->id, 'itemid' => (int) $itemid]);
            $task->set_userid($userid);
            \core\task\manager::queue_adhoc_task($task);
        }
        \tool_ltqexport\event\export_started::create_from_job($job)->trigger();
        return $job;
    }

    /**
     * Get a job.
     *
     * @param int $id Job id.
     * @return \stdClass|null
     */
    public static function get(int $id): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $id]) ?: null;
    }

    /**
     * Parameters of a job.
     *
     * @param \stdClass $job Job.
     * @return array
     */
    public static function params(\stdClass $job): array {
        $params = json_decode((string) ($job->params ?? ''), true);
        return is_array($params) ? $params : [];
    }

    /**
     * Context in which the job was started: the category or the system. A deleted category falls back to the system.
     *
     * @param \stdClass $job Job.
     * @return \context
     */
    public static function context(\stdClass $job): \context {
        $contextid = (int) (self::params($job)['contextid'] ?? 0);
        if ($contextid) {
            $context = \context::instance_by_id($contextid, IGNORE_MISSING);
            if ($context) {
                return $context;
            }
        }
        return \context_system::instance();
    }

    /**
     * Items of a job, ordered by id.
     *
     * @param int $jobid Job id.
     * @param int $from First record, for paging.
     * @param int $limit Number of records, 0 for all.
     * @return \stdClass[]
     */
    public static function items(int $jobid, int $from = 0, int $limit = 0): array {
        global $DB;
        return $DB->get_records(self::ITEMS, ['jobid' => $jobid], 'id ASC', '*', $from, $limit);
    }

    /**
     * Number of items per status.
     *
     * @param int $jobid Job id.
     * @return int[] Status to number, with all item states.
     */
    public static function item_counts(int $jobid): array {
        global $DB;
        $counts = array_fill_keys([self::STATUS_QUEUED, self::STATUS_RUNNING, self::STATUS_DONE, self::STATUS_SKIPPED,
            self::STATUS_FAILED], 0);
        $records = $DB->get_records_sql(
            'SELECT status, COUNT(1) AS total FROM {' . self::ITEMS . '} WHERE jobid = ? GROUP BY status',
            [$jobid]
        );
        foreach ($records as $record) {
            $counts[$record->status] = (int) $record->total;
        }
        return $counts;
    }

    /**
     * Jobs of a person, newest first.
     *
     * @param int $userid Person.
     * @param int $page Page, from 0.
     * @param int $perpage Jobs per page.
     * @return array Total number and jobs.
     */
    public static function list_for_user(int $userid, int $page = 0, int $perpage = 20): array {
        global $DB;
        $total = $DB->count_records(self::TABLE, ['userid' => $userid]);
        $jobs = $DB->get_records(
            self::TABLE,
            ['userid' => $userid],
            'timecreated DESC, id DESC',
            '*',
            $page * $perpage,
            $perpage
        );
        return [$total, $jobs];
    }

    /**
     * Number of unfinished jobs of a person.
     *
     * @param int $userid Person.
     * @return int
     */
    public static function count_active(int $userid): int {
        global $DB;
        return $DB->count_records_select(
            self::TABLE,
            'userid = ? AND status IN (?, ?)',
            [$userid, self::STATUS_QUEUED, self::STATUS_RUNNING]
        );
    }

    /**
     * Whether a job has ended (done, failed or expired).
     *
     * @param \stdClass $job Job.
     * @return bool
     */
    public static function is_finished(\stdClass $job): bool {
        return !in_array($job->status, [self::STATUS_QUEUED, self::STATUS_RUNNING], true);
    }

    /**
     * Mark an item as running, and the job as running when it is the first item.
     *
     * @param \stdClass $job Job.
     * @param \stdClass $item Item.
     * @return void
     */
    public static function start_item(\stdClass $job, \stdClass $item): void {
        global $DB;
        $DB->set_field(self::ITEMS, 'status', self::STATUS_RUNNING, ['id' => $item->id]);
        if ($job->status === self::STATUS_QUEUED) {
            $DB->set_field_select(
                self::TABLE,
                'status',
                self::STATUS_RUNNING,
                'id = ? AND status = ?',
                [$job->id, self::STATUS_QUEUED]
            );
            $DB->set_field_select(self::TABLE, 'timestarted', compat::now(), 'id = ? AND timestarted = 0', [$job->id]);
        }
    }

    /**
     * Store the result of an item, update the progress of the job and pack the job after the last item.
     *
     * @param \stdClass $item Item.
     * @param string $status done, skipped or failed.
     * @param array $data Further fields of the item: notes (list of language string keys with an optional parameter
     *     each, see encode_message()), userdata (whether the backup holds user data), filename, sha256, filesize,
     *     plugins.
     * @return void
     */
    public static function finish_item(\stdClass $item, string $status, array $data = []): void {
        global $DB;
        if (!$DB->record_exists(self::ITEMS, ['id' => $item->id])) {
            // The job was deleted meanwhile (account deleted, privacy request, retention).
            return;
        }
        $record = (object) ['id' => $item->id, 'status' => $status, 'timefinished' => compat::now()];
        if (array_key_exists('notes', $data) || array_key_exists('userdata', $data)) {
            $record->message = self::encode_message((array) ($data['notes'] ?? []), $data['userdata'] ?? null);
        }
        foreach (['filename', 'sha256', 'filesize', 'plugins'] as $field) {
            if (array_key_exists($field, $data)) {
                $record->{$field} = $data[$field];
            }
        }
        $DB->update_record(self::ITEMS, $record);
        if (self::update_progress((int) $item->jobid)) {
            // The task of the last item packs the job at once. If another process holds the lock or packing fails, the
            // ad-hoc task finalise_job does it later.
            $packed = null;
            try {
                $packed = packager::finalise((int) $item->jobid);
            } catch (\Throwable $e) {
                debugging('Packing of export job ' . (int) $item->jobid . ' failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
            if (!$packed || !self::is_finished($packed)) {
                $job = self::get((int) $item->jobid);
                if ($job) {
                    self::queue_finalise($job);
                }
            }
        }
    }

    /**
     * Queue the ad-hoc task that packs a job, in the name of the person who started it.
     *
     * @param \stdClass $job Job.
     * @return void
     */
    public static function queue_finalise(\stdClass $job): void {
        $task = new \tool_ltqexport\task\finalise_job();
        $task->set_custom_data(['jobid' => (int) $job->id]);
        $task->set_userid((int) $job->userid);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Text of the field message of an item: notes as language string keys with an optional parameter, and whether the
     * backup holds user data. The text is translated only when it is shown (in the language of the reader).
     *
     * @param array $notes List of notes, each a list of key and optional parameter, or an array with key and a.
     * @param bool|null $userdata Whether the backup holds user data, null if unknown.
     * @return string JSON object.
     */
    public static function encode_message(array $notes, ?bool $userdata = null): string {
        $list = [];
        foreach ($notes as $note) {
            $note = array_values((array) $note);
            $key = clean_param((string) ($note[0] ?? ''), PARAM_STRINGID);
            if ($key === '') {
                continue;
            }
            $entry = ['key' => $key];
            if (isset($note[1]) && $note[1] !== '') {
                $entry['a'] = \core_text::substr(clean_param((string) $note[1], PARAM_TEXT), 0, 500);
            }
            $list[] = $entry;
        }
        do {
            $data = ['notes' => $list];
            if ($userdata !== null) {
                $data['userdata'] = $userdata;
            }
            $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } while (\core_text::strlen($json) > self::MESSAGE_LENGTH && array_pop($list) !== null);
        return $json;
    }

    /**
     * Read the field message of an item. Text that is not a JSON object (older rows) is kept as text.
     *
     * @param string|null $message Field message.
     * @return array Notes (key and a), userdata (bool or null) and text (unstructured text).
     */
    public static function decode_message(?string $message): array {
        $result = ['notes' => [], 'userdata' => null, 'text' => ''];
        $message = trim((string) $message);
        if ($message === '') {
            return $result;
        }
        $data = str_starts_with($message, '{') ? json_decode($message, true) : null;
        if (!is_array($data) || !isset($data['notes']) || !is_array($data['notes'])) {
            $result['text'] = $message;
            return $result;
        }
        foreach ($data['notes'] as $note) {
            if (is_array($note) && isset($note['key']) && is_string($note['key'])) {
                $result['notes'][] = ['key' => $note['key'], 'a' => isset($note['a']) ? (string) $note['a'] : null];
            }
        }
        $result['userdata'] = isset($data['userdata']) ? (bool) $data['userdata'] : null;
        return $result;
    }

    /**
     * Reason or notes of an item as text, translated in the given language.
     *
     * @param string|null $message Field message.
     * @param string $lang Language, empty for the current language.
     * @return string Text without HTML.
     */
    public static function message_text(?string $message, string $lang = ''): string {
        $decoded = self::decode_message($message);
        $texts = $decoded['text'] !== '' ? [$decoded['text']] : [];
        $manager = get_string_manager();
        foreach ($decoded['notes'] as $note) {
            if (!$manager->string_exists($note['key'], 'tool_ltqexport')) {
                $texts[] = $note['key'];
                continue;
            }
            $texts[] = (new \lang_string($note['key'], 'tool_ltqexport', $note['a'], $lang ?: null))->out();
        }
        return implode(' ', $texts);
    }

    /**
     * Keys of the notes of an item, for clients that evaluate the reason.
     *
     * @param string|null $message Field message.
     * @return string[]
     */
    public static function message_codes(?string $message): array {
        return array_values(array_map(fn($note) => $note['key'], self::decode_message($message)['notes']));
    }

    /**
     * Whether the backup of an item holds user data: the value of the backup setting users after the backup, or for
     * older rows the parameter of the job.
     *
     * @param \stdClass $job Job.
     * @param \stdClass $item Item.
     * @return bool
     */
    public static function item_has_userdata(\stdClass $job, \stdClass $item): bool {
        $userdata = self::decode_message($item->message ?? null)['userdata'];
        return $userdata ?? !empty(self::params($job)['userdata']);
    }

    /**
     * Recalculate the progress of a job from its items.
     *
     * @param int $jobid Job id.
     * @return bool Whether all items have finished.
     */
    public static function update_progress(int $jobid): bool {
        global $DB;
        $job = self::get($jobid);
        if (!$job) {
            return false;
        }
        $counts = self::item_counts($jobid);
        $finished = $counts[self::STATUS_DONE] + $counts[self::STATUS_SKIPPED] + $counts[self::STATUS_FAILED];
        $total = max(1, (int) $job->itemcount);
        $progress = (int) floor(100 * $finished / $total);
        if ((int) $job->progress !== $progress) {
            $DB->set_field(self::TABLE, 'progress', $progress, ['id' => $jobid]);
        }
        return $finished >= (int) $job->itemcount && !self::is_finished($job);
    }

    /**
     * Package of a job, if it exists.
     *
     * @param \stdClass $job Job.
     * @return \stored_file|null
     */
    public static function package(\stdClass $job): ?\stored_file {
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            self::COMPONENT,
            self::AREA_EXPORT,
            (int) $job->id,
            'id',
            false
        );
        return $files ? reset($files) : null;
    }

    /**
     * Whether the package of a job can be downloaded now.
     *
     * @param \stdClass $job Job.
     * @return bool
     */
    public static function is_available(\stdClass $job): bool {
        if ((int) $job->timedownloaded > 0 && self::expires_after_download()) {
            return false;
        }
        return $job->status === self::STATUS_DONE && (int) $job->timeexpires > compat::now();
    }

    /**
     * Whether the package of a job has expired by its download and waits for its deletion.
     *
     * @param \stdClass $job Job.
     * @return bool
     */
    public static function is_expired_by_download(\stdClass $job): bool {
        return $job->status === self::STATUS_DONE && (int) $job->timedownloaded > 0 && self::expires_after_download();
    }

    /**
     * Delete the files of a job and mark it as expired.
     *
     * @param \stdClass $job Job.
     * @return void
     */
    public static function expire(\stdClass $job): void {
        global $DB;
        self::delete_files((int) $job->id);
        $DB->update_record(self::TABLE, (object) ['id' => $job->id, 'status' => self::STATUS_EXPIRED,
            'timeexpires' => min((int) $job->timeexpires ?: compat::now(), compat::now())]);
    }

    /**
     * Delete all files of a job: the package and the course backups of a running job.
     *
     * @param int $jobid Job id.
     * @return void
     */
    public static function delete_files(int $jobid): void {
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $fs->delete_area_files($contextid, self::COMPONENT, self::AREA_EXPORT, $jobid);
        $fs->delete_area_files($contextid, self::COMPONENT, self::AREA_COURSE, $jobid);
    }

    /**
     * Delete a job with its items and files. Queued tasks of the job end without work.
     *
     * @param int $jobid Job id.
     * @return void
     */
    public static function delete(int $jobid): void {
        global $DB;
        self::delete_files($jobid);
        $DB->delete_records(self::ITEMS, ['jobid' => $jobid]);
        $DB->delete_records(self::TABLE, ['id' => $jobid]);
    }

    /**
     * Delete all jobs of a person.
     *
     * @param int $userid Person.
     * @return int Number of deleted jobs.
     */
    public static function delete_for_user(int $userid): int {
        global $DB;
        $ids = $DB->get_fieldset_select(self::TABLE, 'id', 'userid = ?', [$userid]);
        foreach ($ids as $id) {
            self::delete((int) $id);
        }
        return count($ids);
    }

    /**
     * Availability of a new package in seconds, from the setting filelifetime, at most 7 days.
     *
     * @return int
     */
    public static function file_lifetime(): int {
        $value = (int) get_config('tool_ltqexport', 'filelifetime');
        if ($value <= 0) {
            $value = self::DEFAULT_FILELIFETIME;
        }
        return min($value, self::MAX_FILELIFETIME);
    }

    /**
     * Retention of job records in seconds, from the setting joblifetime.
     *
     * @return int
     */
    public static function job_lifetime(): int {
        $value = (int) get_config('tool_ltqexport', 'joblifetime');
        return $value > 0 ? min($value, self::MAX_JOBLIFETIME) : self::DEFAULT_JOBLIFETIME;
    }

    /**
     * Tell the person who started the job that it has ended.
     *
     * @param \stdClass $job Job.
     * @return void
     */
    public static function notify(\stdClass $job): void {
        $user = \core_user::get_user((int) $job->userid);
        if (!$user || !empty($user->deleted)) {
            return;
        }
        $url = new \moodle_url('/admin/tool/ltqexport/job.php', ['id' => $job->id]);
        $key = $job->status === self::STATUS_DONE ? 'message_done' : 'message_failed';
        $a = (object) ['count' => (int) $job->filecount, 'total' => (int) $job->itemcount, 'url' => $url->out(false)];
        $message = new \core\message\message();
        $message->component = 'tool_ltqexport';
        $message->name = 'exportfinished';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $lang = (string) ($user->lang ?? '');
        $subject = (new \lang_string($key . '_subject', 'tool_ltqexport', null, $lang))->out();
        $message->subject = $subject;
        $message->fullmessage = (new \lang_string($key . '_body', 'tool_ltqexport', $a, $lang))->out();
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = (new \lang_string('jobstatus', 'tool_ltqexport', null, $lang))->out();
        message_send($message);
    }

    /**
     * Whether a package expires after its first complete download (setting expireafterdownload).
     *
     * @return bool
     */
    public static function expires_after_download(): bool {
        $value = get_config('tool_ltqexport', 'expireafterdownload');
        return $value === false ? true : (bool) $value;
    }

    /**
     * Largest number of courses of a job (setting maxcourses).
     *
     * @return int
     */
    public static function max_courses(): int {
        $value = (int) get_config('tool_ltqexport', 'maxcourses');
        return $value > 0 ? $value : self::DEFAULT_MAXCOURSES;
    }

    /**
     * Number of unfinished jobs a person may have (setting maxactivejobs).
     *
     * @return int
     */
    public static function max_active(): int {
        $value = (int) get_config('tool_ltqexport', 'maxactivejobs');
        return $value > 0 ? $value : self::DEFAULT_MAXACTIVE;
    }
}
