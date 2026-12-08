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

namespace local_ltqcompliance\local;

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. The plugin uses only APIs that exist unchanged in Moodle 5.1, 5.2
 * and 5.3; this class answers the questions that depend on the site: the feature keys of the control console and
 * their approvals (ADR-0007), installed optional plugins (local_ltqpdfua, local_ltqteamview, tool_dynamic_cohorts,
 * mod_customcert), the reset of the completion of one person, locks and the current time. Unit tests can override
 * single results.
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Feature key of the plugin in the control console. */
    public const FEATURE = 'local_ltqcompliance';

    /** @var string Feature key of the escalation to line managers (needs an approval, off by default). */
    public const FEATURE_ESCALATION = 'local_ltqcompliance:escalation';

    /** @var string Feature key of the team view (needs an approval, off by default). */
    public const FEATURE_TEAM = 'local_ltqcompliance:team';

    /** @var string Field identifier of an approval for the completion state (US-E19-015 AK4). */
    public const FIELD_STATE = 'completionstate';

    /** @var string Field identifier of an approval for the deadline (US-E19-015 AK4). */
    public const FIELD_DUE = 'duedate';

    /** @var string[] Field identifiers the team compliance view knows, the same as in local_ltqteamview. */
    public const FIELDS = [self::FIELD_STATE, self::FIELD_DUE];

    /** @var string Component of the optional team view (weak dependency). */
    public const TEAMVIEW = 'local_ltqteamview';

    /** @var string Feature key of the team view of local_ltqteamview. */
    public const TEAMVIEW_FEATURE = 'local_ltqteamview';

    /** @var string Feature key of the derivation of line managers in local_ltqteamview. */
    public const TEAMVIEW_RELATIONS = 'local_ltqteamview:relations';

    /** @var string Public interface of local_ltqteamview for the assignment of line managers. */
    private const RELATIONS_CLASS = 'local_ltqteamview\\api\\relations';

    /** @var string[] Methods of the public interface of local_ltqteamview that the delegation needs (0.1.1 on). */
    public const RELATIONS_METHODS = ['visible_managers_of', 'visible_members_of', 'source_safe', 'source_problem',
        'count_assignments'];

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
     * Whether a feature key is switched on in the control console, including the approval of keys with personal
     * evaluations (ADR-0007); the console resolves both. During installation or uninstallation the classes of the
     * console may be missing; the feature is then off.
     *
     * @param string $key Feature key.
     * @return bool
     */
    private static function key_enabled(string $key): bool {
        if (self::has_override($key)) {
            return (bool) self::$overrides[$key];
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class) || !$class::is_declared($key)) {
            return false;
        }
        return $class::enabled($key, \context_system::instance());
    }

    /**
     * Whether the plugin is switched on (assignment, deadlines, reminders, own view, management).
     *
     * @return bool
     */
    public static function feature_enabled(): bool {
        return self::key_enabled(self::FEATURE);
    }

    /**
     * Whether the escalation to line managers is switched on with a valid approval.
     *
     * @return bool
     */
    public static function escalation_enabled(): bool {
        return self::feature_enabled() && self::key_enabled(self::FEATURE_ESCALATION);
    }

    /**
     * Whether the team view is switched on with a valid approval.
     *
     * @return bool
     */
    public static function team_enabled(): bool {
        return self::feature_enabled() && self::key_enabled(self::FEATURE_TEAM);
    }

    /**
     * Whether a component is installed on this site.
     *
     * @param string $component Frankenstyle component name.
     * @return bool
     */
    public static function component_installed(string $component): bool {
        if (self::has_override('component:' . $component)) {
            return (bool) self::$overrides['component:' . $component];
        }
        $dir = \core_component::get_component_directory($component);
        return $dir !== null && is_dir($dir) && get_config($component, 'version') !== false;
    }

    /**
     * Fields the team compliance view may show: the known fields that the active approval of the key
     * local_ltqcompliance:team in the system context names in its scope (US-E19-015 AK4). Without an approval or
     * with an empty scope nothing is visible (fail closed, the same rule as local_ltqteamview).
     *
     * @return string[]
     */
    public static function team_fields(): array {
        if (self::has_override('teamfields')) {
            return array_values(array_intersect(self::FIELDS, (array) self::$overrides['teamfields']));
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class)) {
            return [];
        }
        $system = (int) \context_system::instance()->id;
        foreach ($class::get_approvals(self::FEATURE_TEAM) as $approval) {
            if ($approval->is_active() && (int) $approval->get('contextid') === $system) {
                $fields = method_exists($approval, 'get_visible_fields') ? $approval->get_visible_fields() : [];
                return array_values(array_intersect(self::FIELDS, $fields));
            }
        }
        return [];
    }

    /**
     * Public interface of local_ltqteamview for the assignment of line managers, when it is the one safe source
     * (OP-7.Z02): the plugin is installed in a version with the methods of RELATIONS_METHODS (0.1.1 on), its key
     * relations is switched on, its source is safe (role with a locked profile field and a safe matching column, see
     * relations::source_safe(), or the role alone without a profile field, maintained by administrators and the
     * import, QA-K0.1.1-002) and the role has at least one assignment (QA-K0.1.1-003: no team without recipients right
     * after switching on). Null otherwise; this plugin then uses its own source.
     *
     * @return string|null Class name.
     */
    public static function teamview_relations(): ?string {
        if (self::has_override('teamviewrelations')) {
            return self::$overrides['teamviewrelations'];
        }
        $class = self::RELATIONS_CLASS;
        if (!self::component_installed(self::TEAMVIEW) || !class_exists($class)) {
            return null;
        }
        foreach (self::RELATIONS_METHODS as $method) {
            if (!method_exists($class, $method)) {
                return null;
            }
        }
        if (!self::key_enabled(self::TEAMVIEW_RELATIONS)) {
            return null;
        }
        if (!$class::source_safe() && $class::source_problem() !== 'nofield') {
            return null;
        }
        if ($class::count_assignments(true) + $class::count_assignments(false) === 0) {
            return null;
        }
        return $class;
    }

    /**
     * Whether the team view of local_ltqteamview is effective for a person: this plugin delegates the line managers to
     * it (teamview_relations(), so that both plugins know the same team), its key is on with approval, the person may
     * view it and has members there that the team view shows (viewmember). The entry "Team compliance" is then hidden
     * in the primary navigation and stays reachable through the link of the team view (decision D10, OP-7.Z12,
     * QA-K0.1.1-002).
     *
     * @param int $userid Person.
     * @return bool
     */
    public static function teamview_effective(int $userid): bool {
        if (self::has_override('teamvieweffective')) {
            return (bool) self::$overrides['teamvieweffective'];
        }
        $class = self::teamview_relations();
        if ($class === null || !self::key_enabled(self::TEAMVIEW_FEATURE)) {
            return false;
        }
        $capability = 'local/ltqteamview:view';
        if (!get_capability_info($capability) || !has_capability($capability, \context_system::instance(), $userid)) {
            return false;
        }
        return (bool) $class::visible_members_of($userid);
    }

    /**
     * Address of the team view of local_ltqteamview, when that optional plugin is installed (weak dependency).
     *
     * @return \moodle_url|null
     */
    public static function teamview_url(): ?\moodle_url {
        if (!self::component_installed('local_ltqteamview')) {
            return null;
        }
        $dir = \core_component::get_component_directory('local_ltqteamview');
        return is_file($dir . '/index.php') ? new \moodle_url('/local/ltqteamview/index.php') : null;
    }

    /**
     * Latest certificate of mod_customcert of a person in a course, as evidence of a completion. Null when the plugin
     * is not installed or no certificate was issued.
     *
     * @param int $userid Person.
     * @param int $courseid Course.
     * @return int|null Id of the issue.
     */
    public static function customcert_issue(int $userid, int $courseid): ?int {
        global $DB;
        if (!self::component_installed('mod_customcert')) {
            return null;
        }
        $id = $DB->get_field_sql(
            'SELECT MAX(i.id)
               FROM {customcert_issues} i
               JOIN {customcert} c ON c.id = i.customcertid
              WHERE i.userid = :userid AND c.course = :courseid',
            ['userid' => $userid, 'courseid' => $courseid]
        );
        return $id ? (int) $id : null;
    }

    /**
     * Reset the completion of one person in one course for a recertification (US-E11-003 AK2). Uses the deletion
     * function of the privacy provider of core_completion, which exists with this signature in 5.1, 5.2 and 5.3
     * (public/completion/classes/privacy/provider.php); certificates and grades stay.
     *
     * @param int $userid Person.
     * @param int $courseid Course.
     * @return bool True if the completion was reset.
     */
    public static function reset_completion(int $userid, int $courseid): bool {
        if (self::has_override('resetcompletion')) {
            return (bool) self::$overrides['resetcompletion'];
        }
        $class = \core_completion\privacy\provider::class;
        if (!method_exists($class, 'delete_completion')) {
            return false;
        }
        $class::delete_completion((object) ['id' => $userid], $courseid);
        // The core caches the course and activity completion per person and course (same key in 5.1 to 5.3); without
        // this a new completion would be read as already done.
        $key = $userid . '_' . $courseid;
        \cache::make('core', 'coursecompletion')->delete($key);
        \cache::make('core', 'completion')->delete($key);
        \cache::make_from_params(\cache_store::MODE_REQUEST, 'core', 'course_progress')->purge();
        return true;
    }

    /**
     * Get a lock of the core. The recalculation of a rule and the start of a new cycle by the deadlines take the same
     * lock per rule, so that they never create the same cycle at the same time.
     *
     * @param string $resource Name of the locked resource.
     * @param int $timeout Seconds to wait.
     * @return \core\lock\lock|null The lock or null if it could not be taken.
     */
    public static function get_lock(string $resource, int $timeout = 5): ?\core\lock\lock {
        if (self::has_override('lock') && !self::$overrides['lock']) {
            return null;
        }
        $lock = \core\lock\lock_config::get_lock_factory('local_ltqcompliance')->get_lock($resource, $timeout);
        return $lock ?: null;
    }

    /**
     * Current time from the clock of the dependency container, so that tests can freeze it.
     *
     * @return int
     */
    public static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }
}
