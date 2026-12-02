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
 * Packing of a finished job: one ZIP file with the course backups under courses/ and the manifest manifest.json
 * (ltq-export-manifest 1.0.0) with the SHA-256 checksum of every course backup.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class packager {
    /**
     * Pack a job whose items have all finished. Runs once per job under a lock; a finished job stays unchanged.
     *
     * @param int $jobid Job id.
     * @return \stdClass|null The job after packing, null if it does not exist or is packed by another process.
     */
    public static function finalise(int $jobid): ?\stdClass {
        $lock = compat::get_lock('job' . $jobid);
        if (!$lock) {
            return null;
        }
        try {
            $job = job::get($jobid);
            if (!$job || job::is_finished($job)) {
                return $job;
            }
            $counts = job::item_counts($jobid);
            if ($counts[job::STATUS_QUEUED] + $counts[job::STATUS_RUNNING] > 0) {
                return $job;
            }
            return self::pack($job);
        } finally {
            $lock->release();
        }
    }

    /**
     * Build the package, store it and end the job. If the job was deleted while the package was built, the package is
     * deleted again.
     *
     * @param \stdClass $job Job.
     * @return \stdClass|null The job, null if it was deleted meanwhile.
     */
    private static function pack(\stdClass $job): ?\stdClass {
        global $DB;
        $now = compat::now();
        $fs = get_file_storage();
        $system = \context_system::instance();
        $items = job::items((int) $job->id);
        $sources = [];
        $files = $fs->get_area_files($system->id, job::COMPONENT, job::AREA_COURSE, (int) $job->id, 'filename', false);
        foreach ($files as $file) {
            $sources['courses/' . $file->get_filename()] = $file;
        }
        foreach ($items as $item) {
            if ($item->status === job::STATUS_DONE && !isset($sources[$item->filename])) {
                $item->status = job::STATUS_FAILED;
                $item->message = job::encode_message([['fail_nofile']]);
                $DB->update_record(job::ITEMS, (object) ['id' => $item->id, 'status' => $item->status,
                    'message' => $item->message]);
            }
        }
        $done = array_filter($items, fn($item) => $item->status === job::STATUS_DONE);
        $record = (object) ['id' => $job->id, 'timefinished' => $now, 'progress' => 100];
        if (!$done) {
            $record->status = job::STATUS_FAILED;
            $record->filecount = 0;
            job::delete_files((int) $job->id);
        } else {
            $expires = $now + job::file_lifetime();
            $manifest = manifest::for_job($job, $items, $expires);
            $json = manifest::to_json($manifest);
            $files = [manifest::FILENAME => [$json]] + $sources;
            $filename = 'ltq-export-' . gmdate('Ymd-His', $now) . '-' . substr((string) $job->uuid, 0, 8) . '.zip';
            \core_php_time_limit::raise();
            $package = get_file_packer('application/zip')->archive_to_storage(
                $files,
                $system->id,
                job::COMPONENT,
                job::AREA_EXPORT,
                (int) $job->id,
                '/',
                $filename,
                (int) $job->userid
            );
            $fs->delete_area_files($system->id, job::COMPONENT, job::AREA_COURSE, (int) $job->id);
            if (!job::get((int) $job->id)) {
                job::delete_files((int) $job->id);
                return null;
            }
            if (!$package instanceof \stored_file) {
                $record->status = job::STATUS_FAILED;
                $record->filecount = 0;
            } else {
                $params = job::params($job);
                $params['package'] = [
                    'filename' => $filename,
                    'size' => (int) $package->get_filesize(),
                    'sha256' => exporter::sha256($package),
                ];
                $record->params = json_encode($params);
                $record->status = job::STATUS_DONE;
                $record->filecount = count($done);
                $record->sha256 = hash('sha256', $json);
                $record->timeexpires = $expires;
            }
        }
        if (!job::get((int) $job->id)) {
            job::delete_files((int) $job->id);
            return null;
        }
        $DB->update_record(job::TABLE, $record);
        $job = job::get((int) $job->id);
        \tool_ltqexport\event\export_completed::create_from_job($job)->trigger();
        job::notify($job);
        return $job;
    }
}
