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

namespace report_ltqprogress\output;

use core\output\checkbox_toggleall;
use core\output\named_templatable;
use core\output\renderable;
use core\output\renderer_base;
use report_ltqprogress\local\collector;

/**
 * Course report: table of the participants with completion rate, open submissions and last access.
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report implements named_templatable, renderable {
    /** @var string Group of the checkboxes for the bulk action. */
    private const TOGGLEGROUP = 'report-ltqprogress-participants';

    /**
     * Constructor.
     *
     * @param \stdClass $course Course.
     * @param \stdClass[] $rows Rows of the current page (collector::rows()).
     * @param int $total Number of rows on all pages.
     * @param bool $inactiveonly Whether the filter "inactive" is set.
     * @param bool $completionenabled Whether completion tracking is on in the course.
     * @param bool $canmessage Whether the person may message several participants.
     * @param string $groupmenu Group menu of the core, empty without groups.
     * @param string $pagingbar Paging bar, empty for one page.
     */
    public function __construct(
        /** @var \stdClass Course. */
        private readonly \stdClass $course,
        /** @var \stdClass[] Rows of the current page. */
        private readonly array $rows,
        /** @var int Number of rows on all pages. */
        private readonly int $total,
        /** @var bool Whether the filter "inactive" is set. */
        private readonly bool $inactiveonly,
        /** @var bool Whether completion tracking is on in the course. */
        private readonly bool $completionenabled,
        /** @var bool Whether the person may message several participants. */
        private readonly bool $canmessage,
        /** @var string Group menu of the core. */
        private readonly string $groupmenu = '',
        /** @var string Paging bar. */
        private readonly string $pagingbar = '',
    ) {
    }

    /**
     * Name of the template.
     *
     * @param renderer_base $renderer Renderer.
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'report_ltqprogress/report';
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $dateformat = get_string('strftimedatetimeshort', 'langconfig');
        $rows = [];
        foreach ($this->rows as $row) {
            $rows[] = [
                'userid' => $row->userid,
                'fullname' => $row->fullname,
                'profileurl' => (new \moodle_url('/user/view.php', ['id' => $row->userid, 'course' => $this->course->id]))
                    ->out(false),
                'haspercent' => $row->percent !== null,
                'percent' => $row->percent,
                'completed' => $row->completed,
                'total' => $row->total,
                'opensubmissions' => $row->opensubmissions,
                'hasaccess' => $row->lastaccess > 0,
                'lastaccess' => $row->lastaccess > 0 ? userdate($row->lastaccess, $dateformat) : '',
                'inactive' => $row->inactive,
                'checkbox' => $this->canmessage ? $output->render(new checkbox_toggleall(self::TOGGLEGROUP, false, [
                    'id' => 'report-ltqprogress-user-' . $row->userid,
                    'name' => 'userids[]',
                    'value' => $row->userid,
                    // The template of the core prints the label without escaping.
                    'label' => s(get_string('selectparticipant', 'report_ltqprogress', $row->fullname)),
                    'labelclasses' => 'visually-hidden',
                ])) : '',
            ];
        }
        $url = new \moodle_url('/report/ltqprogress/index.php', ['id' => $this->course->id]);
        return [
            'courseid' => $this->course->id,
            'sesskey' => sesskey(),
            'rows' => $rows,
            'hasrows' => (bool) $rows,
            'total' => $this->total,
            'inactiveonly' => $this->inactiveonly,
            'inactivedays' => collector::INACTIVE_DAYS,
            'allurl' => $url->out(false),
            'inactiveurl' => (new \moodle_url($url, ['inactive' => 1]))->out(false),
            'completionenabled' => $this->completionenabled,
            'canmessage' => $this->canmessage,
            'messageurl' => (new \moodle_url('/report/ltqprogress/message.php'))->out(false),
            'selectall' => $this->canmessage ? $output->render(new checkbox_toggleall(self::TOGGLEGROUP, true, [
                'id' => 'report-ltqprogress-selectall',
                'name' => 'selectall',
                'value' => 1,
                'label' => get_string('selectall'),
                'labelclasses' => 'visually-hidden',
            ])) : '',
            'groupmenu' => $this->groupmenu,
            'pagingbar' => $this->pagingbar,
        ];
    }
}
