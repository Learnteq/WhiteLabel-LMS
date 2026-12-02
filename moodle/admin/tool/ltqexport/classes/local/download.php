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
 * Download of a package: only for the person who started the job and still has the rights (the own rights in the
 * categories of the job and moodle/backup:downloadfile of the core in every exported course), only while the package
 * is available; the package expires after the first complete download when the setting expireafterdownload is on
 * (US-E20-001 AK3, applied to every package of the plugin).
 *
 * With expireafterdownload, a request first claims the download atomically (under a lock): parallel requests get no
 * file. The whole file is always sent (a Range header is ignored), so a partial request cannot avoid the expiry. A
 * download that the browser aborts gives the claim back. The package is not deleted in the request itself, because
 * the web server may still read it (X-Sendfile, X-Accel-Redirect); it is no longer offered, and the scheduled task
 * deletes it after job::DOWNLOAD_GRACE.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class download {
    /**
     * The package of a job that a person may download now.
     *
     * @param int $jobid Job id.
     * @param int $userid Person.
     * @return array The job and the package, or nulls if the download is not allowed.
     */
    public static function find(int $jobid, int $userid): array {
        if (!compat::feature_enabled()) {
            return [null, null];
        }
        $job = job::get($jobid);
        if (
            !$job || !access::can_access_job($job, $userid) || !job::is_available($job)
                || !access::can_download_courses($job, $userid)
        ) {
            return [null, null];
        }
        $file = job::package($job);
        return $file ? [$job, $file] : [null, null];
    }

    /**
     * Send the package and record a complete download. With expireafterdownload, the download is claimed first and
     * a request that loses the claim gets no file.
     *
     * @param \stdClass $job Job.
     * @param \stored_file $file Package.
     * @param array $options Options of the file delivery of the core.
     * @return void
     */
    public static function send(\stdClass $job, \stored_file $file, array $options = []): void {
        $complete = self::begin($job);
        if ($complete === null) {
            send_file_not_found();
        }
        $claimed = job::expires_after_download();
        \tool_ltqexport\event\export_downloaded::create_from_job($job)->trigger();
        \core\session\manager::write_close();
        send_stored_file($file, 0, 0, true, ['dontdie' => true] + $options);
        if (connection_aborted()) {
            if ($claimed) {
                self::release($job);
            }
            return;
        }
        if ($complete) {
            self::record_complete($job);
        }
    }

    /**
     * Prepare the delivery of a package. With expireafterdownload, the download is claimed and a Range header is
     * removed: a request for a part of the file would avoid the expiry, so the whole file is sent instead.
     *
     * @param \stdClass $job Job.
     * @return bool|null Whether the download counts as complete when it ends, null if the request may not send it.
     */
    public static function begin(\stdClass $job): ?bool {
        if (job::expires_after_download()) {
            if (!self::claim($job)) {
                return null;
            }
            unset($_SERVER['HTTP_RANGE']);
            return true;
        }
        return empty($_SERVER['HTTP_RANGE']);
    }

    /**
     * Claim the download of a package that expires after the download: only one request wins, also when several
     * requests run at the same time.
     *
     * @param \stdClass $job Job.
     * @return bool Whether this request may send the package.
     */
    public static function claim(\stdClass $job): bool {
        global $DB;
        $lock = compat::get_lock('download' . (int) $job->id, 5);
        if (!$lock) {
            return false;
        }
        try {
            $current = job::get((int) $job->id);
            if (!$current || !job::is_available($current) || (int) $current->timedownloaded !== 0) {
                return false;
            }
            $DB->set_field(job::TABLE, 'timedownloaded', compat::now(), ['id' => $current->id]);
            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * Give back the claim of an aborted download, so that the person can try again.
     *
     * @param \stdClass $job Job.
     * @return void
     */
    public static function release(\stdClass $job): void {
        global $DB;
        $DB->set_field_select(job::TABLE, 'timedownloaded', 0, 'id = ? AND status = ?', [$job->id, job::STATUS_DONE]);
    }

    /**
     * Record the first complete download. If the setting expireafterdownload is on, the package is no longer offered
     * and its deletion is due after job::DOWNLOAD_GRACE (the scheduled task deletes it).
     *
     * @param \stdClass $job Job.
     * @return void
     */
    public static function record_complete(\stdClass $job): void {
        global $DB;
        $now = compat::now();
        $DB->set_field_select(job::TABLE, 'timedownloaded', $now, 'id = ? AND timedownloaded = 0', [$job->id]);
        if (job::expires_after_download()) {
            $DB->set_field_select(
                job::TABLE,
                'timeexpires',
                $now + job::DOWNLOAD_GRACE,
                'id = ? AND status = ? AND timeexpires > ?',
                [$job->id, job::STATUS_DONE, $now + job::DOWNLOAD_GRACE]
            );
        }
    }
}
