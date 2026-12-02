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

namespace local_ltqfeedback\output;

use core\output\named_templatable;
use core\output\renderable;
use core\output\renderer_base;
use local_ltqfeedback\local\listing;

/**
 * Content of the page "My feedback" (US-E06-007): filter, summary, list of entries and pagination.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page implements named_templatable, renderable {
    /**
     * Create the content.
     *
     * @param array $data Result of listing::get().
     * @param int $courseid Course filter, 0 for all.
     * @param string $period Period filter, key of listing::PERIODS.
     * @param int $page Current page.
     * @param int $perpage Entries per page.
     */
    public function __construct(
        /** @var array Result of listing::get(). */
        protected array $data,
        /** @var int Course filter. */
        protected int $courseid,
        /** @var string Period filter. */
        protected string $period,
        /** @var int Current page. */
        protected int $page,
        /** @var int Entries per page. */
        protected int $perpage
    ) {
    }

    /**
     * Name of the template.
     *
     * @param renderer_base $renderer Renderer.
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'local_ltqfeedback/page';
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $filtered = $this->courseid > 0 || $this->period !== 'all';
        $courses = [['value' => 0, 'name' => get_string('allcourses', 'local_ltqfeedback'), 'selected' => $this->courseid === 0]];
        foreach ($this->data['courses'] as $course) {
            $courses[] = ['value' => $course['id'], 'name' => $course['name'], 'selected' => $course['id'] === $this->courseid];
        }
        $periods = [];
        foreach (array_keys(listing::PERIODS) as $key) {
            $periods[] = ['value' => $key, 'name' => get_string('period_' . $key, 'local_ltqfeedback'),
                'selected' => $key === $this->period];
        }

        $items = [];
        foreach ($this->data['items'] as $item) {
            $files = [];
            foreach ($item['files'] as $file) {
                $files[] = [
                    'filename' => $file['filename'],
                    'url' => $file['url'],
                    'size' => display_size($file['filesize']),
                ];
            }
            $items[] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'url' => $item['url'],
                'coursename' => $item['coursename'],
                'typename' => $item['typename'],
                'grade' => $item['grade'],
                'feedback' => $item['feedback'],
                'hasfiles' => !empty($files),
                'files' => $files,
                'grader' => $item['grader'],
                'time' => userdate($item['time'], get_string('strftimedatetime', 'core_langconfig')),
                'datetime' => date('c', $item['time']),
                'isnew' => $item['isnew'],
            ];
        }

        $baseurl = new \moodle_url('/local/ltqfeedback/index.php', array_filter([
            'courseid' => $this->courseid,
            'period' => $this->period === 'all' ? null : $this->period,
        ]));
        $pagingbar = $this->data['total'] > $this->perpage
            ? $output->render(new \paging_bar($this->data['total'], $this->page, $this->perpage, $baseurl))
            : '';

        $total = $this->data['total'];
        return [
            'actionurl' => (new \moodle_url('/local/ltqfeedback/index.php'))->out(false),
            'courses' => $courses,
            'periods' => $periods,
            'filtered' => $filtered,
            'reseturl' => (new \moodle_url('/local/ltqfeedback/index.php'))->out(false),
            'hasitems' => !empty($items),
            'summary' => $total === 1
                ? get_string('summary_one', 'local_ltqfeedback')
                : get_string('summary', 'local_ltqfeedback', $total),
            'newsummary' => $this->data['newcount'] === 1
                ? get_string('newsummary_one', 'local_ltqfeedback')
                : get_string('newsummary', 'local_ltqfeedback', $this->data['newcount']),
            'hasnew' => $this->data['newcount'] > 0,
            'items' => $items,
            'pagingbar' => $pagingbar,
            'emptytitle' => get_string($filtered ? 'empty_filtered' : 'empty', 'local_ltqfeedback'),
            'emptytext' => get_string($filtered ? 'empty_filtered_desc' : 'empty_desc', 'local_ltqfeedback'),
        ];
    }
}
