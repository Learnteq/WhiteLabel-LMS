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

namespace tool_ltqexport\task;

use tool_ltqexport\local\compat;
use tool_ltqexport\local\job;

/**
 * Scheduled task for the retention of exports (05, section 9.5; 07, section 5): packages are deleted when they expire
 * (at most 7 days), job records after the retention time (1 year by default). A job whose items have all finished but
 * that was not packed is packed again; a job that has not finished after 7 days ends as failed.
 *
 * The task runs also when the feature is switched off, because deleting expired data is a duty of the operator.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup_exports extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_cleanup', 'tool_ltqexport');
    }

    /**
     * Run the retention.
     *
     * @return void
     */
    public function execute() {
        $result = self::run();
        mtrace(sprintf(
            'Expired packages: %d, deleted jobs: %d, repaired jobs: %d, stalled jobs: %d, orphaned files: %d.',
            $result['expired'],
            $result['deleted'],
            $result['repaired'],
            $result['stalled'],
            $result['orphans']
        ));
    }

    /**
     * Run the retention and return the numbers.
     *
     * @return int[] Numbers of expired packages, deleted, repaired and stalled jobs and deleted orphaned files.
     */
    public static function run(): array {
        global $DB;
        $now = compat::now();
        $result = ['expired' => 0, 'deleted' => 0, 'repaired' => 0, 'stalled' => 0, 'orphans' => 0];

        $select = 'status = ? AND timeexpires <= ?';
        $params = [job::STATUS_DONE, $now];
        if (job::expires_after_download()) {
            $select = 'status = ? AND (timeexpires <= ? OR (timedownloaded > 0 AND timedownloaded <= ?))';
            $params[] = $now - job::DOWNLOAD_GRACE;
        }
        foreach ($DB->get_records_select(job::TABLE, $select, $params) as $job) {
            job::expire($job);
            $result['expired']++;
        }

        $old = $DB->get_fieldset_select(job::TABLE, 'id', 'timecreated < ?', [$now - job::job_lifetime()]);
        foreach ($old as $id) {
            job::delete((int) $id);
            $result['deleted']++;
        }

        $unfinished = $DB->get_records_select(job::TABLE, 'status IN (?, ?)', [job::STATUS_QUEUED, job::STATUS_RUNNING]);
        foreach ($unfinished as $job) {
            if (job::update_progress((int) $job->id) && (int) $job->timecreated < $now - HOURSECS) {
                job::queue_finalise($job);
                $result['repaired']++;
            } else if ((int) $job->timecreated < $now - job::STALLED_AFTER) {
                job::delete_files((int) $job->id);
                $DB->set_field_select(
                    job::ITEMS,
                    'status',
                    job::STATUS_FAILED,
                    'jobid = ? AND status IN (?, ?)',
                    [$job->id, job::STATUS_QUEUED, job::STATUS_RUNNING]
                );
                $DB->update_record(job::TABLE, (object) ['id' => $job->id, 'status' => job::STATUS_FAILED,
                    'timefinished' => $now, 'progress' => 100]);
                $ended = job::get((int) $job->id);
                \tool_ltqexport\event\export_completed::create_from_job($ended)->trigger();
                job::notify($ended);
                $result['stalled']++;
            }
        }

        $result['orphans'] = self::delete_orphaned_files();
        return $result;
    }

    /**
     * Delete files of the plugin whose job no longer exists, for example a backup that was stored while its job was
     * deleted (account deleted, privacy request).
     *
     * @return int Number of deleted files.
     */
    public static function delete_orphaned_files(): int {
        global $DB;
        $sql = 'SELECT f.id
                  FROM {files} f
             LEFT JOIN {' . job::TABLE . '} j ON j.id = f.itemid
                 WHERE f.component = ? AND f.filearea IN (?, ?) AND f.filename <> ? AND j.id IS NULL';
        $ids = $DB->get_fieldset_sql($sql, [job::COMPONENT, job::AREA_EXPORT, job::AREA_COURSE, '.']);
        $fs = get_file_storage();
        $count = 0;
        foreach ($ids as $id) {
            $file = $fs->get_file_by_id((int) $id);
            if ($file) {
                $file->delete();
                $count++;
            }
        }
        if ($count) {
            $DB->delete_records_select(
                'files',
                'component = ? AND filearea IN (?, ?) AND filename = ? AND itemid NOT IN (SELECT id FROM {' . job::TABLE . '})',
                [job::COMPONENT, job::AREA_EXPORT, job::AREA_COURSE, '.']
            );
        }
        return $count;
    }
}
