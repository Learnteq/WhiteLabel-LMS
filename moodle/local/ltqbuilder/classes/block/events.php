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

namespace local_ltqbuilder\block;

use local_ltqbuilder\local\render\render_context;

/**
 * Block B13 Events: upcoming events of the calendar of the core, rendered per request.
 *
 * Sources are the site calendar, a course or a category. Only events the viewer may see are listed: the course must
 * be accessible, the category visible, and the calendar API of the core checks the events. Personal and group events
 * are never listed. Dates are time elements with a machine readable value; the time zone of the viewer is named.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class events extends base {
    /** @var int Maximum number of events. */
    public const MAX = 20;

    #[\Override]
    public function get_name(): string {
        return 'events';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'data';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/calendar';
    }

    #[\Override]
    public function is_dynamic(): bool {
        return true;
    }

    #[\Override]
    public function get_rules(): array {
        return ['R03', 'R04', 'R11'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'required' => ['source'],
            'additionalProperties' => false,
            'properties' => self::heading_properties() + [
                'source' => ['enum' => ['site', 'course', 'category']],
                'courseid' => ['type' => 'integer', 'minimum' => 2],
                'categoryid' => ['type' => 'integer', 'minimum' => 1],
                'days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 365],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX],
            ],
        ];
    }

    #[\Override]
    public function validate(\stdClass $props): array {
        if ($props->source === 'course' && empty($props->courseid)) {
            return [['path' => '/courseid', 'message' => 'A course is required for the source course.']];
        }
        if ($props->source === 'category' && empty($props->categoryid)) {
            return [['path' => '/categoryid', 'message' => 'A category is required for the source category.']];
        }
        return [];
    }

    /**
     * Upcoming events of the source that the current user may see, sorted by start.
     *
     * @param \stdClass $props Properties.
     * @param int|null $now Current time, for tests.
     * @return \stdClass[] Event records (legacy format of the calendar API).
     */
    public static function visible_events(\stdClass $props, ?int $now = null): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $now = $now ?? time();
        $end = $now + DAYSECS * (int) ($props->days ?? 30);
        $limit = (int) ($props->limit ?? 5);
        $courses = [];
        $categories = [];
        if ($props->source === 'site') {
            $courses = [SITEID];
        } else if ($props->source === 'course') {
            $course = $DB->get_record('course', ['id' => (int) ($props->courseid ?? 0)]);
            if (!$course || (int) $course->id === SITEID || !can_access_course($course, null, '', true)) {
                return [];
            }
            $courses = [(int) $course->id];
        } else {
            $category = \core_course_category::get((int) ($props->categoryid ?? 0), IGNORE_MISSING);
            if ($category === null) {
                return [];
            }
            $categories = [(int) $category->id];
        }
        $events = calendar_get_legacy_events($now, $end, false, false, $courses ?: false, true, true, $categories, 0);
        $events = array_filter($events, fn($event) => in_array($event->eventtype, ['site', 'course', 'category'], true)
            || !empty($event->modulename));
        usort($events, fn($a, $b) => [$a->timestart, $a->id] <=> [$b->timestart, $b->id]);
        return array_slice($events, 0, $limit);
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level] = self::heading_levels($props);
        $timezone = \core_date::get_user_timezone();
        $items = [];
        if ($context->sample !== null) {
            $events = $context->sample->events($props);
        } else {
            $events = self::visible_events($props);
        }
        foreach ($events as $event) {
            $courseid = (int) ($event->courseid ?? 0);
            $eventcontext = $courseid > SITEID ? \context_course::instance($courseid, IGNORE_MISSING) : null;
            $eventcontext = $eventcontext ?: \context_system::instance();
            $start = (int) $event->timestart;
            $items[] = [
                'name' => format_string($event->name, true, ['context' => $eventcontext, 'escape' => false]),
                'datetime' => gmdate('Y-m-d\TH:i:s\Z', $start),
                'date' => userdate($start, get_string('strftimedaydatetime', 'langconfig')),
                'url' => (new \moodle_url('/calendar/view.php', ['view' => 'day', 'time' => $start]))->out(false),
                'location' => trim((string) ($event->location ?? '')),
            ];
        }
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'items' => $items,
            'hasitems' => $items !== [],
            'timezone' => \core_date::get_localised_timezone($timezone),
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        return self::block_heading($props);
    }
}
