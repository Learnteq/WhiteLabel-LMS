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
 * Feature detection for differences between Moodle versions (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of classes and methods instead. Unit
 * tests can override single results.
 *
 * @package    block_ltqnext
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
     * block is then off.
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
     * Whether a section is delegated to a course module, for example a subsection.
     *
     * @param \section_info $section Section.
     * @return bool
     */
    public static function section_is_delegated(\section_info $section): bool {
        return method_exists($section, 'is_delegated') && $section->is_delegated();
    }

    /**
     * Section delegated to a course module, for example the section of a subsection; null for other modules.
     *
     * @param \cm_info $cm Course module.
     * @return \section_info|null
     */
    public static function delegated_section(\cm_info $cm): ?\section_info {
        if (!method_exists($cm, 'get_delegated_section_info')) {
            return null;
        }
        return $cm->get_delegated_section_info();
    }

    /**
     * Name of the log table of the first enabled log store that the core can query with SQL, null without one.
     *
     * The log manager returns only enabled stores. The standard log store implements the interface in 5.1 to 5.3.
     *
     * @return string|null
     */
    public static function log_table(): ?string {
        if (self::has_override('logtable')) {
            return self::$overrides['logtable'];
        }
        $readers = get_log_manager()->get_readers('\\core\\log\\sql_internal_table_reader');
        foreach ($readers as $reader) {
            return $reader->get_internal_log_table_name();
        }
        return null;
    }

    /**
     * Name of the user preference for the colour mode of Boost, null if Boost has no colour modes. Boost offers light
     * and dark mode from 5.3 (\theme_boost\colour_mode); 5.1 and 5.2 have none. Used by the tests.
     *
     * @return string|null
     */
    public static function boost_colour_preference(): ?string {
        $class = '\\theme_boost\\colour_mode';
        return class_exists($class) ? $class::PREFERENCE : null;
    }

    /**
     * Delete a course module. From 5.2 the core offers the course format action cmactions::delete and deprecates
     * course_delete_module(); 5.1 only has the function.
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
}
