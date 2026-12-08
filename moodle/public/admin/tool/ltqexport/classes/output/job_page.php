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

namespace tool_ltqexport\output;

use tool_ltqexport\local\job;

/**
 * Status page of an export job: status, progress with a live region, package and the status of every course.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class job_page implements \renderable, \templatable {
    /** @var int Items per page of the course table. */
    public const PERPAGE = 100;

    /**
     * Constructor.
     *
     * @param \stdClass $job Job.
     * @param int $page Page of the course table, from 0.
     * @param \moodle_url $url Address of the page, for the paging.
     */
    public function __construct(
        /** @var \stdClass Job. */
        protected \stdClass $job,
        /** @var int Page of the course table. */
        protected int $page,
        /** @var \moodle_url Address of the page. */
        protected \moodle_url $url
    ) {
    }

    /**
     * Text of the progress, for the page and the live region.
     *
     * @param \stdClass $job Job.
     * @param int[] $counts Items per status.
     * @return string
     */
    public static function progress_text(\stdClass $job, array $counts): string {
        $finished = $counts[job::STATUS_DONE] + $counts[job::STATUS_SKIPPED] + $counts[job::STATUS_FAILED];
        return get_string('progresstext', 'tool_ltqexport', (object) [
            'finished' => $finished,
            'total' => (int) $job->itemcount,
            'percent' => (int) $job->progress,
            'status' => get_string('status_' . $job->status, 'tool_ltqexport'),
        ]);
    }

    /**
     * Start page in the context of a job: the category page or the page of the site administration.
     *
     * @param \stdClass $job Job.
     * @return \moodle_url
     */
    public static function start_url(\stdClass $job): \moodle_url {
        $context = job::context($job);
        $params = $context->contextlevel == CONTEXT_COURSECAT ? ['categoryid' => $context->instanceid] : [];
        return new \moodle_url('/admin/tool/ltqexport/index.php', $params);
    }

    /**
     * Text for the additional plugins of an item.
     *
     * @param \stdClass $item Item.
     * @return string
     */
    private static function plugins_text(\stdClass $item): string {
        $plugins = json_decode((string) ($item->plugins ?? ''), true);
        if (!is_array($plugins) || !$plugins) {
            return '';
        }
        $parts = [];
        foreach ($plugins as $plugin) {
            $parts[] = (string) ($plugin['component'] ?? '') . ' (' . (int) ($plugin['count'] ?? 0) . ')';
        }
        return get_string('additionalplugins', 'tool_ltqexport', implode(', ', $parts));
    }

    /**
     * Data for the template tool_ltqexport/job.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $DB;
        $job = $this->job;
        $params = job::params($job);
        $counts = job::item_counts((int) $job->id);
        $items = job::items((int) $job->id, $this->page * self::PERPAGE, self::PERPAGE);
        $courses = [];
        if ($items) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_map(fn($item) => (int) $item->itemid, $items));
            $courses = $DB->get_records_select('course', "id $insql", $inparams, '', 'id, fullname, shortname');
        }
        $rows = [];
        foreach ($items as $item) {
            $course = $courses[$item->itemid] ?? null;
            $notes = array_filter([job::message_text($item->message ?? null), self::plugins_text($item)]);
            $rows[] = [
                'name' => $course ? format_string(
                    $course->fullname,
                    true,
                    ['context' => \context_course::instance((int) $course->id)]
                ) : get_string(
                    'coursedeleted',
                    'tool_ltqexport',
                    (int) $item->itemid
                ),
                'url' => $course ? (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false) : '',
                'shortname' => $course ? (string) $course->shortname : '',
                'status' => get_string('status_' . $item->status, 'tool_ltqexport'),
                'statuskey' => $item->status,
                'size' => $item->filesize ? display_size((int) $item->filesize) : '',
                'notes' => implode(' ', $notes),
            ];
        }
        $available = job::is_available($job);
        $package = $available ? job::package($job) : null;
        $downloadurl = '';
        if ($package) {
            $downloadurl = \moodle_url::make_pluginfile_url(
                $package->get_contextid(),
                $package->get_component(),
                $package->get_filearea(),
                $package->get_itemid(),
                $package->get_filepath(),
                $package->get_filename(),
                true
            )->out(false);
        }
        $finished = job::is_finished($job);
        $pagingbar = $output->paging_bar((int) $job->itemcount, $this->page, self::PERPAGE, $this->url);
        return [
            'jobid' => (int) $job->id,
            'uuid' => (string) $job->uuid,
            'status' => get_string('status_' . $job->status, 'tool_ltqexport'),
            'statuskey' => $job->status,
            'running' => !$finished,
            'finished' => $finished,
            'progress' => (int) $job->progress,
            'progresstext' => self::progress_text($job, $counts),
            'created' => userdate((int) $job->timecreated),
            'finishedtime' => $job->timefinished ? userdate((int) $job->timefinished) : '',
            'scope' => get_string('scope_' . ($params['scope'] ?? 'category'), 'tool_ltqexport'),
            'userdata' => !empty($params['userdata']),
            'counts' => [
                'done' => $counts[job::STATUS_DONE],
                'skipped' => $counts[job::STATUS_SKIPPED],
                'failed' => $counts[job::STATUS_FAILED],
                'waiting' => $counts[job::STATUS_QUEUED] + $counts[job::STATUS_RUNNING],
            ],
            'available' => (bool) $package,
            'downloadurl' => $downloadurl,
            'filename' => $package ? $package->get_filename() : '',
            'size' => $package ? display_size((int) $package->get_filesize()) : '',
            'packagesha256' => (string) ($params['package']['sha256'] ?? ''),
            'manifestsha256' => (string) ($job->sha256 ?? ''),
            'expires' => $job->timeexpires ? userdate((int) $job->timeexpires) : '',
            'expiresafterdownload' => job::expires_after_download(),
            'expired' => $job->status === job::STATUS_EXPIRED || ($job->status === job::STATUS_DONE && !$available),
            'expiredbydownload' => job::is_expired_by_download($job)
                || ($job->status === job::STATUS_EXPIRED && $job->timedownloaded && job::expires_after_download()),
            'failed' => $job->status === job::STATUS_FAILED,
            'downloaded' => $job->timedownloaded ? userdate((int) $job->timedownloaded) : '',
            'hasitems' => !empty($rows),
            'items' => $rows,
            'total' => (int) $job->itemcount,
            'pagingbar' => $pagingbar,
            'backurl' => self::start_url($job)->out(false),
        ];
    }
}
