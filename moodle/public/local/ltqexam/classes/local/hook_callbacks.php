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

namespace local_ltqexam\local;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * The output callbacks run on every page. They never throw, check the page type before any query and leave all
 * pages except the pages of quizzes in exam mode unchanged.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string Feature key of the plugin (ADR-0013). */
    public const FEATURE = 'local_ltqexam';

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
            title: 'feature_exam',
            description: 'feature_exam_desc',
            datacounter: [self::class, 'count_quizzes'],
        );
    }

    /**
     * Number of quizzes in exam mode in a context, for the confirmation dialogue of the console.
     *
     * @param \context $context System, category or course context.
     * @return int
     */
    public static function count_quizzes(\context $context): int {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            return $DB->count_records(quiz_settings::TABLE, ['enabled' => 1]);
        }
        $sql = 'SELECT COUNT(1)
                  FROM {' . quiz_settings::TABLE . '} q
                  JOIN {context} ctx ON ctx.instanceid = q.cmid AND ctx.contextlevel = :modulelevel
                 WHERE q.enabled = 1 AND ' . $DB->sql_like('ctx.path', ':path');
        return $DB->count_records_sql($sql, ['modulelevel' => CONTEXT_MODULE, 'path' => $context->path . '/%']);
    }

    /**
     * Pages of quizzes in exam mode are never stored by browsers or proxies (Cache-Control: no-store). The page API
     * of the core sends these headers for pages that are not cacheable.
     *
     * @param \core\hook\output\before_http_headers $hook Hook.
     * @return void
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        try {
            page::protect_headers($PAGE);
        } catch (\Throwable $e) {
            debugging('local_ltqexam: headers failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Add the save status and the session protection to the attempt and summary pages of quizzes in exam mode.
     *
     * @param \core\hook\output\before_footer_html_generation $hook Hook.
     * @return void
     */
    public static function before_footer_html_generation(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE;
        try {
            $hook->add_html(page::status_html($PAGE, $hook->renderer));
        } catch (\Throwable $e) {
            debugging('local_ltqexam: status failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Couple the log to the state of the attempt: when the core deletes an attempt, its log entries go too.
     *
     * @param \mod_quiz\hook\attempt_state_changed $hook Hook.
     * @return void
     */
    public static function attempt_state_changed(\mod_quiz\hook\attempt_state_changed $hook): void {
        $original = $hook->get_original_attempt();
        if ($original !== null && $hook->get_updated_attempt() === null) {
            log::delete_for_attempt((int) $original->id);
        }
    }
}
