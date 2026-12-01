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

namespace local_ltqplatform\local;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Add the banner with warning levels and notices to the top of the page body.
     *
     * @param \core\hook\output\before_standard_top_of_body_html_generation $hook Hook.
     * @return void
     */
    public static function before_standard_top_of_body_html(
        \core\hook\output\before_standard_top_of_body_html_generation $hook
    ): void {
        global $PAGE;
        try {
            $hook->add_html(banner::render($hook->renderer, $PAGE));
        } catch (\Throwable $e) {
            // A failing banner must never break a page.
            debugging('local_ltqplatform: the banner could not be shown: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Delete the exam registrations of the quizzes of a course before the course is deleted.
     *
     * @param \core_course\hook\before_course_deleted $hook Hook.
     * @return void
     */
    public static function before_course_deleted(\core_course\hook\before_course_deleted $hook): void {
        reservations::delete_for_course((int) $hook->course->id);
    }

    /**
     * Declare the feature keys in the control console (ADR-0013). They are on by default; without data from the
     * platform they have no effect.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            banner::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_limits',
            description: 'feature_limits_desc',
        );
        $hook->add_feature(
            exam_form::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_examreservation',
            description: 'feature_examreservation_desc',
            datacounter: [self::class, 'count_reservations'],
        );
        $hook->add_feature(
            notices::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_notices',
            description: 'feature_notices_desc',
        );
    }

    /**
     * Number of stored exam registrations in a context, for the confirmation dialogue of the console.
     *
     * @param \context $context System, category or course context.
     * @return int
     */
    public static function count_reservations(\context $context): int {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            return $DB->count_records(reservations::TABLE);
        }
        $sql = 'SELECT COUNT(1)
                  FROM {' . reservations::TABLE . '} r
                  JOIN {context} ctx ON ctx.instanceid = r.cmid AND ctx.contextlevel = :modulelevel
                 WHERE ' . $DB->sql_like('ctx.path', ':path');
        return $DB->count_records_sql($sql, ['modulelevel' => CONTEXT_MODULE, 'path' => $context->path . '/%']);
    }
}
