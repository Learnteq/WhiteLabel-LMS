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

namespace local_ltqaudit\local;

/**
 * Change log of the configuration (US-E25-003): a view of the security log that shows settings, feature flags,
 * roles and plugins with the old and the new value.
 *
 * The security log itself stores no values of settings. For settings the values come from the configuration log of
 * the core (table config_log), which the entry points to. Values of settings whose name looks like a secret are
 * never shown.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class changelog {
    /** @var string Kind of change: settings of the core and of plugins. */
    public const KIND_SETTING = 'setting';

    /** @var string Kind of change: feature flags and approvals of the control console. */
    public const KIND_FEATURE = 'feature';

    /** @var string Kind of change: roles and their capabilities. */
    public const KIND_ROLE = 'role';

    /** @var string Kind of change: plugins installed, updated or removed. */
    public const KIND_PLUGIN = 'plugin';

    /** @var string[] All kinds in the order of the filter. */
    public const KINDS = [self::KIND_SETTING, self::KIND_FEATURE, self::KIND_ROLE, self::KIND_PLUGIN];

    /** @var int Entries per page. */
    public const PERPAGE = 50;

    /** @var int Longest value shown, in characters. */
    public const MAX_VALUE_LENGTH = 200;

    /** @var string Name of the setting of this plugin with the last known versions of all plugins. */
    public const SNAPSHOT = 'pluginsnapshot';

    /** @var string What is shown instead of the value of a secret. */
    public const MASK = '********';

    /**
     * Events of the security log by kind of change.
     *
     * @return string[][]
     */
    public static function events(): array {
        return [
            self::KIND_SETTING => ['\core\event\config_log_created'],
            self::KIND_FEATURE => [
                '\local_ltqconsole\event\feature_state_updated',
                '\local_ltqconsole\event\approval_recorded',
                '\local_ltqconsole\event\approval_revoked',
            ],
            self::KIND_ROLE => [
                '\core\event\role_created',
                '\core\event\role_updated',
                '\core\event\role_deleted',
                '\core\event\capability_assigned',
                '\core\event\capability_unassigned',
                '\core\event\role_allow_assign_updated',
                '\core\event\role_allow_override_updated',
                '\core\event\role_allow_switch_updated',
                '\core\event\role_allow_view_updated',
            ],
            self::KIND_PLUGIN => [catalogue::PLUGIN_INSTALLED, catalogue::PLUGIN_UPDATED, catalogue::PLUGIN_REMOVED],
        ];
    }

    /**
     * Kind of change an event belongs to.
     *
     * @param string $eventname Event name as the security log stores it.
     * @return string|null One of the KIND constants, null for events that are no change of the configuration.
     */
    public static function kind(string $eventname): ?string {
        foreach (self::events() as $kind => $eventnames) {
            if (in_array($eventname, $eventnames, true)) {
                return $kind;
            }
        }
        return null;
    }

    /** @var string[] Settings of the core whose name looks like a secret although their value is a rule, not a
     * secret: the password rules and the lifetime of tokens are what an auditor needs to see. */
    public const PUBLIC_CORE_SETTINGS = [
        'passwordpolicy', 'passwordpolicycheckonlogin', 'minpasswordlength', 'minpassworddigits', 'minpasswordlower',
        'minpasswordupper', 'minpasswordnonalphanum', 'maxconsecutiveidentchars', 'passwordreuselimit',
        'passwordchangelogout', 'passwordchangetokendeletion', 'groupenrolmentkeypolicy', 'tokenduration',
    ];

    /**
     * Whether a stored value is the mask of the core or an encrypted value.
     *
     * @param mixed $value Value from the configuration log of the core.
     * @return bool
     */
    private static function is_protected_value($value): bool {
        return is_string($value)
            && ($value === self::MASK || preg_match('~^(sodium|openssl-aes-256-ctr):~', $value) === 1);
    }

    /**
     * Whether the name of a setting looks like a secret (US-E25-003 AK3).
     *
     * The core already hides the values of password settings in its configuration log. This also covers keys and
     * tokens that plugins keep in ordinary text settings. It errs on the side of hiding.
     *
     * @param string $name Name of the setting.
     * @param string $plugin Plugin of the setting, empty for the core.
     * @return bool
     */
    public static function is_secret(string $name, string $plugin = ''): bool {
        if (($plugin === '' || $plugin === 'core') && in_array($name, self::PUBLIC_CORE_SETTINGS, true)) {
            return false;
        }
        return preg_match('/pass|pwd|secret|token|key|salt|credential|private|signature/i', $name) === 1;
    }

    /**
     * Entries of the change log, newest first.
     *
     * @param string $kind One of the KIND constants, anything else for all kinds.
     * @param int $limitfrom Offset.
     * @param int $limitnum Number of entries.
     * @return array [int total, \stdClass[] records of the security log]
     */
    public static function search(string $kind = '', int $limitfrom = 0, int $limitnum = self::PERPAGE): array {
        $events = self::events();
        $eventnames = isset($events[$kind]) ? $events[$kind] : array_merge(...array_values($events));
        return seclog::search(['eventnames' => $eventnames], $limitfrom, $limitnum);
    }

    /**
     * Prepare entries for the page.
     *
     * @param \stdClass[] $records Records of the security log.
     * @return array[] Items with time, datetime, kind, person, subject, old, new and masked. Plain text.
     */
    public static function items(array $records): array {
        global $DB;
        $records = array_values($records);
        $base = report::items($records);
        $payloads = [];
        $logids = [];
        $roleids = [];
        foreach ($records as $index => $record) {
            $payloads[$index] = seclog::decode_payload($record->payload);
            $objectid = (int) ($payloads[$index]['objectid'] ?? 0);
            $kind = self::kind((string) $record->eventname);
            if ($kind === self::KIND_SETTING && $objectid) {
                $logids[] = $objectid;
            } else if ($kind === self::KIND_ROLE) {
                $roleids[] = $objectid;
                $roleids[] = (int) ($payloads[$index]['other']['targetroleid'] ?? 0);
            }
        }
        $logs = $logids ? $DB->get_records_list('config_log', 'id', array_unique($logids), '', 'id, plugin, name, value, oldvalue')
            : [];
        $roleids = array_filter(array_unique($roleids));
        $roles = $roleids ? role_fix_names(
            $DB->get_records_list('role', 'id', $roleids),
            \context_system::instance(),
            ROLENAME_ORIGINAL,
        ) : [];

        $items = [];
        foreach ($records as $index => $record) {
            $kind = (string) self::kind((string) $record->eventname);
            $payload = $payloads[$index];
            $other = (array) ($payload['other'] ?? []);
            $objectid = (int) ($payload['objectid'] ?? 0);
            switch ($kind) {
                case self::KIND_SETTING:
                    $change = self::setting_change($other, $logs[$objectid] ?? null);
                    break;
                case self::KIND_FEATURE:
                    $change = self::feature_change((string) $record->eventname, $other);
                    break;
                case self::KIND_ROLE:
                    $change = self::role_change((string) $record->eventname, $other, $objectid, $roles);
                    break;
                default:
                    $change = self::plugin_change((string) $record->eventname, $other);
            }
            $items[] = [
                'id' => (int) $record->id,
                'time' => $base[$index]['time'],
                'datetime' => $base[$index]['datetime'],
                'kind' => get_string('change:kind:' . $kind, 'local_ltqaudit'),
                'person' => $base[$index]['actor'],
                'subject' => $change[0]
                    // A role override in a course or activity is not a change of the role for the whole site.
                    . ($kind === self::KIND_ROLE && (int) $record->contextid !== SYSCONTEXTID
                        ? ' | ' . $base[$index]['context'] : ''),
                'old' => $change[1],
                'new' => $change[2],
                'masked' => !empty($change[3]),
            ];
        }
        return $items;
    }

    /**
     * A value of a setting as the page shows it.
     *
     * @param mixed $value Value from the configuration log of the core.
     * @return string
     */
    private static function value($value): string {
        if ($value === null) {
            return get_string('change:notset', 'local_ltqaudit');
        }
        $value = (string) $value;
        if ($value === '') {
            return get_string('change:empty', 'local_ltqaudit');
        }
        if (\core_text::strlen($value) > self::MAX_VALUE_LENGTH) {
            return \core_text::substr($value, 0, self::MAX_VALUE_LENGTH) . '…';
        }
        return $value;
    }

    /**
     * Change of a setting.
     *
     * @param array $other Payload of the entry: plugin and name.
     * @param \stdClass|null $log Row of the configuration log of the core, null when it is gone.
     * @return array [subject, old, new, masked]
     */
    private static function setting_change(array $other, ?\stdClass $log): array {
        $name = (string) ($other['name'] ?? ($log->name ?? ''));
        $plugin = (string) ($other['plugin'] ?? ($log->plugin ?? ''));
        $subject = ($plugin === '' ? 'core' : $plugin) . ' | ' . $name;
        if ($log !== null && ((string) $log->name !== $name || (string) $log->plugin !== $plugin)) {
            // The row belongs to another setting (the table was emptied or restored): its values are not shown.
            $log = null;
        }
        // The core writes its mask for password settings and stores encrypted values, whatever the name is.
        $maskedbycore = $log !== null
            && (self::is_protected_value($log->value) || self::is_protected_value($log->oldvalue));
        if (self::is_secret($name, $plugin) || $maskedbycore) {
            // Only "changed": neither the old nor the new value leaves the database (AK3).
            $changed = get_string('change:changed', 'local_ltqaudit');
            return [$subject, self::MASK, $changed, true];
        }
        if ($log === null) {
            $gone = get_string('change:valuegone', 'local_ltqaudit');
            return [$subject, $gone, $gone, false];
        }
        return [$subject, self::value($log->oldvalue), self::value($log->value), false];
    }

    /**
     * State of a feature flag as text.
     *
     * @param mixed $state 1, 0 or null.
     * @return string
     */
    private static function state($state): string {
        if ($state === null) {
            return get_string('change:state:inherit', 'local_ltqaudit');
        }
        return get_string($state ? 'change:state:on' : 'change:state:off', 'local_ltqaudit');
    }

    /**
     * Change of a feature flag or of an approval in the control console.
     *
     * @param string $eventname Event name.
     * @param array $other Payload of the entry.
     * @return array [subject, old, new]
     */
    private static function feature_change(string $eventname, array $other): array {
        $subject = (string) ($other['feature'] ?? '');
        if ($eventname === '\local_ltqconsole\event\feature_state_updated') {
            if (!empty($other['level'])) {
                $subject .= ' (' . $other['level'] . ')';
            }
            return [
                $subject,
                self::state(array_key_exists('oldstate', $other) ? $other['oldstate'] : null),
                self::state(array_key_exists('newstate', $other) ? $other['newstate'] : null),
            ];
        }
        return [$subject, '', report::event_label($eventname)];
    }

    /**
     * Permission of a capability as text.
     *
     * @param mixed $permission One of the CAP constants.
     * @return string
     */
    private static function permission($permission): string {
        $names = [CAP_INHERIT => 'inherit', CAP_ALLOW => 'allow', CAP_PREVENT => 'prevent', CAP_PROHIBIT => 'prohibit'];
        if ($permission === null || !isset($names[(int) $permission])) {
            return get_string('change:notset', 'local_ltqaudit');
        }
        return get_string($names[(int) $permission], 'core_role');
    }

    /**
     * Name of a role.
     *
     * @param \stdClass[] $roles Roles with their names, indexed by id.
     * @param int $roleid Role.
     * @return string
     */
    private static function role(array $roles, int $roleid): string {
        if (isset($roles[$roleid])) {
            // The core returns the name ready for output; the template escapes once more.
            $name = html_entity_decode((string) $roles[$roleid]->localname, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return $name . ' (' . $roles[$roleid]->shortname . ')';
        }
        return get_string('change:role', 'local_ltqaudit', $roleid);
    }

    /**
     * Change of a role or of one of its capabilities.
     *
     * @param string $eventname Event name.
     * @param array $other Payload of the entry.
     * @param int $roleid Role.
     * @param \stdClass[] $roles Roles with their names, indexed by id.
     * @return array [subject, old, new]
     */
    private static function role_change(string $eventname, array $other, int $roleid, array $roles): array {
        $subject = self::role($roles, $roleid);
        switch ($eventname) {
            case '\core\event\capability_assigned':
                return [
                    $subject . ' | ' . ($other['capability'] ?? ''),
                    self::permission($other['oldpermission'] ?? null),
                    self::permission($other['permission'] ?? null),
                ];
            case '\core\event\capability_unassigned':
                return [
                    $subject . ' | ' . ($other['capability'] ?? ''),
                    get_string('change:notrecorded', 'local_ltqaudit'),
                    self::permission(CAP_INHERIT),
                ];
            case '\core\event\role_allow_assign_updated':
            case '\core\event\role_allow_override_updated':
            case '\core\event\role_allow_switch_updated':
            case '\core\event\role_allow_view_updated':
                $target = self::role($roles, (int) ($other['targetroleid'] ?? 0));
                $allowed = !empty($other['allow']);
                return [
                    $subject . ' | ' . report::event_label($eventname) . ': ' . $target,
                    get_string($allowed ? 'change:state:off' : 'change:state:on', 'local_ltqaudit'),
                    get_string($allowed ? 'change:state:on' : 'change:state:off', 'local_ltqaudit'),
                ];
            default:
                return [$subject, '', report::event_label($eventname)];
        }
    }

    /**
     * Installation, update or removal of a plugin.
     *
     * @param string $eventname Event name.
     * @param array $other Payload of the entry: plugin, oldversion, newversion.
     * @return array [subject, old, new]
     */
    private static function plugin_change(string $eventname, array $other): array {
        $version = static fn($value): string => $value === null ? get_string('change:notinstalled', 'local_ltqaudit')
            : (string) $value;
        return [
            (string) ($other['plugin'] ?? ''),
            $version($other['oldversion'] ?? null),
            $version($other['newversion'] ?? null),
        ];
    }

    /**
     * Versions of the core and of all installed plugins as the database has them.
     *
     * @return string[] Version indexed by component, "core" for the core. Text, because the version of the core
     *     has decimals that an update may change alone.
     */
    public static function installed_versions(): array {
        global $DB;
        $versions = ['core' => (string) $DB->get_field('config', 'value', ['name' => 'version'])];
        foreach ($DB->get_records_menu('config_plugins', ['name' => 'version'], 'plugin ASC', 'plugin, value') as $plugin => $v) {
            if (catalogue::is_safe_value((string) $plugin)) {
                $versions[(string) $plugin] = (string) $v;
            }
        }
        ksort($versions, SORT_STRING);
        return $versions;
    }

    /**
     * Compare the installed plugins with the last known state and write what has changed to the security log
     * (US-E25-003 AK2).
     *
     * The core has no event for the installation or removal of a plugin. The comparison runs in a scheduled task
     * only, never in a request of a person: an entry carries the time it was noticed, no person and no address.
     * The first run only stores the state.
     *
     * @return int Number of entries written.
     */
    public static function detect_plugin_changes(): int {
        if (!compat::feature_enabled() || during_initial_install()) {
            return 0;
        }
        $current = self::installed_versions();
        $stored = get_config('local_ltqaudit', self::SNAPSHOT);
        $known = is_string($stored) && $stored !== '' ? json_decode($stored, true) : null;
        $written = 0;
        if (is_array($known)) {
            if ($known == $current) {
                return 0;
            }
            foreach ($current as $plugin => $version) {
                if (!array_key_exists($plugin, $known)) {
                    $written += self::record_plugin(catalogue::PLUGIN_INSTALLED, 'c', $plugin, null, $version);
                } else if ((string) $known[$plugin] !== $version) {
                    $old = (string) $known[$plugin];
                    $written += self::record_plugin(catalogue::PLUGIN_UPDATED, 'u', $plugin, $old, $version);
                }
            }
            foreach ($known as $plugin => $version) {
                if (!array_key_exists($plugin, $current)) {
                    $written += self::record_plugin(catalogue::PLUGIN_REMOVED, 'd', (string) $plugin, (string) $version, null);
                }
            }
        }
        set_config(self::SNAPSHOT, json_encode($current), 'local_ltqaudit');
        return $written;
    }

    /**
     * Write one change of a plugin to the security log, category configuration.
     *
     * @param string $eventname One of the PLUGIN constants of the catalogue.
     * @param string $crud c, u or d.
     * @param string $plugin Component.
     * @param string|null $old Version before, null when the plugin was not installed.
     * @param string|null $new Version after, null when the plugin was removed.
     * @return int 1 when the entry was stored, otherwise 0.
     */
    private static function record_plugin(string $eventname, string $crud, string $plugin, ?string $old, ?string $new): int {
        $entry = seclog::add($eventname, catalogue::CONFIG, 0, 0, (int) \context_system::instance()->id, [
            'crud' => $crud,
            'objecttable' => 'config_plugins',
            'objectid' => null,
            'courseid' => 0,
            'other' => ['plugin' => $plugin, 'oldversion' => $old, 'newversion' => $new],
        ]);
        return $entry === null ? 0 : 1;
    }
}
