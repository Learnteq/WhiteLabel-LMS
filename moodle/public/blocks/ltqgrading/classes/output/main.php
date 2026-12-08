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

namespace block_ltqgrading\output;

use block_ltqgrading\local\compat;
use block_ltqgrading\local\finder;

/**
 * Content of the block "To grade" on the dashboard (US-E02-006; design system, screens 02, 06 and 10).
 *
 * A summary names the open submissions and activities. Each activity is one entry of an ordered list; its link
 * contains activity, course, type, the number of open submissions, the oldest submission and the deadline, so that
 * it is understandable out of context. Dates are text. The first entries are shown, further ones are in a disclosure
 * element of HTML that works with the keyboard and without JavaScript.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class main implements \renderable, \templatable {
    /** @var int Entries shown before the disclosure element. */
    public const VISIBLE = 5;

    /**
     * Constructor.
     *
     * @param array $data Result of the store (see finder::build()).
     */
    public function __construct(
        /** @var array Data of the store. */
        protected array $data
    ) {
    }

    /**
     * Context for the template block_ltqgrading/main.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $items = $this->data['items'] ?? [];
        $entries = [];
        foreach ($items as $item) {
            $entries[] = $this->export_entry($item);
        }
        $first = array_slice($entries, 0, self::VISIBLE);
        $more = array_slice($entries, self::VISIBLE);
        $total = (int) ($this->data['total'] ?? 0);
        $a = (object) ['total' => $total, 'activities' => count($entries)];
        return [
            'hasitems' => ($this->data['state'] ?? '') === finder::STATE_ITEMS && $entries,
            'summary' => $entries ? get_string(count($entries) === 1 ? 'summary_one' : 'summary', 'block_ltqgrading', $a) : '',
            'entries' => $first,
            'more' => $more,
            'hasmore' => !empty($more),
            'morestart' => self::VISIBLE + 1,
            'moretext' => get_string(count($more) === 1 ? 'showmore_one' : 'showmore', 'block_ltqgrading', count($more)),
        ];
    }

    /**
     * One entry of the list.
     *
     * @param array $item Entry of the finder.
     * @return array
     */
    protected function export_entry(array $item): array {
        $count = (int) $item['count'];
        $unit = $item['unit'];
        $key = 'count_' . $unit . ($count === 1 ? '_one' : '');
        if (!get_string_manager()->string_exists($key, 'block_ltqgrading')) {
            $key = 'count_submissions' . ($count === 1 ? '_one' : '');
        }
        $format = get_string('strftimedatetime', 'langconfig');
        $oldest = $item['oldest'] ? get_string('oldest', 'block_ltqgrading', userdate($item['oldest'], $format)) : '';
        $due = '';
        if ($item['timedue']) {
            $passed = $item['timedue'] < compat::now();
            $due = get_string($passed ? 'duepassed' : 'dueon', 'block_ltqgrading', userdate($item['timedue'], $format));
        }
        return [
            'cmid' => $item['cmid'],
            'name' => $item['name'],
            'url' => (new \moodle_url('/blocks/ltqgrading/open.php', ['cmid' => $item['cmid']]))->out(false),
            'coursetext' => get_string('incourse', 'block_ltqgrading', $item['coursename']),
            'typename' => $this->type_name($item['modname']),
            'counttext' => get_string($key, 'block_ltqgrading', $count),
            'oldest' => $oldest,
            'due' => $due,
            'hidden' => empty($item['visible']),
        ];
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
}
