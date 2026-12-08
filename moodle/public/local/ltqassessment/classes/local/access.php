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

namespace local_ltqassessment\local;

/**
 * Access rules of both parts: feature keys of the control console and capabilities.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /**
     * Whether a person may use presets in the settings form of activities of a course.
     *
     * @param \context $context Course or module context.
     * @param int|null $userid Person, the current one without an id.
     * @return bool
     */
    public static function can_use_presets(\context $context, ?int $userid = null): bool {
        $coursecontext = $context->get_course_context(false);
        if (!$coursecontext || !compat::feature_enabled(hook_callbacks::FEATURE_PRESETS, $coursecontext)) {
            return false;
        }
        return has_capability('local/ltqassessment:usepresets', $coursecontext, $userid);
    }

    /**
     * Whether a person may open the grade scheme assistant of a course: feature on and the capabilities of the plugin
     * and of the core to manage the gradebook.
     *
     * @param \context $context Course context.
     * @param int|null $userid Person, the current one without an id.
     * @return bool
     */
    public static function can_manage_gradescheme(\context $context, ?int $userid = null): bool {
        if ($context->contextlevel != CONTEXT_COURSE || $context->instanceid == SITEID) {
            return false;
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE_GRADESCHEME, $context)) {
            return false;
        }
        return has_all_capabilities(['local/ltqassessment:managegradescheme', 'moodle/grade:manage'], $context, $userid);
    }

    /**
     * Throw the errors of the web service and the pages when the assistant is not available.
     *
     * @param \context_course $context Course context.
     * @return void
     * @throws \moodle_exception With the code featuredisabled when the feature is off.
     * @throws \required_capability_exception Without the capabilities.
     */
    public static function require_manage_gradescheme(\context_course $context): void {
        if (!compat::feature_enabled(hook_callbacks::FEATURE_GRADESCHEME, $context)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqassessment');
        }
        require_capability('local/ltqassessment:managegradescheme', $context);
        require_capability('moodle/grade:manage', $context);
    }
}
