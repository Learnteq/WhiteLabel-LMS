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

namespace block_ltqnext\output;

use block_ltqnext\local\compat;
use block_ltqnext\local\finder;
use block_ltqnext\local\goals;
use block_ltqnext\local\preferences;

/**
 * Content of the block on the dashboard and on the course page (screens 02, 03 and 10).
 *
 * The first entry is a card with the activity as heading and one main action whose accessible name is the visible
 * text followed by activity, course and deadline (US-E02-001 AK3, WCAG 2.5.3). Further entries form an ordered list
 * of links that contain activity, course and deadline. Deadlines are text, overdue entries carry the word "Overdue".
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class main implements \renderable, \templatable {
    /** @var string Mode on the dashboard. */
    public const MODE_DASHBOARD = 'dashboard';

    /** @var string Mode on a course page. */
    public const MODE_COURSE = 'course';

    /**
     * Constructor.
     *
     * @param string $mode MODE_DASHBOARD or MODE_COURSE.
     * @param array $data Result of the store (see finder::dashboard() and finder::course()).
     * @param string $returnurl Local URL of the page, for the preference forms without JavaScript.
     * @param string $rootid Id of the root element.
     */
    public function __construct(
        /** @var string Mode. */
        protected string $mode,
        /** @var array Data of the store. */
        protected array $data,
        /** @var string Local URL of the page. */
        protected string $returnurl,
        /** @var string Id of the root element. */
        protected string $rootid
    ) {
    }

    /**
     * Context for the template block_ltqnext/main.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $isdashboard = $this->mode === self::MODE_DASHBOARD;
        $items = $this->data['items'] ?? [];
        $courses = $this->data['courses'] ?? [];
        $state = $this->data['state'] ?? finder::STATE_EMPTY;
        $count = preferences::get_count();
        $collapsed = preferences::is_collapsed();

        $context = [
            'rootid' => $this->rootid,
            'isdashboard' => $isdashboard,
            'hasitems' => $state === finder::STATE_ITEMS && $items,
            'alldone' => $state === finder::STATE_ALLDONE,
            'nocourses' => $state === finder::STATE_NOCOURSES,
            'catalogueurl' => (new \moodle_url('/course/index.php'))->out(false),
            'main' => null,
            'progress' => null,
            'more' => [],
            'hasmore' => false,
            'collapsed' => $collapsed,
            'nextdue' => null,
        ];

        if ($items) {
            $first = array_shift($items);
            $context['main'] = $this->export_main($first, $courses[$first['courseid']] ?? null, $isdashboard);
            $context['progress'] = $this->export_progress($courses[$first['courseid']] ?? null);
            foreach (array_slice($items, 0, $count) as $item) {
                $context['more'][] = $this->export_entry($item, $courses[$item['courseid']] ?? null, $isdashboard);
            }
            $context['hasmore'] = !empty($context['more']);
        } else if (!$isdashboard && $courses) {
            $context['progress'] = $this->export_progress(reset($courses));
        }
        if (!$isdashboard && !empty($this->data['nextdue']) && $state === finder::STATE_ITEMS) {
            $nextdue = $this->data['nextdue'];
            $context['nextdue'] = [
                'name' => $nextdue['name'],
                'url' => $nextdue['url'],
                'due' => $this->export_due((int) $nextdue['timedue']),
            ];
        }
        $context['form'] = $this->export_form($count);
        $context['goal'] = $isdashboard ? null : $this->export_goal(reset($courses) ?: null);
        return $context;
    }

    /**
     * First entry with the main action.
     *
     * @param array $item Entry.
     * @param array|null $course Course summary.
     * @param bool $isdashboard Whether the block is on the dashboard.
     * @return array
     */
    protected function export_main(array $item, ?array $course, bool $isdashboard): array {
        $due = $item['timedue'] ? $this->export_due((int) $item['timedue']) : null;
        $coursename = $course['fullname'] ?? '';
        $details = $this->details($item, $coursename, $due);
        $isstart = $item['source'] === finder::SOURCE_START;
        return [
            'name' => $item['name'],
            'url' => $item['url'],
            'coursename' => $isdashboard ? $coursename : '',
            'typename' => $this->type_name($item['modname']),
            'actionname' => $item['actionname'],
            'due' => $due,
            'buttontext' => get_string($isstart ? 'startcourse' : 'continuelearning', 'block_ltqnext'),
            'buttondetails' => $details,
            'reason' => get_string('source_' . $item['source'], 'block_ltqnext'),
        ];
    }

    /**
     * Further entry for the list.
     *
     * @param array $item Entry.
     * @param array|null $course Course summary.
     * @param bool $isdashboard Whether the block is on the dashboard.
     * @return array
     */
    protected function export_entry(array $item, ?array $course, bool $isdashboard): array {
        return [
            'name' => $item['name'],
            'url' => $item['url'],
            'coursetext' => $isdashboard && $course ? get_string('incourse', 'block_ltqnext', $course['fullname']) : '',
            'typename' => $this->type_name($item['modname']),
            'due' => $item['timedue'] ? $this->export_due((int) $item['timedue']) : null,
        ];
    }

    /**
     * Progress of a course, null without activity completion (US-E03-001 AK3: no empty space).
     *
     * @param array|null $course Course summary.
     * @return array|null
     */
    protected function export_progress(?array $course): ?array {
        if (!$course || empty($course['tracking'])) {
            return null;
        }
        $a = (object) [
            'course' => $course['fullname'],
            'percent' => $course['percent'],
            'completed' => $course['completed'],
            'total' => $course['total'],
        ];
        return [
            'percent' => $course['percent'],
            'percenttext' => get_string('percent', 'block_ltqnext', $course['percent']),
            'counttext' => get_string('progresscount', 'block_ltqnext', $a),
            'label' => get_string('progresslabel', 'block_ltqnext', $a),
        ];
    }

    /**
     * Own target date of the course with "on plan" or "x activities behind your plan" (US-E08-005 AK4, AK5). Null
     * without activity completion and while somebody is logged in as the person (AK6).
     *
     * @param array|null $course Course summary.
     * @return array|null
     */
    protected function export_goal(?array $course): ?array {
        if (!$course || empty($course['tracking']) || !goals::is_private_view()) {
            return null;
        }
        $courseid = (int) $course['courseid'];
        $goal = [
            'courseid' => $courseid,
            'min' => userdate(compat::now(), '%Y-%m-%d', 99, false),
            'value' => '',
            'status' => null,
        ];
        $target = goals::get_target($courseid);
        if ($target) {
            $behind = goals::behind($target, $course['total'] - $course['completed'], compat::now());
            $key = $behind === 0 ? 'planontrack' : ($behind === 1 ? 'planbehindone' : 'planbehind');
            $date = userdate($target['date'], get_string('strftimedate', 'langconfig'));
            $goal['value'] = userdate($target['date'], '%Y-%m-%d', 99, false);
            $goal['status'] = [
                'text' => get_string($key, 'block_ltqnext', $behind),
                'date' => get_string('targetdate', 'block_ltqnext', $date),
            ];
        }
        return $goal;
    }

    /**
     * Deadline as text, with "Overdue" for past deadlines (not by colour alone).
     *
     * @param int $timedue Deadline.
     * @return array
     */
    protected function export_due(int $timedue): array {
        $date = userdate($timedue, get_string('strftimedaydatetime', 'langconfig'));
        $overdue = $timedue < compat::now();
        return [
            'overdue' => $overdue,
            'text' => get_string($overdue ? 'overduesince' : 'dueon', 'block_ltqnext', $date),
        ];
    }

    /**
     * Details for the accessible name of the main action: activity, course and deadline (US-E02-001 AK3).
     *
     * @param array $item Entry.
     * @param string $coursename Course name.
     * @param array|null $due Deadline from export_due().
     * @return string
     */
    protected function details(array $item, string $coursename, ?array $due): string {
        $a = (object) ['name' => $item['name'], 'course' => $coursename, 'due' => $due['text'] ?? ''];
        if ($due) {
            return get_string('detailsdue', 'block_ltqnext', $a);
        }
        return get_string('details', 'block_ltqnext', $a);
    }

    /**
     * Name of the activity type.
     *
     * @param string $modname Module name.
     * @return string
     */
    protected function type_name(string $modname): string {
        $component = 'mod_' . $modname;
        return get_string_manager()->string_exists('modulename', $component) ? get_string('modulename', $component) : $modname;
    }

    /**
     * Form for the number of further entries; also works without JavaScript.
     *
     * @param int $count Current number.
     * @return array
     */
    protected function export_form(int $count): array {
        $options = [];
        foreach (preferences::COUNTS as $value) {
            $options[] = ['value' => $value, 'selected' => $value === $count];
        }
        return [
            'action' => (new \moodle_url('/blocks/ltqnext/preferences.php'))->out(false),
            'sesskey' => sesskey(),
            'returnurl' => $this->returnurl,
            'options' => $options,
        ];
    }
}
