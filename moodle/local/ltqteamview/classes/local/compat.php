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

namespace local_ltqteamview\local;

/**
 * Feature detection for differences between Moodle versions and optional plugins (ADR-0012).
 *
 * Code never compares version numbers or branches. This class answers the questions that depend on the site: the
 * feature keys of the control console and the approval of the team view (ADR-0007), the optional plugin
 * local_ltqcompliance (weak dependency), the user menu hook that changed in Moodle 5.3, and the current time. Unit
 * tests can override single results.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class compat {
    /** @var string Feature key of the team view (needs an approval, off by default). */
    public const FEATURE = 'local_ltqteamview';

    /** @var string Feature key of the derivation, the synchronisation and the import of line managers. */
    public const FEATURE_RELATIONS = 'local_ltqteamview:relations';

    /** @var string Feature key of the transparency page "Who sees my learning data" (on by default). */
    public const FEATURE_TRANSPARENCY = 'local_ltqteamview:transparency';

    /** @var string Field identifier of the approval for the completion state. */
    public const FIELD_STATE = 'completionstate';

    /** @var string Field identifier of the approval for the deadline. */
    public const FIELD_DUE = 'duedate';

    /** @var string[] Field identifiers the team view knows, in the order of display. */
    public const FIELDS = [self::FIELD_STATE, self::FIELD_DUE];

    /** @var string Component of local_ltqcompliance. */
    public const COMPLIANCE = 'local_ltqcompliance';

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
     * evaluations (ADR-0007), the booked package and dependencies; the console resolves all of them. During
     * installation or uninstallation the classes of the console may be missing; the feature is then off.
     *
     * @param string $key Feature key.
     * @return bool
     */
    public static function key_enabled(string $key): bool {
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
     * Whether the team view is switched on with a valid approval.
     *
     * @return bool
     */
    public static function feature_enabled(): bool {
        return self::key_enabled(self::FEATURE);
    }

    /**
     * Whether the derivation of line managers, the synchronisation and the import are switched on.
     *
     * @return bool
     */
    public static function relations_enabled(): bool {
        return self::key_enabled(self::FEATURE_RELATIONS);
    }

    /**
     * Whether the transparency page, its entries and the notice after changes are switched on.
     *
     * @return bool
     */
    public static function transparency_enabled(): bool {
        return self::key_enabled(self::FEATURE_TRANSPARENCY);
    }

    /**
     * The active approval of the team view in the system context (newest first), or null.
     *
     * @return array|null Keys fields (visible field identifiers as stored), legalbasis, approvedat.
     */
    public static function approval(): ?array {
        if (self::has_override('approval')) {
            return self::$overrides['approval'];
        }
        $class = '\\local_ltqconsole\\api\\features';
        if (!class_exists($class)) {
            return null;
        }
        $system = (int) \context_system::instance()->id;
        foreach ($class::get_approvals(self::FEATURE) as $approval) {
            if ($approval->is_active() && (int) $approval->get('contextid') === $system) {
                return [
                    'fields' => $approval->get_visible_fields(),
                    'legalbasis' => (string) $approval->get('legalbasis'),
                    'approvedat' => (int) $approval->get('approvedat'),
                ];
            }
        }
        return null;
    }

    /**
     * Fields the team view may show: the intersection of the known fields with the fields of the approval
     * (US-E19-015 AK4). Without an approval nothing is visible.
     *
     * @return string[]
     */
    public static function visible_fields(): array {
        $approval = self::approval();
        if ($approval === null) {
            return [];
        }
        return array_values(array_intersect(self::FIELDS, $approval['fields']));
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
     * Whether the team compliance view of local_ltqcompliance is switched on with its own approval.
     *
     * @return bool
     */
    public static function compliance_team_enabled(): bool {
        return self::component_installed(self::COMPLIANCE) && self::key_enabled(self::COMPLIANCE . ':team');
    }

    /**
     * Whether the escalation of local_ltqcompliance to line managers is switched on with its own approval.
     *
     * @return bool
     */
    public static function compliance_escalation_enabled(): bool {
        return self::component_installed(self::COMPLIANCE) && self::key_enabled(self::COMPLIANCE . ':escalation');
    }

    /**
     * Current mandatory trainings of persons from local_ltqcompliance, through its public interface
     * api::get_team_assignments() (from local_ltqcompliance 0.1.1 on). Without that method (0.1.0) the result is empty
     * and the team view lists mandatory trainings as enrolments without deadline.
     *
     * @param int[] $userids Persons.
     * @param int $now Current time.
     * @return array Records with userid, courseid, status (assigned, inprogress, completed, overdue) and timedue.
     */
    public static function compliance_assignments(array $userids, int $now): array {
        if (self::has_override('complianceassignments')) {
            return array_values(array_filter(
                self::$overrides['complianceassignments'],
                fn($row) => in_array((int) $row['userid'], $userids, true)
            ));
        }
        $class = '\\local_ltqcompliance\\api';
        if (!$userids || !self::component_installed(self::COMPLIANCE) || !method_exists($class, 'get_team_assignments')) {
            return [];
        }
        $result = [];
        foreach ($class::get_team_assignments($userids, $now) as $row) {
            $row = (array) $row;
            $result[] = [
                'userid' => (int) ($row['userid'] ?? 0),
                'courseid' => (int) ($row['courseid'] ?? 0),
                'status' => (string) ($row['status'] ?? ''),
                'timedue' => (int) ($row['timedue'] ?? 0),
            ];
        }
        return $result;
    }

    /**
     * Line managers of a person in the sense of local_ltqcompliance (its own source: profile field or role), through
     * \local_ltqcompliance\local\team::managers_of() (QA-TV0.1.0-003). Null if the plugin or the method is missing,
     * so that the caller cannot say "no line manager".
     *
     * @param int $userid Person.
     * @return int[]|null
     */
    public static function compliance_managers_of(int $userid): ?array {
        if (self::has_override('compliancemanagers')) {
            $value = self::$overrides['compliancemanagers'];
            return $value === null ? null : array_map('intval', (array) ($value[$userid] ?? []));
        }
        $class = '\\local_ltqcompliance\\local\\team';
        if (!self::component_installed(self::COMPLIANCE) || !method_exists($class, 'managers_of')) {
            return null;
        }
        return array_map('intval', $class::managers_of($userid));
    }

    /**
     * Fields that the team compliance of local_ltqcompliance shows (completionstate, duedate), from the scope of its
     * approval, through \local_ltqcompliance\local\compat::team_fields() (local_ltqcompliance 0.1.1 on). Null if the
     * plugin or the method is missing (0.1.0 shows state and deadline without a scope).
     *
     * @return string[]|null
     */
    public static function compliance_team_fields(): ?array {
        if (self::has_override('complianceteamfields')) {
            return self::$overrides['complianceteamfields'];
        }
        $class = '\\local_ltqcompliance\\local\\compat';
        if (!self::component_installed(self::COMPLIANCE) || !method_exists($class, 'team_fields')) {
            return null;
        }
        return array_values(array_map('strval', $class::team_fields()));
    }

    /**
     * Effective source of line managers of local_ltqcompliance (\local_ltqcompliance\local\team::source()): teamview
     * when it delegates to this plugin (local_ltqcompliance 0.1.1), profile, role or an empty string; null if the
     * plugin or the method is missing.
     *
     * @return string|null
     */
    public static function compliance_source(): ?string {
        if (self::has_override('compliancesource')) {
            return self::$overrides['compliancesource'];
        }
        $class = '\\local_ltqcompliance\\local\\team';
        if (!self::component_installed(self::COMPLIANCE) || !method_exists($class, 'source')) {
            return null;
        }
        return (string) $class::source();
    }

    /**
     * Minimum group size for aggregated values of the team (US-E10-004: default 5, range 3 to 20). The team view keeps
     * no own setting (decision D6): it uses the value of local_ltqcompliance when installed, otherwise 5.
     *
     * @return int
     */
    public static function min_group_size(): int {
        if (self::has_override('mingroupsize')) {
            return (int) self::$overrides['mingroupsize'];
        }
        $value = self::component_installed(self::COMPLIANCE) ? (int) get_config(self::COMPLIANCE, 'mingroupsize') : 0;
        return $value >= 3 && $value <= 20 ? $value : 5;
    }

    /**
     * Add a link to the user menu: add_menu_item() with a link object from Moodle 5.3 on, add_navitem() with an object
     * before (public/user/classes/hook/extend_user_menu.php; add_navitem() is deprecated in 5.3).
     *
     * @param \core_user\hook\extend_user_menu $hook Hook.
     * @param \moodle_url $url Address.
     * @param string $title Shown title.
     * @return void
     */
    public static function add_user_menu_link(\core_user\hook\extend_user_menu $hook, \moodle_url $url, string $title): void {
        $useitems = self::has_override('usermenuitems')
            ? (bool) self::$overrides['usermenuitems']
            : method_exists($hook, 'add_menu_item') && class_exists('\\core_user\\output\\user_action_menu\\link');
        if ($useitems) {
            $hook->add_menu_item(new \core_user\output\user_action_menu\link($url, $title));
            return;
        }
        $item = new \stdClass();
        $item->itemtype = 'link';
        $item->url = $url;
        $item->title = $title;
        $item->titleidentifier = 'whoseesmydata,local_ltqteamview';
        $hook->add_navitem($item);
    }

    /**
     * Items of the user menu that callbacks added to the hook: get_menu_items() from 5.3, get_navitems() before.
     * Used by the tests.
     *
     * @param \core_user\hook\extend_user_menu $hook Hook.
     * @return array Links with url and title.
     */
    public static function user_menu_links(\core_user\hook\extend_user_menu $hook): array {
        global $PAGE;
        $result = [];
        if (method_exists($hook, 'get_menu_items')) {
            foreach ($hook->get_menu_items() as $item) {
                if ($item instanceof \core_user\output\user_action_menu\link) {
                    $data = $item->export_for_template($PAGE->get_renderer('core'));
                    $result[] = ['url' => (string) $data['url'], 'title' => (string) $data['title']];
                }
            }
            return $result;
        }
        foreach ($hook->get_navitems() as $item) {
            if (($item->itemtype ?? '') === 'link') {
                $result[] = ['url' => (string) $item->url, 'title' => (string) $item->title];
            }
        }
        return $result;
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
