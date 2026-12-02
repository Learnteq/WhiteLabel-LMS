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
 * Feature detection for differences between Moodle versions (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of classes and methods instead. Unit
 * tests can override single results.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var array|null Overrides for unit tests, indexed by feature name. */
    private static ?array $overrides = null;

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
     * Names of the behaviours of the question engine that can start a quiz attempt, for the quiz presets. The core
     * offers question_engine::get_behaviour_options() in 5.1 to 5.3; without it only the behaviours of a standard
     * installation are offered.
     *
     * @return array Behaviour name to localised name.
     */
    public static function quiz_behaviours(): array {
        global $CFG;
        require_once($CFG->dirroot . '/question/engine/lib.php');
        if (!self::has_override('behaviouroptions') && method_exists('\question_engine', 'get_behaviour_options')) {
            return \question_engine::get_behaviour_options('');
        }
        $result = [];
        foreach (['deferredfeedback', 'adaptive', 'adaptivenopenalty', 'immediatefeedback', 'interactive'] as $name) {
            $result[$name] = get_string('pluginname', 'qbehaviour_' . $name);
        }
        return $result;
    }
}
