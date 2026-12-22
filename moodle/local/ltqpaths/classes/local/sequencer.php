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
 * Learning path assistant (US-E07-004): makes the activities of a course a linear path. Every activity gets the
 * access restriction of the core "the previous activity with completion tracking must be complete". The assistant
 * writes only conditions of availability_completion, so the path keeps working without the plugin (AK3).
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sequencer {
    /** @var string Nothing comes before the activity that could be required. */
    public const ACTION_FIRST = 'first';

    /** @var string The activity has no restriction and gets the one of the path. */
    public const ACTION_SET = 'set';

    /** @var string The activity has another restriction that is replaced (only after confirmation, AK2). */
    public const ACTION_REPLACE = 'replace';

    /** @var string The activity has another restriction that stays. */
    public const ACTION_KEEP = 'keep';

    /** @var string The activity already has exactly the restriction of the path. */
    public const ACTION_UNCHANGED = 'unchanged';

    /**
     * What keeps the assistant from working in a course.
     *
     * @param \stdClass $course Course.
     * @return string[] Keys of the problems: availability (restrictions are off on the site), completion (completion
     *      tracking is off on the site or in the course), activities (fewer than two activities, or none with
     *      completion tracking before another one).
     */
    public static function problems(\stdClass $course): array {
        global $CFG;
        $problems = [];
        if (empty($CFG->enableavailability)) {
            $problems[] = 'availability';
        }
        if (!(new \completion_info($course))->is_enabled()) {
            $problems[] = 'completion';
        }
        if (!$problems) {
            $prerequisites = array_filter(array_column(self::plan($course, false), 'prerequisite'));
            if (!$prerequisites) {
                $problems[] = 'activities';
            }
        }
        return $problems;
    }

    /**
     * Activities of a course in the order of the course page. Activities that are being deleted are left out.
     *
     * @param \stdClass $course Course.
     * @return \cm_info[]
     */
    public static function activities(\stdClass $course): array {
        $modinfo = get_fast_modinfo($course);
        $activities = [];
        foreach ($modinfo->get_sections() as $cmids) {
            foreach ($cmids as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (empty($cm->deletioninprogress)) {
                    $activities[] = $cm;
                }
            }
        }
        return $activities;
    }

    /**
     * Restriction of the path as the core stores it: the activity with the given id must be complete. Participants
     * see the restriction on the course page.
     *
     * @param int $cmid Course module id of the required activity.
     * @return string JSON.
     */
    public static function condition(int $cmid): string {
        return json_encode(\core_availability\tree::get_root_json([
            \availability_completion\condition::get_json($cmid, COMPLETION_COMPLETE),
        ]));
    }

    /**
     * Whether an activity has a restriction.
     *
     * @param string|null $availability Restriction as the core stores it.
     * @return bool
     */
    public static function restricted(?string $availability): bool {
        if ($availability === null || $availability === '') {
            return false;
        }
        $tree = json_decode($availability);
        return !empty($tree->c);
    }

    /**
     * What the assistant would do with every activity of a course.
     *
     * @param \stdClass $course Course.
     * @param bool $overwrite Whether restrictions that differ from the path are replaced (AK2).
     * @return array[] Entries in the order of the course page with cmid, name, modname, tracked (completion tracking
     *      is on, so the activity can be required by the next one), restricted (has a restriction now), prerequisite
     *      (course module id of the required activity, null without one) and action (one of the ACTION constants).
     */
    public static function plan(\stdClass $course, bool $overwrite): array {
        $plan = [];
        $previous = null;
        foreach (self::activities($course) as $cm) {
            $restricted = self::restricted($cm->availability);
            if ($previous === null) {
                $action = self::ACTION_FIRST;
            } else if (!$restricted) {
                $action = self::ACTION_SET;
            } else if (json_decode($cm->availability, true) == json_decode(self::condition($previous), true)) {
                $action = self::ACTION_UNCHANGED;
            } else {
                $action = $overwrite ? self::ACTION_REPLACE : self::ACTION_KEEP;
            }
            $tracked = $cm->completion != COMPLETION_TRACKING_NONE;
            $plan[] = [
                'cmid' => (int) $cm->id,
                'name' => $cm->name,
                'modname' => $cm->modname,
                'tracked' => $tracked,
                'restricted' => $restricted,
                'prerequisite' => $previous,
                'action' => $action,
            ];
            if ($tracked) {
                $previous = (int) $cm->id;
            }
        }
        return $plan;
    }

    /**
     * Set the restrictions of the path.
     *
     * @param \stdClass $course Course.
     * @param bool $overwrite Whether restrictions that differ from the path are replaced (AK2).
     * @return int[] Numbers of activities by action: set, replaced, kept, unchanged.
     * @throws \moodle_exception When the course is not ready (see problems()).
     */
    public static function apply(\stdClass $course, bool $overwrite): array {
        global $DB;
        if ($problems = self::problems($course)) {
            throw new \moodle_exception('problem_' . reset($problems), 'local_ltqpaths');
        }
        $result = ['set' => 0, 'replaced' => 0, 'kept' => 0, 'unchanged' => 0];
        $changed = [];
        foreach (self::plan($course, $overwrite) as $entry) {
            switch ($entry['action']) {
                case self::ACTION_SET:
                case self::ACTION_REPLACE:
                    $DB->set_field(
                        'course_modules',
                        'availability',
                        self::condition($entry['prerequisite']),
                        ['id' => $entry['cmid'], 'course' => $course->id]
                    );
                    $changed[] = $entry['cmid'];
                    $result[$entry['action'] === self::ACTION_SET ? 'set' : 'replaced']++;
                    break;
                case self::ACTION_KEEP:
                    $result['kept']++;
                    break;
                case self::ACTION_UNCHANGED:
                    $result['unchanged']++;
                    break;
            }
        }
        if ($changed) {
            rebuild_course_cache($course->id, true);
            $modinfo = get_fast_modinfo($course);
            foreach ($changed as $cmid) {
                \core\event\course_module_updated::create_from_cm($modinfo->get_cm($cmid))->trigger();
            }
        }
        return $result;
    }
}
