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

namespace theme_ltq\local;

/**
 * Learning path of a course on the course page (US-E07-003).
 *
 * The stations are the activities with completion tracking in course order, as the current person sees the course
 * page. The status comes from the completion and availability data of the core only. A locked section or subsection
 * is one station with its name, because the core does not show the activities in it. Nothing is stored.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class learning_path {
    /** @var string Feature key of the layout (ADR-0013), off by default. */
    public const FEATURE = 'theme_ltq:learningpath';

    /** @var string Station completed. */
    public const DONE = 'done';

    /** @var string First station that is available and not completed. */
    public const CURRENT = 'current';

    /** @var string Station that is not available yet. */
    public const LOCKED = 'locked';

    /** @var string Available station after the current one (courses without a linear order). */
    public const OPEN = 'open';

    /**
     * Whether the learning path layout is switched on for the course in the control console.
     *
     * @param \context_course $context Course context.
     * @return bool False without local_ltqconsole.
     */
    public static function is_enabled(\context_course $context): bool {
        $features = '\\local_ltqconsole\\api\\features';
        return class_exists($features) && $features::is_declared(self::FEATURE) && $features::enabled(self::FEATURE, $context);
    }

    /**
     * Context for theme_ltq/learning_path on a page, null when nothing is shown.
     *
     * @param \moodle_page $page Page.
     * @return array|null
     */
    public static function export(\moodle_page $page): ?array {
        if (!course_header::is_course_page($page) || $page->user_is_editing()) {
            return null;
        }
        $course = $page->course;
        $context = \context_course::instance($course->id);
        if (!course_header::is_learner($context) || !self::is_enabled($context)) {
            return null;
        }
        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return null;
        }
        $stations = self::stations(course_get_format($course), $completion);
        if (!$stations) {
            return null;
        }
        $total = count($stations);
        $hascurrent = false;
        foreach ($stations as $index => $station) {
            if ($station['status'] === self::OPEN && !$hascurrent) {
                $station['status'] = self::CURRENT;
                $hascurrent = true;
            }
            $station['is' . $station['status']] = true;
            $station['statustext'] = get_string('learningpath:' . $station['status'], 'theme_ltq');
            $station['steptext'] = get_string(
                'learningpath:step',
                'theme_ltq',
                (object) ['step' => $index + 1, 'total' => $total]
            );
            $stations[$index] = $station;
        }
        return ['stations' => $stations];
    }

    /**
     * Stations of the course in course order.
     *
     * @param \core_courseformat\base $format Course format.
     * @param \completion_info $completion Completion of the course.
     * @return array[] Each with name (formatted and escaped), url (or null) and status (done, open or locked).
     */
    private static function stations(\core_courseformat\base $format, \completion_info $completion): array {
        $stations = [];
        foreach ($format->get_modinfo()->get_listed_section_info_all() as $section) {
            self::add_section($stations, $section, $format, $completion);
        }
        return $stations;
    }

    /**
     * Add the stations of a section, including its subsections.
     *
     * @param array[] $stations Stations collected so far.
     * @param \section_info $section Section or delegated section.
     * @param \core_courseformat\base $format Course format.
     * @param \completion_info $completion Completion of the course.
     * @return void
     */
    private static function add_section(
        array &$stations,
        \section_info $section,
        \core_courseformat\base $format,
        \completion_info $completion
    ): void {
        if (!$section->uservisible) {
            // Restricted with information: shown as locked. Hidden without information: left out.
            if ($section->visible && !empty($section->availableinfo) && self::has_tracked_activity($section, $format)) {
                $stations[] = ['name' => $format->get_section_name($section), 'url' => null, 'status' => self::LOCKED];
            }
            return;
        }
        $modinfo = $format->get_modinfo();
        foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
            $cm = $modinfo->get_cm($cmid);
            $subsection = $cm->get_delegated_section_info();
            if ($subsection) {
                if ($cm->uservisible) {
                    self::add_section($stations, $subsection, $format, $completion);
                } else if ($cm->is_visible_on_course_page() && self::has_tracked_activity($subsection, $format)) {
                    $stations[] = ['name' => $cm->get_formatted_name(), 'url' => null, 'status' => self::LOCKED];
                }
                continue;
            }
            if (!self::is_tracked($cm) || !$cm->is_visible_on_course_page()) {
                continue;
            }
            $state = (int) $completion->get_data($cm, true)->completionstate;
            if ($state === COMPLETION_COMPLETE || $state === COMPLETION_COMPLETE_PASS) {
                $status = self::DONE;
            } else {
                $status = $cm->uservisible ? self::OPEN : self::LOCKED;
            }
            $stations[] = [
                'name' => $cm->get_formatted_name(),
                'url' => $cm->uservisible && $cm->url ? $cm->url->out(false) : null,
                'status' => $status,
            ];
        }
    }

    /**
     * Whether an activity counts as a station: completion tracked and of a type shown on the course page.
     *
     * @param \cm_info $cm Activity.
     * @return bool
     */
    private static function is_tracked(\cm_info $cm): bool {
        return (int) $cm->completion !== COMPLETION_TRACKING_NONE && !$cm->deletioninprogress
            && $cm->is_of_type_that_can_display();
    }

    /**
     * Whether a locked section would contain stations once it is unlocked.
     *
     * @param \section_info $section Section.
     * @param \core_courseformat\base $format Course format.
     * @return bool
     */
    private static function has_tracked_activity(\section_info $section, \core_courseformat\base $format): bool {
        $modinfo = $format->get_modinfo();
        foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
            $cm = $modinfo->get_cm($cmid);
            if (!$cm->visible || !$cm->visibleoncoursepage) {
                continue;
            }
            $subsection = $cm->get_delegated_section_info();
            if ($subsection ? self::has_tracked_activity($subsection, $format) : self::is_tracked($cm)) {
                return true;
            }
        }
        return false;
    }
}
