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

namespace local_ltqexam\local;

/**
 * Feature detection for differences between Moodle versions and for the session of the core (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of classes and methods instead. Unit
 * tests can override single results.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var array|null Overrides for unit tests, indexed by feature name. */
    private static ?array $overrides = null;

    /** @var int Number of session touches in unit tests. */
    private static int $touches = 0;

    /** @var int|null End of the simulated session in unit tests, null without simulation. */
    private static ?int $sessionexpiry = null;

    /**
     * Override detected features in unit tests.
     *
     * @param array|null $overrides Feature name to result, null to reset.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function override_for_testing(?array $overrides): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('compat::override_for_testing() is only available in unit tests.');
        }
        self::$overrides = $overrides;
        self::$touches = 0;
        self::$sessionexpiry = null;
    }

    /**
     * Simulate the end of the session of the current person in unit tests. A touch of the session moves the end to
     * the current time plus the session timeout, as the core does.
     *
     * @param int|null $expiry End of the session, null for a session that was just used.
     * @return void
     * @throws \coding_exception Outside of unit tests.
     */
    public static function set_session_expiry_for_testing(?int $expiry): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('compat::set_session_expiry_for_testing() is only available in unit tests.');
        }
        self::$sessionexpiry = $expiry;
    }

    /**
     * Number of session touches since the last call of override_for_testing(), for unit tests.
     *
     * @return int
     */
    public static function get_touches_for_testing(): int {
        return self::$touches;
    }

    /**
     * Whether a test override exists for a feature.
     *
     * @param string $feature Feature name.
     * @return bool
     */
    private static function has_override(string $feature): bool {
        return self::$overrides !== null && array_key_exists($feature, self::$overrides);
    }

    /**
     * Whether a feature key of this plugin is switched on in the control console (ADR-0013).
     *
     * The console is a hard dependency. During installation or uninstallation its classes may still be missing; the
     * feature is then off.
     *
     * @param string $feature Feature key.
     * @param \context|null $context Context, the instance level without one.
     * @return bool
     */
    public static function feature_enabled(string $feature, ?\context $context = null): bool {
        if (self::has_override('feature:' . $feature)) {
            return (bool) self::$overrides['feature:' . $feature];
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared($feature)) {
            return false;
        }
        return $class::enabled($feature, $context);
    }

    /**
     * Current time from the clock of the dependency container, so that tests can freeze it.
     *
     * @return int
     */
    public static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }

    /**
     * Interval of the automatic saving of quiz attempts on this site in seconds (setting quiz/autosaveperiod of
     * mod_quiz, the same in 5.1 to 5.3); 0 if the automatic saving is switched off.
     *
     * @return int
     */
    public static function autosave_period(): int {
        if (self::has_override('autosaveperiod')) {
            return (int) self::$overrides['autosaveperiod'];
        }
        return max(0, (int) get_config('quiz', 'autosaveperiod'));
    }

    /**
     * Session timeout of the site in seconds.
     *
     * @return int
     */
    public static function session_timeout(): int {
        global $CFG;
        if (self::has_override('sessiontimeout')) {
            return (int) self::$overrides['sessiontimeout'];
        }
        return max(60, (int) ($CFG->sessiontimeout ?? 7200));
    }

    /**
     * Keep the current session alive with the mechanism of the core (\core\session\manager::touch_session(), the same
     * function that core_session_touch calls). Without a session (command line) nothing happens; unit tests count
     * the touches and move the end of the simulated session.
     *
     * @return bool Whether a session was touched.
     */
    public static function touch_session(): bool {
        if (defined('PHPUNIT_TEST') && PHPUNIT_TEST) {
            self::$touches++;
            if (self::$sessionexpiry !== null) {
                self::$sessionexpiry = self::now() + self::session_timeout();
            }
            return true;
        }
        $sid = session_id();
        if ($sid === '' || $sid === false || !method_exists(\core\session\manager::class, 'touch_session')) {
            return false;
        }
        \core\session\manager::touch_session($sid);
        return true;
    }

    /**
     * Remaining seconds of the session of the current person, with the function of the core that also answers
     * core_session_time_remaining (\core\session\manager::time_remaining(), the same in 5.1 to 5.3). Without a
     * session (command line) the full session timeout; unit tests use the simulated session.
     *
     * @return int
     */
    public static function session_time_remaining(): int {
        if (defined('PHPUNIT_TEST') && PHPUNIT_TEST) {
            return self::$sessionexpiry === null ? self::session_timeout() : max(0, self::$sessionexpiry - self::now());
        }
        $sid = session_id();
        if ($sid === '' || $sid === false || !method_exists(\core\session\manager::class, 'time_remaining')) {
            return self::session_timeout();
        }
        $result = \core\session\manager::time_remaining($sid);
        return max(0, (int) ($result['timeremaining'] ?? self::session_timeout()));
    }

    /**
     * End time of a quiz attempt from the access rules of the quiz (time limit, close date, overrides), as the timer
     * of mod_quiz uses it; false without an end. Works with the quiz object and the attempt record, without loading
     * the question usage of the attempt. mod_quiz\quiz_settings::get_access_manager() and
     * mod_quiz\access_manager::get_end_time() exist in 5.1 to 5.3.
     *
     * @param \mod_quiz\quiz_settings $quizobj Quiz of the attempt, created for the person of the attempt.
     * @param \stdClass $attempt Attempt record.
     * @param int $now Current time.
     * @return int|false
     */
    public static function attempt_end_time(\mod_quiz\quiz_settings $quizobj, \stdClass $attempt, int $now): int|false {
        $end = $quizobj->get_access_manager($now)->get_end_time($attempt);
        return $end ? (int) $end : false;
    }

    /**
     * Delete a course module. From 5.2 the core offers the course format action cmactions::delete and deprecates
     * course_delete_module(); 5.1 only has the function. Used by the tests.
     *
     * @param int $cmid Course module id.
     * @return void
     */
    public static function delete_module(int $cmid): void {
        global $CFG, $DB;
        $class = '\\core_courseformat\\local\\cmactions';
        if (class_exists($class) && method_exists($class, 'delete')) {
            $courseid = (int) $DB->get_field('course_modules', 'course', ['id' => $cmid], MUST_EXIST);
            \core_courseformat\formatactions::cm($courseid)->delete($cmid);
            return;
        }
        require_once($CFG->dirroot . '/course/lib.php');
        course_delete_module($cmid);
    }

    /**
     * Duplicate a course module with the Backup API of the core. From 5.2 the core offers cmactions::duplicate and
     * deprecates duplicate_module(); 5.1 only has the function. Used by the tests.
     *
     * @param int $cmid Course module id.
     * @return int Id of the new course module.
     */
    public static function duplicate_module(int $cmid): int {
        global $CFG, $DB;
        $courseid = (int) $DB->get_field('course_modules', 'course', ['id' => $cmid], MUST_EXIST);
        $class = '\\core_courseformat\\local\\cmactions';
        if (class_exists($class) && method_exists($class, 'duplicate')) {
            return (int) \core_courseformat\formatactions::cm($courseid)->duplicate($cmid)->id;
        }
        require_once($CFG->dirroot . '/course/lib.php');
        $course = get_course($courseid);
        return (int) duplicate_module($course, get_fast_modinfo($course)->get_cm($cmid))->id;
    }
}
