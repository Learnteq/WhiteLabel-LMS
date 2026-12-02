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

namespace block_ltqgrading\local;

/**
 * Cached access to the open grading of a person (MUC definitions block_ltqgrading/items and block_ltqgrading/courses).
 *
 * One entry per person holds the result of the finder. It is used again while
 * - the signature of the courses is unchanged (enrolments, cache revision of each course after changes to the course
 *   or its activities, language),
 * - the stamps of its courses are unchanged; events of submissions, grades, attempts, posts, enrolments, roles and
 *   groups set a new stamp for their course (course_changed()), so that all graders of the course get a new list
 *   without a loop over them; so do capability overrides, role definitions (all entries), deleted groups, changed
 *   groupings and changed accounts of participants (for example suspended),
 * - and it is younger than MAX_AGE, so that enrolment periods and changes without an event catch up.
 *
 * @package    block_ltqgrading
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class store {
    /** @var int Seconds after which an entry is computed again. */
    public const MAX_AGE = 300;

    /**
     * Cache of the entries per person.
     *
     * @return \cache
     */
    private static function items(): \cache {
        return \cache::make('block_ltqgrading', 'items');
    }

    /**
     * Cache of the stamps per course.
     *
     * @return \cache
     */
    private static function courses(): \cache {
        return \cache::make('block_ltqgrading', 'courses');
    }

    /**
     * Open grading of a person, see finder::build().
     *
     * @param int $userid Person.
     * @return array
     */
    public static function get(int $userid): array {
        $courses = finder::get_courses($userid);
        $signature = finder::signature($courses);
        $stamps = self::stamps(array_keys($courses));
        $entry = self::items()->get($userid);
        if (is_array($entry) && self::is_fresh($entry, $signature, $stamps)) {
            return $entry['data'];
        }
        $data = finder::build($courses, $userid);
        self::items()->set($userid, [
            'signature' => $signature,
            'stamps' => $stamps,
            'built' => compat::now(),
            'data' => $data,
        ]);
        return $data;
    }

    /**
     * Mark the open grading of a course as changed: the entries of all graders of the course are built again.
     *
     * @param int $courseid Course.
     * @return void
     */
    public static function course_changed(int $courseid): void {
        if ($courseid > 0 && $courseid != SITEID) {
            self::courses()->set($courseid, random_string(16));
        }
    }

    /**
     * Remove the cached entry of a person.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function invalidate(int $userid): void {
        if ($userid > 0) {
            self::items()->delete($userid);
        }
    }

    /**
     * Remove all cached entries and stamps.
     *
     * @return void
     */
    public static function purge(): void {
        self::items()->purge();
        self::courses()->purge();
    }

    /**
     * Current stamps of courses; a course without stamp has the empty stamp.
     *
     * @param int[] $courseids Courses.
     * @return array Course id to stamp.
     */
    private static function stamps(array $courseids): array {
        if (!$courseids) {
            return [];
        }
        $stamps = [];
        foreach (self::courses()->get_many($courseids) as $courseid => $stamp) {
            $stamps[(int) $courseid] = $stamp === false ? '' : (string) $stamp;
        }
        ksort($stamps);
        return $stamps;
    }

    /**
     * Whether a cached entry can be used.
     *
     * @param array $entry Entry with signature, stamps, built and data.
     * @param string $signature Current signature of the courses.
     * @param array $stamps Current stamps of the courses.
     * @return bool
     */
    private static function is_fresh(array $entry, string $signature, array $stamps): bool {
        if (($entry['signature'] ?? '') !== $signature || ($entry['stamps'] ?? null) !== $stamps) {
            return false;
        }
        $age = compat::now() - (int) ($entry['built'] ?? 0);
        return $age >= 0 && $age < self::MAX_AGE;
    }
}
