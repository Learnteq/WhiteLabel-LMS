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
 * List of the export jobs of the current person on the start page.
 *
 * @package    tool_ltqexport
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class jobs_list implements \renderable, \templatable {
    /** @var int Jobs per page. */
    public const PERPAGE = 20;

    /**
     * Constructor.
     *
     * @param int $userid Person.
     * @param int $page Page, from 0.
     * @param \moodle_url $url Address of the page, for the paging.
     */
    public function __construct(
        /** @var int Person. */
        protected int $userid,
        /** @var int Page. */
        protected int $page,
        /** @var \moodle_url Address of the page. */
        protected \moodle_url $url
    ) {
    }

    /**
     * Data for the template tool_ltqexport/jobs.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        [$total, $jobs] = job::list_for_user($this->userid, $this->page, self::PERPAGE);
        $rows = [];
        foreach ($jobs as $job) {
            $params = job::params($job);
            $rows[] = [
                'url' => (new \moodle_url('/admin/tool/ltqexport/job.php', ['id' => $job->id]))->out(false),
                'created' => userdate((int) $job->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
                'scope' => get_string('scope_' . ($params['scope'] ?? 'category'), 'tool_ltqexport'),
                'courses' => (int) $job->itemcount,
                'userdata' => !empty($params['userdata']) ? get_string('yes') : get_string('no'),
                'status' => get_string('status_' . $job->status, 'tool_ltqexport'),
                'statuskey' => $job->status,
                'progress' => (int) $job->progress,
            ];
        }
        return [
            'hasjobs' => !empty($rows),
            'jobs' => $rows,
            'total' => (int) $total,
            'pagingbar' => $output->paging_bar((int) $total, $this->page, self::PERPAGE, $this->url),
        ];
    }
}
