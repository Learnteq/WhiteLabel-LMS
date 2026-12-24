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
 * Own target date and milestones of a person in a course (US-E08-005), stored as private user preferences.
 *
 * The preferences are not declared in the user_preferences callback, so the web service of the core cannot change
 * them. Nothing here reads or compares values of other people. While somebody is logged in as the person, nothing
 * is shown or changed (AK6, see is_private_view()).
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class goals {
    /** @var string Preference prefix, followed by the course id: "date:time of setting:activities open then". */
    public const TARGET = 'block_ltqnext_target_';

    /** @var string Preference prefix, followed by the course id: highest milestone already reported. */
    public const MILESTONE = 'block_ltqnext_milestone_';

    /** @var int[] Milestones in percent, highest first (AK1). */
    public const MILESTONES = [100, 75, 50, 25];

    /**
     * Whether the current person looks at their own data: logged in, no guest and not impersonated.
     *
     * @return bool
     */
    public static function is_private_view(): bool {
        return isloggedin() && !isguestuser() && !\core\session\manager::is_loggedinas();
    }

    /**
     * Highest milestone reached that has not been reported yet; it is recorded as reported.
     *
     * @param int $courseid Course.
     * @param int $percent Progress of the current person.
     * @return int|null Milestone to report now, null if there is none.
     */
    public static function claim_milestone(int $courseid, int $percent): ?int {
        foreach (self::MILESTONES as $milestone) {
            if ($percent >= $milestone) {
                if ($milestone <= (int) get_user_preferences(self::MILESTONE . $courseid, 0)) {
                    return null;
                }
                set_user_preference(self::MILESTONE . $courseid, $milestone);
                return $milestone;
            }
        }
        return null;
    }

    /**
     * Target date of the current person in a course.
     *
     * @param int $courseid Course.
     * @return array|null Keys date (end of the target day), set (time of setting) and open (activities open then).
     */
    public static function get_target(int $courseid): ?array {
        $parts = explode(':', (string) get_user_preferences(self::TARGET . $courseid, ''));
        if (count($parts) !== 3) {
            return null;
        }
        return ['date' => (int) $parts[0], 'set' => (int) $parts[1], 'open' => (int) $parts[2]];
    }

    /**
     * Store a target date of the current person. The plan starts now with the activities that are open now.
     *
     * @param int $courseid Course.
     * @param string $day Day as YYYY-MM-DD in the time zone of the person, today or later.
     * @param int $open Activities open now.
     * @return bool False for a day that does not exist or lies in the past; nothing is stored then.
     */
    public static function set_target(int $courseid, string $day, int $open): bool {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $match)) {
            return false;
        }
        [, $year, $month, $dayofmonth] = array_map('intval', $match);
        if (!checkdate($month, $dayofmonth, $year)) {
            return false;
        }
        $date = make_timestamp($year, $month, $dayofmonth, 23, 59, 59);
        $now = compat::now();
        if ($date <= $now) {
            return false;
        }
        set_user_preference(self::TARGET . $courseid, $date . ':' . $now . ':' . max(0, $open));
        return true;
    }

    /**
     * Remove the target date of the current person in a course.
     *
     * @param int $courseid Course.
     * @return void
     */
    public static function remove_target(int $courseid): void {
        unset_user_preference(self::TARGET . $courseid);
    }

    /**
     * Activities the person is behind their own plan (AK4). The plan spreads the activities that were open when the
     * date was set evenly over the time until the target date: of those, the share of the remaining time may still be
     * open now (rounded up).
     *
     * @param array $target Target from get_target().
     * @param int $open Activities open now.
     * @param int $now Current time.
     * @return int 0 when the person is on plan.
     */
    public static function behind(array $target, int $open, int $now): int {
        $duration = max(1, $target['date'] - $target['set']);
        $left = min($duration, max(0, $target['date'] - $now));
        $allowed = (int) ceil($target['open'] * $left / $duration);
        return max(0, $open - $allowed);
    }
}
