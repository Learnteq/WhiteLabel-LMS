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

namespace report_ltqprogress\local;

/**
 * Access to the course report.
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string Capability to view the report. */
    public const CAPABILITY = 'report/ltqprogress:view';

    /** @var string Capability of the core to see the participants of a course (US-E10-002 AK3). */
    public const PARTICIPANTS = 'moodle/course:viewparticipants';

    /**
     * Whether the current person may view the report of a course: the feature is on and both capabilities are given.
     *
     * @param \context $context Context of the course.
     * @return bool
     */
    public static function can_view(\context $context): bool {
        if ($context->contextlevel != CONTEXT_COURSE || !compat::feature_enabled(hook_callbacks::FEATURE)) {
            return false;
        }
        return has_capability(self::CAPABILITY, $context) && has_capability(self::PARTICIPANTS, $context);
    }

    /**
     * Check the access of the current person and throw the matching exception of the core.
     *
     * @param \context $context Context of the course.
     * @return void
     * @throws \moodle_exception With the feature switched off (featuredisabled of local_ltqconsole).
     * @throws \required_capability_exception Without one of the capabilities.
     */
    public static function require_view(\context $context): void {
        if (!compat::feature_enabled(hook_callbacks::FEATURE)) {
            throw new \moodle_exception('featuredisabled', 'local_ltqconsole');
        }
        require_capability(self::PARTICIPANTS, $context);
        require_capability(self::CAPABILITY, $context);
    }

    /**
     * Whether the current person sees only the members of the own groups: the course uses separate groups and the
     * person may not access all groups.
     *
     * @param \stdClass $course Course.
     * @param \context $context Context of the course.
     * @return bool
     */
    public static function restricted_to_own_groups(\stdClass $course, \context $context): bool {
        return groups_get_course_groupmode($course) == SEPARATEGROUPS
            && !has_capability('moodle/site:accessallgroups', $context);
    }

    /**
     * Groups whose members the current person may see in the report.
     *
     * @param \stdClass $course Course.
     * @param \context $context Context of the course.
     * @return int[]|null Group ids, null without a restriction.
     */
    public static function visible_groups(\stdClass $course, \context $context): ?array {
        global $USER;
        if (!self::restricted_to_own_groups($course, $context)) {
            return null;
        }
        return array_map('intval', array_keys(groups_get_all_groups($course->id, $USER->id, 0, 'g.id')));
    }

    /**
     * Check a requested group. Group 0 stands for all participants the person may see.
     *
     * @param \stdClass $course Course.
     * @param \context $context Context of the course.
     * @param int $groupid Requested group, 0 for all.
     * @return void
     * @throws \moodle_exception When the group does not belong to the course or the person may not see it.
     */
    public static function require_group(\stdClass $course, \context $context, int $groupid): void {
        if ($groupid === 0) {
            return;
        }
        $visible = self::visible_groups($course, $context);
        if (
            !groups_group_exists($groupid) || groups_get_group($groupid, 'id, courseid')->courseid != $course->id
            || ($visible !== null && !in_array($groupid, $visible, true))
        ) {
            throw new \moodle_exception('groupnotvisible', 'report_ltqprogress');
        }
    }
}
