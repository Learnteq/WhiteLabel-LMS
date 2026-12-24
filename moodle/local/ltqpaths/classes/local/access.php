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

namespace local_ltqpaths\local;

/**
 * Access to the learning path assistant.
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string Capability to use the assistant. */
    public const CAPABILITY = 'local/ltqpaths:manage';

    /** @var string Capability of the core to change activities of a course. */
    public const MANAGEACTIVITIES = 'moodle/course:manageactivities';

    /**
     * Whether the current person may use the assistant of a course: the feature is on and both capabilities are
     * given. The front page has no learning path.
     *
     * @param \context $context Context of the course.
     * @return bool
     */
    public static function can_manage(\context $context): bool {
        if ($context->contextlevel != CONTEXT_COURSE || $context->instanceid == SITEID) {
            return false;
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE)) {
            return false;
        }
        return has_capability(self::CAPABILITY, $context) && has_capability(self::MANAGEACTIVITIES, $context);
    }

    /**
     * Check the access of the current person and throw the matching exception of the core.
     *
     * @param \context $context Context of the course.
     * @return void
     * @throws \moodle_exception With the feature switched off (featuredisabled of local_ltqconsole) or on the front page.
     * @throws \required_capability_exception Without one of the capabilities.
     */
    public static function require_manage(\context $context): void {
        if ($context->contextlevel != CONTEXT_COURSE || $context->instanceid == SITEID) {
            throw new \moodle_exception('invalidcourseid', 'error');
        }
        if (!compat::feature_enabled(hook_callbacks::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability(self::MANAGEACTIVITIES, $context);
        require_capability(self::CAPABILITY, $context);
    }
}
