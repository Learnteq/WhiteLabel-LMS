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
 * Cached access to the entries of the current person (MUC definitions block_ltqnext/items and block_ltqnext/courses).
 *
 * One cache entry per person holds the deadlines, the dashboard and the course pages visited last. A part is used
 * again while
 * - the signature of the courses is unchanged (enrolments, feature switched on per course, cache revision of each
 *   course after changes to the course or its activities, completion setting, language),
 * - the stamps of its courses are unchanged; changes of rights or groups that concern no single person (overrides,
 *   role definitions, deleted groups, groupings) set a new stamp for their course, changes above the course level
 *   remove all entries,
 * - no event or hook removed it (completion changed, activity submitted, grade, enrolment, role, group; viewing an
 *   activity removes only the parts with the point where to continue, not the deadlines),
 * - and it is younger than MAX_AGE, so that deadlines and availability by date catch up without an event.
 *
 * Guests get no entries and nothing is cached for them: all guests share one account.
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class store {
    /** @var int Seconds after which an entry is computed again. */
    public const MAX_AGE = 600;

    /** @var int Course pages kept per person. */
    public const MAX_COURSES = 20;

    /**
     * Cache of the block.
     *
     * @return \cache
     */
    private static function cache(): \cache {
        return \cache::make('block_ltqnext', 'items');
    }

    /**
     * Cache of the stamps per course.
     *
     * @return \cache
     */
    private static function courses(): \cache {
        return \cache::make('block_ltqnext', 'courses');
    }

    /**
     * Whether entries are determined for the current person: logged in and not a guest.
     *
     * @return bool
     */
    private static function is_person(): bool {
        return isloggedin() && !isguestuser();
    }

    /**
     * Entries of the dashboard of the current person.
     *
     * @return array See finder::dashboard().
     */
    public static function dashboard(): array {
        global $USER;
        if (!self::is_person()) {
            return finder::dashboard([]);
        }
        $courses = finder::get_courses();
        $signature = finder::signature($courses, self::stamps(array_keys($courses)));
        $entry = self::get_entry((int) $USER->id);
        $deadlines = $entry['deadlines'];
        if (!self::is_fresh($deadlines, $signature)) {
            $deadlines = ['signature' => $signature, 'built' => compat::now(), 'data' => finder::deadlines($courses)];
            $entry['deadlines'] = $deadlines;
            $entry['dashboard'] = null;
        }
        if (self::is_fresh($entry['dashboard'], $signature)) {
            return $entry['dashboard']['data'];
        }
        $data = finder::dashboard($courses, $deadlines['data']);
        $entry['dashboard'] = ['signature' => $signature, 'built' => compat::now(), 'data' => $data];
        self::set_entry((int) $USER->id, $entry);
        return $data;
    }

    /**
     * Entries of one course of the current person.
     *
     * @param \stdClass $course Course record with cacherev and enablecompletion.
     * @return array See finder::course().
     */
    public static function course(\stdClass $course): array {
        global $USER;
        $courseid = (int) $course->id;
        if (!self::is_person()) {
            return ['state' => finder::STATE_EMPTY, 'items' => [], 'courses' => [], 'nextdue' => null];
        }
        $signature = finder::signature([$course], self::stamps([$courseid]));
        $entry = self::get_entry((int) $USER->id);
        if (self::is_fresh($entry['courses'][$courseid] ?? null, $signature)) {
            return $entry['courses'][$courseid]['data'];
        }
        $data = finder::course($course);
        unset($entry['courses'][$courseid]);
        $entry['courses'][$courseid] = ['signature' => $signature, 'built' => compat::now(), 'data' => $data];
        if (count($entry['courses']) > self::MAX_COURSES) {
            $entry['courses'] = array_slice($entry['courses'], -self::MAX_COURSES, null, true);
        }
        self::set_entry((int) $USER->id, $entry);
        return $data;
    }

    /**
     * Remove the cached entries of a person.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function invalidate(int $userid): void {
        if ($userid > 0) {
            self::cache()->delete($userid);
        }
    }

    /**
     * Remove the parts that depend on the visits of a person (where to continue), but keep the deadlines: viewing an
     * activity moves the point where to continue; the deadlines change only with completion, submission, grade,
     * enrolment, group or course changes, which remove all parts.
     *
     * @param int $userid Person.
     * @return void
     */
    public static function invalidate_visits(int $userid): void {
        if ($userid <= 0) {
            return;
        }
        $entry = self::cache()->get($userid);
        if (!is_array($entry) || empty($entry['deadlines'])) {
            self::invalidate($userid);
            return;
        }
        self::cache()->set($userid, ['deadlines' => $entry['deadlines']]);
    }

    /**
     * Mark the entries of a course as changed: the entries of all persons in the course are built again. Used for
     * changes of rights or groups that do not name a single person.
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
     * Remove the cached entries of all persons and the stamps of the courses.
     *
     * @return void
     */
    public static function purge(): void {
        self::cache()->purge();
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
        return $stamps;
    }

    /**
     * Cached entry of a person, with empty parts if none exists.
     *
     * @param int $userid Person.
     * @return array
     */
    private static function get_entry(int $userid): array {
        $entry = self::cache()->get($userid);
        if (!is_array($entry)) {
            $entry = [];
        }
        return $entry + ['deadlines' => null, 'dashboard' => null, 'courses' => []];
    }

    /**
     * Store the entry of a person.
     *
     * @param int $userid Person.
     * @param array $entry Entry.
     * @return void
     */
    private static function set_entry(int $userid, array $entry): void {
        self::cache()->set($userid, $entry);
    }

    /**
     * Whether a cached part can be used.
     *
     * @param array|null $part Part with signature, built and data.
     * @param string $signature Current signature.
     * @return bool
     */
    private static function is_fresh(?array $part, string $signature): bool {
        if ($part === null || ($part['signature'] ?? '') !== $signature) {
            return false;
        }
        $age = compat::now() - (int) ($part['built'] ?? 0);
        return $age >= 0 && $age < self::MAX_AGE;
    }
}
