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

namespace local_ltqcontent\local;

use local_ltqcontent\api\content;
use local_ltqcontent\api\metadata;

/**
 * Callbacks of the hooks in db/hooks.php.
 *
 * @package    local_ltqcontent
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Course form: add the section "Content metadata".
     *
     * @param \core_course\hook\after_form_definition $hook Hook.
     * @return void
     */
    public static function course_form_definition(\core_course\hook\after_form_definition $hook): void {
        form_section::course_definition($hook);
    }

    /**
     * Course form: check the section.
     *
     * @param \core_course\hook\after_form_validation $hook Hook.
     * @return void
     */
    public static function course_form_validation(\core_course\hook\after_form_validation $hook): void {
        form_section::course_validation($hook);
    }

    /**
     * Course form: store the section.
     *
     * @param \core_course\hook\after_form_submission $hook Hook.
     * @return void
     */
    public static function course_form_submission(\core_course\hook\after_form_submission $hook): void {
        form_section::course_submission($hook);
    }

    /**
     * Delete the metadata of a course and its activities before the course is deleted.
     *
     * @param \core_course\hook\before_course_deleted $hook Hook.
     * @return void
     */
    public static function before_course_deleted(\core_course\hook\before_course_deleted $hook): void {
        metadata::delete_for_course((int) $hook->course->id);
    }

    /**
     * Show the metadata at the end of the main content of course and activity pages.
     *
     * @param \core\hook\output\before_footer_html_generation $hook Hook.
     * @return void
     */
    public static function before_footer(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE;
        try {
            $html = display::render($hook->renderer, $PAGE);
            if ($html !== '') {
                $hook->add_html($html);
            }
        } catch (\Throwable $e) {
            // A failing display must never break a page.
            debugging('local_ltqcontent: the metadata could not be shown: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Declare the feature keys in the control console (ADR-0013). Both are on by default.
     *
     * @param \local_ltqconsole\hook\feature_registration $hook Hook.
     * @return void
     */
    public static function declare_features(\local_ltqconsole\hook\feature_registration $hook): void {
        $hook->add_feature(
            form_section::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            title: 'feature_metadata',
            description: 'feature_metadata_desc',
            datacounter: [self::class, 'count_metadata'],
        );
        $hook->add_feature(
            content::FEATURE,
            default: true,
            levels: [CONTEXT_SYSTEM],
            title: 'feature_contentapi',
            description: 'feature_contentapi_desc',
        );
    }

    /**
     * Number of stored metadata records in a context, for the confirmation dialogue of the console.
     *
     * @param \context $context System, category or course context.
     * @return int
     */
    public static function count_metadata(\context $context): int {
        global $DB;
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            return $DB->count_records(metadata::TABLE);
        }
        $sql = 'SELECT COUNT(1)
                  FROM {' . metadata::TABLE . '} m
                  JOIN {context} ctx ON ctx.id = m.contextid
                 WHERE ctx.id = :contextid OR ' . $DB->sql_like('ctx.path', ':path');
        return $DB->count_records_sql($sql, ['contextid' => $context->id, 'path' => $context->path . '/%']);
    }
}
