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
        if (has_capability('mod/forum:addnews', $cm->context)) {
            $addurl = (new \moodle_url('/mod/forum/post.php', ['forum' => $forumid]))->out(false);
        }

        // The core applies capabilities, groups and the display period of the discussions.
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $discussions = forum_get_discussions($cm, 'd.id DESC', false, -1, 1);
        $latest = $discussions ? reset($discussions) : null;
        $notice = null;
        if ($latest && (int) $latest->discussion > (int) get_user_preferences(self::PREFERENCE_PREFIX . $course->id, 0)) {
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
}
