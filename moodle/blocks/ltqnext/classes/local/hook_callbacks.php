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

namespace block_ltqnext\local;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the block (ADR-0013). */
    public const FEATURE = 'block_ltqnext';

    /**
     * Remove the cached entries of the person whose completion of an activity changed.
     *
     * @param \core_completion\hook\after_cm_completion_updated $hook Hook.
     * @return void
     */
    public static function completion_updated(\core_completion\hook\after_cm_completion_updated $hook): void {
        store::invalidate((int) ($hook->data->userid ?? 0));
    }

    /**
     * Report a newly reached milestone once when a learner opens the course page (US-E08-005 AK1). The notification
     * of the core is not modal; its fade is switched off by Bootstrap for reduced motion (AK3). Works with or without
     * an instance of the block in the course.
     *
     * @param \core\hook\output\before_http_headers $hook Hook.
     * @return void
     */
    public static function report_milestone(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        $course = $PAGE->course;
        if (
            $PAGE->pagelayout !== 'course' || empty($course->id) || (int) $course->id === (int) SITEID
            || !str_starts_with((string) $PAGE->pagetype, 'course-view-')
            || during_initial_install() || !goals::is_private_view()
        ) {
            return;
        }
        $enabled = \core\plugininfo\block::get_enabled_plugins();
        if (!isset($enabled['ltqnext'])) {
            return;
        }
        try {
            $context = \context_course::instance($course->id);
            if (
                !has_capability('moodle/course:isincompletionreports', $context)
                || !compat::feature_enabled(self::FEATURE, $context)
            ) {
                return;
            }
            // The calculation is expensive: not without completion tracking and not after the last milestone.
            if (
                !finder::completion_enabled($course)
                || (int) get_user_preferences(goals::MILESTONE . $course->id, 0) >= max(goals::MILESTONES)
            ) {
                return;
            }
            $summary = store::course($course)['courses'][(int) $course->id] ?? null;
        } catch (\Throwable $e) {
            // Also errors of calendar callbacks of modules must not break the course page.
            debugging('block_ltqnext: the milestone could not be determined: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return;
        }
        if (!$summary || empty($summary['tracking'])) {
            return;
        }
        $milestone = goals::claim_milestone((int) $course->id, (int) $summary['percent']);
        if ($milestone !== null) {
            \core\notification::success(get_string('milestone', 'block_ltqnext', $milestone));
        }
    }

    /**
     * Declare the feature key in the control console (ADR-0013). On by default, switchable per category and course.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            self::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_next',
            description: 'feature_next_desc',
        );
    }
}
