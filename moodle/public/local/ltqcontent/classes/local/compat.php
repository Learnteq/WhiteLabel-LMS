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

namespace local_ltqcontent\local;

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. It asks for the existence of classes, methods and installed
 * components instead. Unit tests can override single results.
 *
 * @package    local_ltqcontent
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
     * functions are then off.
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
     * Whether the current request is a call of a web service server (REST, SOAP and others), with a token or with
     * the name and password of the service user. Calls through the AJAX interface of a session are no such calls.
     *
     * @return bool
     */
    public static function is_web_service_request(): bool {
        if (self::has_override('wsserver')) {
            return (bool) self::$overrides['wsserver'];
        }
        if (self::has_override('serviceid')) {
            return (int) self::$overrides['serviceid'] > 0;
        }
        return defined('WS_SERVER') && WS_SERVER;
    }

    /**
     * Id of the external service of the current web service request, 0 outside of a token request.
     *
     * The web service server of the core keeps the service of the token in a protected property in all supported
     * versions. The token parameter of the request is therefore looked up again; session based calls (AJAX) have
     * no service.
     *
     * @return int
     */
    public static function current_service_id(): int {
        global $DB;
        if (self::has_override('serviceid')) {
            return (int) self::$overrides['serviceid'];
        }
        if (!defined('WS_SERVER') || !WS_SERVER) {
            return 0;
        }
        $token = optional_param('wstoken', '', PARAM_ALPHANUM);
        if ($token === '') {
            return 0;
        }
        $serviceid = $DB->get_field('external_tokens', 'externalserviceid', ['token' => $token]);
        return $serviceid ? (int) $serviceid : 0;
    }

    /**
     * Whether a section is delegated to a course module, for example a subsection.
     *
     * @param \core_course\section_info $section Section.
     * @return bool
     */
    public static function section_is_delegated(\core_course\section_info $section): bool {
        return method_exists($section, 'is_delegated') && $section->is_delegated();
    }

    /**
     * Section delegated to a course module, for example the section of a subsection; null for other modules.
     *
     * @param \core_course\cm_info $cm Course module.
     * @return \core_course\section_info|null
     */
    public static function delegated_section(\core_course\cm_info $cm): ?\core_course\section_info {
        if (!method_exists($cm, 'get_delegated_section_info')) {
            return null;
        }
        return $cm->get_delegated_section_info();
    }

    /**
     * Load the licence library of the core.
     *
     * @return void
     */
    public static function require_licenselib(): void {
        global $CFG;
        require_once($CFG->libdir . '/licenselib.php');
    }

    /**
     * Load the library with the course module functions of the core.
     *
     * @return void
     */
    public static function require_courselib(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
    }

    /**
     * Whether the competencies of the core are enabled on the site.
     *
     * @return bool
     */
    public static function competencies_enabled(): bool {
        if (self::has_override('competencies')) {
            return (bool) self::$overrides['competencies'];
        }
        return class_exists('\\core_competency\\api') && \core_competency\api::is_enabled();
    }

    /**
     * Module context of the activity that a course module form edits, or the course context for a new activity.
     *
     * @param object $formwrapper Instance of moodleform_mod.
     * @return \context|null
     */
    public static function form_context(object $formwrapper): ?\context {
        if (!method_exists($formwrapper, 'get_context')) {
            return null;
        }
        $context = $formwrapper->get_context();
        return $context instanceof \context ? $context : null;
    }

    /**
     * Course module record that a course module form edits, null for a new activity.
     *
     * @param object $formwrapper Instance of moodleform_mod.
     * @return object|null
     */
    public static function form_coursemodule(object $formwrapper): ?object {
        if (!method_exists($formwrapper, 'get_coursemodule')) {
            return null;
        }
        $cm = $formwrapper->get_coursemodule();
        return is_object($cm) && !empty($cm->id) ? $cm : null;
    }
}
