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
 * Announcements in the course header (US-E09-005): button for people who may post them and a notice of the latest
 * announcement until it is closed.
 *
 * Posting and sending stay with the announcements forum of the core (mod_forum). The closed announcement is kept
 * per course as a user preference.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class announcement {
    /** @var string Feature key in the control console (ADR-0013). */
    public const FEATURE = 'theme_ltq:announcements';

    /** @var string Prefix of the preference with the closed announcement, followed by the course id. */
    public const PREFERENCE_PREFIX = 'theme_ltq_announcement_';

    /**
     * Whether the feature is on. The control console is optional for the theme: without it the feature is on.
     *
     * @param \context $context Context.
     * @return bool
     */
    public static function is_enabled(\context $context): bool {
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared(self::FEATURE)) {
            return true;
        }
        return $class::enabled(self::FEATURE, $context);
    }

    /**
     * Context for theme_ltq/announcement on a page, null when nothing is shown.
     *
     * @param \moodle_page $page Page.
     * @return array|null
     */
    public static function export(\moodle_page $page): ?array {
        global $CFG, $DB;

        if (!course_header::is_course_page($page) || !isloggedin() || isguestuser()) {
            return null;
        }
        $course = $page->course;
        if (!self::is_enabled(\context_course::instance($course->id))) {
            return null;
        }
        // The core creates the announcements forum with the course; a page view never creates one.
        $forumid = $DB->get_field('forum', 'MIN(id)', ['course' => $course->id, 'type' => 'news']);
        $cm = $forumid ? (get_fast_modinfo($course)->instances['forum'][$forumid] ?? null) : null;
        if (!$cm || !$cm->uservisible) {
            return null;
        }

        $addurl = null;
        if (has_capability('mod/forum:addnews', $cm->context) && self::can_post($cm)) {
            $addurl = (new \moodle_url('/mod/forum/post.php', ['forum' => $forumid]))->out(false);
        }

        $latest = self::latest($cm);
        $notice = null;
        // Only the closed announcement itself stays hidden: ids do not tell in which order announcements become visible.
        if ($latest && (int) $latest->discussion !== (int) get_user_preferences(self::PREFERENCE_PREFIX . $course->id, 0)) {
            $notice = [
                'id' => (int) $latest->discussion,
                'courseid' => (int) $course->id,
                'title' => format_string($latest->name, true, ['context' => $cm->context, 'escape' => false]),
                'url' => (new \moodle_url('/mod/forum/discuss.php', ['d' => $latest->discussion]))->out(false),
            ];
        }

        if ($addurl === null && $notice === null) {
            return null;
        }
        return ['addurl' => $addurl, 'notice' => $notice];
    }

    /**
     * Whether the form of the core accepts a new announcement, with the group it will use.
     *
     * @param \cm_info $cm Announcements forum.
     * @return bool
     */
    private static function can_post(\cm_info $cm): bool {
        global $USER;
        $forum = \mod_forum\local\container::get_vault_factory()->get_forum_vault()->get_from_id((int) $cm->instance);
        $manager = \mod_forum\local\container::get_manager_factory()->get_capability_manager($forum);
        $groupid = $forum->is_in_group_mode() ? (int) groups_get_activity_group($cm) : null;
        return $manager->can_create_discussions($USER, $groupid);
    }

    /**
     * The announcement that was published last and is shown at the moment.
     *
     * The core applies capabilities and groups. Its display period lets through people with
     * mod/forum:viewhiddentimedposts and the author, so announcements outside of it are sorted to the end and dropped.
     *
     * @param \cm_info $cm Announcements forum.
     * @return \stdClass|null
     */
    private static function latest(\cm_info $cm): ?\stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $timed = !empty($CFG->forum_enabletimedposts);
        // Rounded to the minute like the core does.
        $now = (int) (floor(time() / MINSECS) * MINSECS);
        $sort = 'p.created DESC, d.id DESC';
        if ($timed) {
            $sort = "CASE WHEN d.timestart <= $now AND (d.timeend = 0 OR d.timeend > $now) THEN 0 ELSE 1 END, "
                . 'CASE WHEN d.timestart > p.created THEN d.timestart ELSE p.created END DESC, d.id DESC';
        }
        $discussions = forum_get_discussions($cm, $sort, false, -1, 1);
        $latest = $discussions ? reset($discussions) : null;
        if (!$latest || ($timed && ($latest->timestart > $now || ($latest->timeend && $latest->timeend <= $now)))) {
            return null;
        }
        return $latest;
    }
}
