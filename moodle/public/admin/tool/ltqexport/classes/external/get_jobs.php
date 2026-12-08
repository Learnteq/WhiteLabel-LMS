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

namespace tool_ltqexport\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use tool_ltqexport\local\access;
use tool_ltqexport\local\compat;
use tool_ltqexport\local\job;

/**
 * Web service tool_ltqexport_get_jobs (US-E20-002; 07, sections 6.2 and 6.3): status, progress and package of the
 * export jobs of the current person, with paging (page, perpage, total, items). The status page polls it.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_jobs extends external_api {
    /** @var int Default number of jobs per page. */
    private const PERPAGE = 50;

    /** @var int Largest number of jobs per page. */
    private const MAXPERPAGE = 500;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'One job, 0 for all jobs of the current person', VALUE_DEFAULT, 0),
            'includeitems' => new external_value(PARAM_BOOL, 'Include the status of every course', VALUE_DEFAULT, false),
            'page' => new external_value(PARAM_INT, 'Page, from 0', VALUE_DEFAULT, 0),
            'perpage' => new external_value(PARAM_INT, 'Jobs per page, at most 500', VALUE_DEFAULT, self::PERPAGE),
        ]);
    }

    /**
     * Jobs of the current person.
     *
     * @param int $id Job id or 0.
     * @param bool $includeitems Include the items.
     * @param int $page Page.
     * @param int $perpage Jobs per page.
     * @return array
     */
    public static function execute(int $id = 0, bool $includeitems = false, int $page = 0, int $perpage = self::PERPAGE): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'id' => $id,
            'includeitems' => $includeitems,
            'page' => $page,
            'perpage' => $perpage,
        ]);
        // The system context first, then the feature key, then the job: a job of another person and a missing job
        // give the same error, so that ids and categories of other jobs cannot be guessed.
        $context = \context_system::instance();
        self::validate_context($context);
        if (!compat::feature_enabled()) {
            throw new \moodle_exception('featuredisabled', 'tool_ltqexport');
        }
        $userid = (int) $USER->id;
        if ($params['id']) {
            $job = job::get($params['id']);
            if (!$job || !access::can_access_job($job, $userid)) {
                throw new \moodle_exception('error_nojob', 'tool_ltqexport');
            }
            $total = 1;
            $jobs = [$job];
        } else {
            if (!access::can_export($context) && !access::categories()) {
                require_capability(access::CAP_EXPORT, $context);
            }
            $perpage = min(max(1, $params['perpage']), self::MAXPERPAGE);
            [$total, $jobs] = job::list_for_user($userid, max(0, $params['page']), $perpage);
        }
        $items = [];
        foreach ($jobs as $job) {
            $items[] = self::export_job($job, $params['includeitems']);
        }
        return ['total' => (int) $total, 'items' => $items];
    }

    /**
     * Data of one job.
     *
     * @param \stdClass $job Job.
     * @param bool $includeitems Include the items.
     * @return array
     */
    private static function export_job(\stdClass $job, bool $includeitems): array {
        $counts = job::item_counts((int) $job->id);
        $params = job::params($job);
        $fileurl = '';
        if (job::is_available($job) && ($file = job::package($job))) {
            $method = compat::is_webservice_request() ? 'make_webservice_pluginfile_url' : 'make_pluginfile_url';
            $fileurl = \moodle_url::$method(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename(),
                true
            )->out(false);
        }
        $data = [
            'id' => (int) $job->id,
            'uuid' => (string) $job->uuid,
            'kind' => (string) $job->kind,
            'status' => (string) $job->status,
            'progress' => (int) $job->progress,
            'itemcount' => (int) $job->itemcount,
            'queued' => $counts[job::STATUS_QUEUED] + $counts[job::STATUS_RUNNING],
            'done' => $counts[job::STATUS_DONE],
            'skipped' => $counts[job::STATUS_SKIPPED],
            'failed' => $counts[job::STATUS_FAILED],
            'filecount' => (int) $job->filecount,
            'userdata' => !empty($params['userdata']),
            'sha256' => (string) ($job->sha256 ?? ''),
            'packagesha256' => (string) ($params['package']['sha256'] ?? ''),
            'packagesize' => (int) ($params['package']['size'] ?? 0),
            'fileurl' => $fileurl,
            'timecreated' => (int) $job->timecreated,
            'timestarted' => (int) $job->timestarted,
            'timefinished' => (int) $job->timefinished,
            'timeexpires' => (int) $job->timeexpires,
            'timedownloaded' => (int) $job->timedownloaded,
            'courses' => [],
        ];
        if ($includeitems) {
            foreach (job::items((int) $job->id) as $item) {
                $data['courses'][] = [
                    'courseid' => (int) $item->itemid,
                    'status' => (string) $item->status,
                    'message' => job::message_text($item->message ?? null),
                    'messagecodes' => job::message_codes($item->message ?? null),
                    'userdata' => $item->status === job::STATUS_DONE && job::item_has_userdata($job, $item),
                    'filename' => (string) ($item->filename ?? ''),
                    'sha256' => (string) ($item->sha256 ?? ''),
                    'filesize' => (int) $item->filesize,
                ];
            }
        }
        return $data;
    }

    /**
     * Return values.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Number of jobs'),
            'items' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Job id'),
                'uuid' => new external_value(PARAM_ALPHANUMEXT, 'Portable identifier of the job'),
                'kind' => new external_value(PARAM_ALPHA, 'Kind of the export'),
                'status' => new external_value(PARAM_ALPHA, 'queued, running, done, failed or expired'),
                'progress' => new external_value(PARAM_INT, 'Finished share of the courses in percent'),
                'itemcount' => new external_value(PARAM_INT, 'Number of courses'),
                'queued' => new external_value(PARAM_INT, 'Courses that wait or run'),
                'done' => new external_value(PARAM_INT, 'Exported courses'),
                'skipped' => new external_value(PARAM_INT, 'Skipped courses'),
                'failed' => new external_value(PARAM_INT, 'Courses with an error'),
                'filecount' => new external_value(PARAM_INT, 'Files in the package'),
                'userdata' => new external_value(PARAM_BOOL, 'Whether the package has user data'),
                'sha256' => new external_value(PARAM_ALPHANUM, 'SHA-256 checksum of the manifest'),
                'packagesha256' => new external_value(PARAM_ALPHANUM, 'SHA-256 checksum of the package'),
                'packagesize' => new external_value(PARAM_INT, 'Size of the package in bytes'),
                'fileurl' => new external_value(
                    PARAM_URL,
                    'Address of the package while it is available, else empty. Called as a web service, the address uses '
                        . 'webservice/pluginfile.php and needs the token as parameter (the service must allow file downloads); '
                        . 'from the browser session it uses pluginfile.php'
                ),
                'timecreated' => new external_value(PARAM_INT, 'Time of the start'),
                'timestarted' => new external_value(PARAM_INT, 'Start of the first course, 0 while queued'),
                'timefinished' => new external_value(PARAM_INT, 'End of the job, 0 while it runs'),
                'timeexpires' => new external_value(PARAM_INT, 'End of the availability of the package'),
                'timedownloaded' => new external_value(PARAM_INT, 'First complete download, 0 if none'),
                'courses' => new external_multiple_structure(new external_single_structure([
                    'courseid' => new external_value(PARAM_INT, 'Course id'),
                    'status' => new external_value(PARAM_ALPHA, 'queued, running, done, skipped or failed'),
                    'message' => new external_value(PARAM_TEXT, 'Reason or notes in the language of the current person'),
                    'messagecodes' => new external_multiple_structure(
                        new external_value(PARAM_ALPHANUMEXT, 'Key of a reason or note'),
                        'Stable keys of the reason or notes, for example skip_nobackupright'
                    ),
                    'userdata' => new external_value(PARAM_BOOL, 'Whether the backup of the course holds user data'),
                    'filename' => new external_value(PARAM_PATH, 'Path of the backup in the package'),
                    'sha256' => new external_value(PARAM_ALPHANUM, 'SHA-256 checksum of the backup'),
                    'filesize' => new external_value(PARAM_INT, 'Size of the backup in bytes'),
                ]), 'Courses, only with includeitems'),
            ]), 'Jobs of the current person, newest first'),
        ]);
    }
}
