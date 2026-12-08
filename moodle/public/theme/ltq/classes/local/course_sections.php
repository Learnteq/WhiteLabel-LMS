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
 * Initial state of the collapsible sections on the course page (US-E03-002 AK1).
 *
 * When a learner opens a course for the first time, only the current section stays expanded: the section marked as
 * current (topics) or the current week (weeks), else the first section with an activity that is not complete, else
 * the first section. The state is stored in the preference of the core (coursesectionspreferences_<course id>,
 * preference contentcollapsed, through \core_courseformat\base::set_sections_preference()), which the core keeps
 * across sessions and devices (AK2) and which the course page of the core reads and changes. An existing preference
 * is never overwritten, people who edit the course are not affected, and no data is stored by the theme.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_sections {
    /** @var string Preference of the core with the collapsed sections of the course content. */
    public const PREFERENCE = 'contentcollapsed';

    /**
     * Set the initial state of the sections for the current person, if the page and the person qualify.
     *
     * @param \moodle_page $page Page.
     * @return bool Whether a state was stored.
     */
    public static function init_preference(\moodle_page $page): bool {
        if (!course_header::is_course_page($page) || $page->user_is_editing()) {
            return false;
        }
        $course = $page->course;
        $context = \context_course::instance($course->id);
        if (!course_header::is_learner($context) || has_capability('moodle/course:update', $context)) {
            return false;
        }
        if (get_user_preferences('coursesectionspreferences_' . $course->id, null) !== null) {
            return false;
        }
        $format = course_get_format($course);
        if (!$format->uses_sections() || !$format->supports_components()) {
            return false;
        }
        $collapsed = self::collapsed_sections($format);
        if ($collapsed === null) {
            return false;
        }
        $format->set_sections_preference(self::PREFERENCE, $collapsed);
        return true;
    }

    /**
     * Sections to collapse: all listed sections after the general section except the one to keep open.
     *
     * @param \core_courseformat\base $format Course format.
     * @return int[]|null Section ids, null if the course has no sections after the general section.
     */
    public static function collapsed_sections(\core_courseformat\base $format): ?array {
        $modinfo = $format->get_modinfo();
        $sections = [];
        foreach ($modinfo->get_listed_section_info_all() as $section) {
            if ((int) $section->section === 0 || !$section->uservisible) {
                continue;
            }
            $sections[] = $section;
        }
        if (!$sections) {
            return null;
        }
        $open = self::section_to_open($format, $sections);
        $collapsed = [];
        foreach ($sections as $section) {
            if ((int) $section->id !== (int) $open->id) {
                $collapsed[] = (int) $section->id;
            }
        }
        return $collapsed;
    }

    /**
     * The section that stays open: the current one, else the first with an open activity, else the first.
     *
     * @param \core_courseformat\base $format Course format.
     * @param \core_course\section_info[] $sections Listed sections after the general section, not empty.
     * @return \core_course\section_info
     */
    private static function section_to_open(\core_courseformat\base $format, array $sections): \core_course\section_info {
        foreach ($sections as $section) {
            if ($format->is_section_current($section)) {
                return $section;
            }
        }
        $modinfo = $format->get_modinfo();
        $completion = new \completion_info($format->get_course());
        if ($completion->is_enabled()) {
            foreach ($sections as $section) {
                foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                    $cm = $modinfo->get_cm($cmid);
                    if (!$cm->uservisible || $completion->is_enabled($cm) == COMPLETION_TRACKING_NONE) {
                        continue;
                    }
                    $state = (int) $completion->get_data($cm, true)->completionstate;
                    if ($state !== COMPLETION_COMPLETE && $state !== COMPLETION_COMPLETE_PASS) {
                        return $section;
                    }
                }
            }
        }
        return reset($sections);
    }
}
